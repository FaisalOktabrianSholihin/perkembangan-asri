<?php

namespace App\Services;

use App\Enums\ModuleStatus;
use App\Models\Module;
use App\Models\ModuleStatusLog;
use App\Models\ProgressReport;
use App\Support\ModuleLogContext;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ProgressReportService
{
    public const MINUTES_DISK = 'local';

    public const MINUTES_DIRECTORY = 'risalah';

    public function __construct(private readonly AsriDataService $asriDataService) {}

    /**
     * Pastikan "Data Awal" (snapshot kondisi sebelum laporan mingguan pertama) tersimpan.
     * Snapshot ini tidak pernah berubah, sehingga titik awal grafik tetap terjaga.
     */
    public function ensureBaseline(): ProgressReport
    {
        $baseline = ProgressReport::query()->where('is_baseline', true)->first();

        if ($baseline !== null) {
            return $baseline;
        }

        $firstModuleDate = Module::query()->min('created_at');
        $baselineDate = $firstModuleDate !== null ? Carbon::parse($firstModuleDate) : now();

        return ProgressReport::query()->create([
            'report_date' => $baselineDate->toDateString(),
            'title' => 'Data Awal',
            'summary' => 'Kondisi awal penggunaan modul ASRI sebelum laporan mingguan.',
            'is_baseline' => true,
            ...$this->currentSnapshot(),
        ]);
    }

    /**
     * Simpan laporan mingguan: terapkan perubahan status modul, catat riwayatnya,
     * lalu simpan snapshot persentase setelah perubahan.
     *
     * @param  array{report_date: string, title: string, summary?: string|null}  $attributes
     * @param  list<array{module_id: int|string, status: string, notes?: string|null}>  $updates
     * @param  list<array{division_id: int|string, menu: string, name: string, status: string, notes?: string|null}>  $newModules
     */
    public function createReport(array $attributes, ?UploadedFile $minutes, array $updates, ?int $userId = null, array $newModules = [], array $deleteIds = []): ProgressReport
    {
        $this->ensureBaseline();

        $storedPath = $minutes !== null
            ? $minutes->store(self::MINUTES_DIRECTORY, self::MINUTES_DISK)
            : null;

        try {
            return DB::transaction(function () use ($attributes, $minutes, $storedPath, $updates, $userId, $newModules, $deleteIds): ProgressReport {
                $report = ProgressReport::query()->create([
                    'report_date' => $attributes['report_date'],
                    'title' => trim($attributes['title']),
                    'summary' => $this->cleanText($attributes['summary'] ?? null),
                    'division_notes' => $this->cleanDivisionNotes($attributes['division_notes'] ?? []),
                    'is_baseline' => false,
                    'minutes_path' => $storedPath ?: null,
                    'minutes_name' => $minutes?->getClientOriginalName(),
                    'user_id' => $userId,
                ]);

                return ModuleLogContext::run($report->report_date->toDateString(), $report->id, function () use ($report, $updates, $newModules, $deleteIds): ProgressReport {
                $modules = Module::query()
                    ->with('division')
                    ->whereIn('id', array_map(static fn (array $row): int => (int) $row['module_id'], $updates))
                    ->get()
                    ->keyBy('id');

                // Modul yang dihapus tidak perlu diubah statusnya.
                $updates = array_values(array_filter($updates, static fn (array $row): bool => ! in_array((int) $row['module_id'], $deleteIds, true)));

                foreach ($updates as $row) {
                    $module = $modules->get((int) $row['module_id']);

                    if ($module === null) {
                        continue;
                    }

                    $oldStatus = $this->statusValue($module->status);
                    $notes = $this->cleanText($row['notes'] ?? null);

                    if ($oldStatus === $row['status'] && ($notes === null || $notes === $module->notes)) {
                        continue;
                    }

                    $moduleAttributes = ['status' => $row['status']];
                    if ($notes !== null) {
                        $moduleAttributes['notes'] = $notes;
                    }
                    $module->update($moduleAttributes);

                    $report->items()->create([
                        'module_id' => $module->id,
                        'division_name' => $module->division->name,
                        'menu' => $module->menu,
                        'module_name' => $module->name,
                        'old_status' => $oldStatus,
                        'new_status' => $row['status'],
                        'notes' => $notes,
                    ]);
                }

                foreach ($newModules as $row) {
                    $divisionId = (int) $row['division_id'];
                    $notes = $this->cleanText($row['notes'] ?? null);
                    $module = Module::query()->create([
                        'division_id' => $divisionId,
                        'menu' => trim($row['menu']),
                        'name' => trim($row['name']),
                        'status' => $row['status'],
                        'notes' => $notes,
                        'sort_order' => (int) Module::query()->where('division_id', $divisionId)->max('sort_order') + 1,
                    ]);

                    $report->items()->create([
                        'module_id' => $module->id,
                        'division_name' => $module->division->name,
                        'menu' => $module->menu,
                        'module_name' => $module->name,
                        'old_status' => ModuleStatusLog::STATUS_NEW,
                        'new_status' => $row['status'],
                        'notes' => $notes,
                    ]);
                }

                foreach (Module::query()->with('division')->whereIn('id', $deleteIds)->get() as $module) {
                    $report->items()->create([
                        'module_id' => null,
                        'division_name' => $module->division->name,
                        'menu' => $module->menu,
                        'module_name' => $module->name,
                        'old_status' => $this->statusValue($module->status),
                        'new_status' => ModuleStatusLog::STATUS_DELETED,
                        'notes' => null,
                    ]);
                    $module->delete();
                }

                $report->update($this->currentSnapshot());

                return $report->load('items');
                });
            });
        } catch (\Throwable $exception) {
            if ($storedPath) {
                Storage::disk(self::MINUTES_DISK)->delete($storedPath);
            }

            throw $exception;
        }
    }

    /**
     * Ubah informasi laporan (tanggal, judul, ringkasan, file risalah).
     * Snapshot persentase dan daftar modul yang diupdate tidak diubah.
     *
     * @param  array{report_date: string, title: string, summary?: string|null}  $attributes
     */
    public function updateReport(ProgressReport $report, array $attributes, ?UploadedFile $minutes, bool $removeMinutes = false): ProgressReport
    {
        $data = [
            'report_date' => $attributes['report_date'],
            'title' => trim($attributes['title']),
            'summary' => $this->cleanText($attributes['summary'] ?? null),
        ];

        if (array_key_exists('division_notes', $attributes)) {
            $data['division_notes'] = $this->cleanDivisionNotes($attributes['division_notes'] ?? []);
        }

        if ($minutes !== null || $removeMinutes) {
            $this->deleteMinutesFile($report);
            $data['minutes_path'] = null;
            $data['minutes_name'] = null;
        }

        if ($minutes !== null) {
            $data['minutes_path'] = $minutes->store(self::MINUTES_DIRECTORY, self::MINUTES_DISK) ?: null;
            $data['minutes_name'] = $minutes->getClientOriginalName();
        }

        $report->update($data);

        return $report;
    }

    /**
     * Hapus laporan mingguan. Status modul tidak dikembalikan.
     */
    public function deleteReport(ProgressReport $report): void
    {
        $this->deleteMinutesFile($report);
        $report->delete();
    }

    /**
     * Data lengkap untuk grafik & riwayat laporan mingguan.
     *
     * @return array{
     *     points: list<array<string, mixed>>,
     *     reports: list<array<string, mixed>>,
     *     summary: array<string, mixed>,
     *     divisions: list<array{name: string, base: float, now: float, delta: float, used_base: int, used_now: int, total: int}>,
     *     chart: array<string, mixed>
     * }
     */
    public function getTimeline(): array
    {
        $this->ensureBaseline();

        /** @var Collection<int, ProgressReport> $reports */
        $reports = ProgressReport::query()
            ->with('items')
            ->orderByDesc('is_baseline')
            ->orderBy('report_date')
            ->orderBy('id')
            ->get();

        $points = [];
        $previous = null;
        $weekNumber = 0;

        foreach ($reports as $report) {
            if (! $report->is_baseline) {
                $weekNumber++;
            }

            $points[] = $this->formatReport($report, $previous, $weekNumber);
            $previous = $report;
        }

        $live = $this->currentSnapshot();
        $last = $reports->last();
        $liveDiffers = $last === null
            || $last->used !== $live['used']
            || $last->total !== $live['total']
            || $last->unused !== $live['unused']
            || $last->needs_update !== $live['needs_update'];

        $chartPoints = $points;
        if ($liveDiffers) {
            $chartPoints[] = [
                'id' => null,
                'label' => 'Saat ini',
                'short' => 'Saat ini',
                'date_label' => now()->locale('id')->translatedFormat('d M Y'),
                'pct' => (float) $live['pct'],
                'used' => $live['used'],
                'total' => $live['total'],
                'delta' => $last !== null ? round((float) $live['pct'] - $last->pct, 1) : 0.0,
                'is_baseline' => false,
                'is_live' => true,
            ];
        }

        $baseline = $reports->firstWhere('is_baseline', true);
        $basePct = $baseline?->pct ?? (float) $live['pct'];
        $baseUsed = $baseline?->used ?? $live['used'];

        $promotedModules = $reports
            ->flatMap(static fn (ProgressReport $report) => $report->items)
            ->filter(static fn ($item): bool => ModuleStatus::isUsed($item->new_status)
                && ! ModuleStatus::isUsed($item->old_status))
            ->count();

        $weekly = collect($points)->where('is_baseline', false);

        return [
            'points' => $chartPoints,
            'reports' => array_reverse($points),
            'summary' => [
                'base_pct' => (float) $basePct,
                'base_used' => (int) $baseUsed,
                'base_date' => $baseline?->report_date?->locale('id')->translatedFormat('d M Y'),
                'now_pct' => (float) $live['pct'],
                'now_used' => $live['used'],
                'now_total' => $live['total'],
                'delta' => round((float) $live['pct'] - (float) $basePct, 1),
                'used_delta' => $live['used'] - (int) $baseUsed,
                'report_count' => $weekly->count(),
                'updated_modules' => $weekly->sum('item_count'),
                'promoted_modules' => $promotedModules,
                'last_date' => $weekly->last()['date_label'] ?? null,
                'last_label' => $weekly->last()['label'] ?? null,
            ],
            'audit_notes' => collect($weekly->last()['division_notes'] ?? [])->keyBy('name')->all(),
            'divisions' => $this->divisionComparison($baseline?->division_stats ?? [], $live['division_stats']),
            'chart' => $this->buildChart($chartPoints),
        ];
    }

    /**
     * Riwayat perubahan status modul terbaru (paling baru di atas).
     *
     * @return list<array<string, mixed>>
     */
    public function statusLogs(int $limit = 500): array
    {
        return ModuleStatusLog::query()
            ->with(['report:id,title', 'user:id,name'])
            ->orderByDesc('changed_on')
            ->orderByDesc('id')
            ->limit($limit)
            ->get()
            ->map(static fn (ModuleStatusLog $log): array => [
                'id' => $log->id,
                'date' => $log->changed_on->toDateString(),
                'date_label' => $log->changed_on->copy()->locale('id')->translatedFormat('d M Y'),
                'division' => $log->division_name,
                'menu' => $log->menu,
                'module' => $log->module_name,
                'old' => $log->old_status,
                'new' => $log->new_status,
                'source' => $log->source === ModuleStatusLog::SOURCE_REPORT
                    ? ($log->report?->title ?? 'Laporan (dihapus)')
                    : 'Kelola Modul',
                'is_report' => $log->source === ModuleStatusLog::SOURCE_REPORT,
                'notes' => (string) ($log->notes ?? ''),
                'user' => $log->user?->name,
            ])
            ->values()
            ->all();
    }

    /**
     * @return array{total: int, used: int, unused: int, needs_update: int, pct: float, division_stats: list<array<string, mixed>>}
     */
    public function currentSnapshot(): array
    {
        $data = $this->asriDataService->getDashboardData();

        return [
            'total' => $data['total']['total'],
            'used' => $data['total']['used'],
            'unused' => $data['total']['unused'],
            'needs_update' => $data['total']['update'],
            'pct' => $data['total']['pct'],
            'division_stats' => $data['divisi']->map(static fn (array $division): array => [
                'name' => $division['name'],
                'used' => $division['used'],
                'often' => $division['often'],
                'rarely' => $division['rarely'],
                'inactive' => $division['inactive'],
                'unused' => $division['unused'],
                'update' => $division['update'],
                'total' => $division['total'],
                'pct' => $division['pct'],
            ])->values()->all(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function formatReport(ProgressReport $report, ?ProgressReport $previous, int $weekNumber): array
    {
        $date = $report->report_date->copy()->locale('id');
        $label = $report->is_baseline ? 'Data Awal' : 'Minggu ke-'.$weekNumber;

        return [
            'id' => $report->id,
            'label' => $label,
            'short' => $report->is_baseline ? 'Awal' : 'M'.$weekNumber,
            'week' => $weekNumber,
            'date' => $report->report_date->toDateString(),
            'date_label' => $date->translatedFormat('d M Y'),
            'date_short' => $date->translatedFormat('d M'),
            'title' => $report->title,
            'summary' => (string) ($report->summary ?? ''),
            'pct' => (float) $report->pct,
            'used' => $report->used,
            'unused' => $report->unused,
            'update' => $report->needs_update,
            'total' => $report->total,
            'delta' => $previous !== null ? round((float) $report->pct - (float) $previous->pct, 1) : 0.0,
            'used_delta' => $previous !== null ? $report->used - $previous->used : 0,
            'is_baseline' => $report->is_baseline,
            'is_live' => false,
            'minutes_url' => $report->minutes_path ? route('reports.minutes', $report) : null,
            'minutes_name' => $report->minutes_name,
            'item_count' => $report->items->count(),
            'deleted_count' => $report->items->where('new_status', ModuleStatusLog::STATUS_DELETED)->count(),
            'division_notes' => $report->division_notes ?? [],
            'items' => $report->items->map(static fn ($item): array => [
                'division' => $item->division_name,
                'menu' => $item->menu,
                'module' => $item->module_name,
                'old' => $item->old_status,
                'new' => $item->new_status,
                'notes' => (string) ($item->notes ?? ''),
            ])->values()->all(),
            'divisions' => $previous !== null
                ? $this->divisionComparison($previous->division_stats ?? [], $report->division_stats ?? [], true)
                : [],
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $before
     * @param  list<array<string, mixed>>  $after
     * @return list<array{name: string, base: float, now: float, delta: float, used_base: int, used_now: int, total: int}>
     */
    private function divisionComparison(array $before, array $after, bool $changedOnly = false): array
    {
        $beforeByName = collect($before)->keyBy('name');

        return collect($after)
            ->map(static function (array $division) use ($beforeByName): array {
                $old = $beforeByName->get($division['name']);
                $base = (float) ($old['pct'] ?? $division['pct']);

                return [
                    'name' => $division['name'],
                    'base' => $base,
                    'now' => (float) $division['pct'],
                    'delta' => round((float) $division['pct'] - $base, 1),
                    'used_base' => (int) ($old['used'] ?? $division['used']),
                    'used_now' => (int) $division['used'],
                    'total' => (int) $division['total'],
                ];
            })
            ->when($changedOnly, static fn (Collection $rows) => $rows->filter(
                static fn (array $row): bool => $row['delta'] != 0.0 || $row['used_base'] !== $row['used_now'],
            ))
            ->sortBy([['delta', 'desc'], ['now', 'desc']])
            ->values()
            ->all();
    }

    /**
     * Hitung koordinat grafik garis (SVG) untuk persentase penggunaan per minggu.
     *
     * @param  list<array<string, mixed>>  $points
     * @return array<string, mixed>
     */
    private function buildChart(array $points): array
    {
        $width = 760;
        $height = 300;
        $padLeft = 46;
        $padRight = 24;
        $padTop = 30;
        $padBottom = 48;

        $values = array_map(static fn (array $point): float => (float) $point['pct'], $points);
        $minValue = $values !== [] ? min($values) : 0.0;
        $maxValue = $values !== [] ? max($values) : 100.0;

        $yMin = max(0, (int) (floor(($minValue - 5) / 5) * 5));
        $yMax = min(100, (int) (ceil(($maxValue + 5) / 5) * 5));
        if ($yMax - $yMin < 10) {
            $yMax = min(100, $yMin + 10);
            $yMin = max(0, $yMax - 10);
        }

        $plotWidth = $width - $padLeft - $padRight;
        $plotHeight = $height - $padTop - $padBottom;
        $count = count($points);
        $step = $count > 1 ? $plotWidth / ($count - 1) : 0;

        $toY = static fn (float $value): float => round($padTop + $plotHeight - (($value - $yMin) / max(1, $yMax - $yMin)) * $plotHeight, 1);

        $coordinates = [];
        foreach ($points as $index => $point) {
            $coordinates[] = [
                'x' => round($count > 1 ? $padLeft + $index * $step : $padLeft + $plotWidth / 2, 1),
                'y' => $toY((float) $point['pct']),
                'pct' => (float) $point['pct'],
                'label' => $point['short'] ?? $point['label'],
                'date' => $point['date_short'] ?? ($point['date_label'] ?? ''),
                'is_live' => (bool) ($point['is_live'] ?? false),
                'is_baseline' => (bool) ($point['is_baseline'] ?? false),
                'id' => $point['id'],
            ];
        }

        $gridStep = ($yMax - $yMin) > 30 ? 10 : 5;
        $grid = [];
        for ($value = $yMin; $value <= $yMax; $value += $gridStep) {
            $grid[] = ['value' => $value, 'y' => $toY((float) $value)];
        }

        $solid = array_values(array_filter($coordinates, static fn (array $c): bool => ! $c['is_live']));
        $linePath = implode(' ', array_map(
            static fn (array $c, int $i): string => ($i === 0 ? 'M' : 'L').$c['x'].' '.$c['y'],
            $solid,
            array_keys($solid),
        ));

        $areaPath = '';
        if (count($solid) > 1) {
            $baseY = $padTop + $plotHeight;
            $areaPath = $linePath.' L'.end($solid)['x'].' '.$baseY.' L'.$solid[0]['x'].' '.$baseY.' Z';
        }

        $livePath = '';
        $liveCoordinate = collect($coordinates)->firstWhere('is_live', true);
        if ($liveCoordinate !== null && $solid !== []) {
            $lastSolid = end($solid);
            $livePath = 'M'.$lastSolid['x'].' '.$lastSolid['y'].' L'.$liveCoordinate['x'].' '.$liveCoordinate['y'];
        }

        return [
            'width' => $width,
            'height' => $height,
            'pad_left' => $padLeft,
            'pad_right' => $padRight,
            'plot_bottom' => $padTop + $plotHeight,
            'grid' => $grid,
            'points' => $coordinates,
            'line' => $linePath,
            'area' => $areaPath,
            'live_line' => $livePath,
        ];
    }

    private function deleteMinutesFile(ProgressReport $report): void
    {
        if ($report->minutes_path) {
            Storage::disk(self::MINUTES_DISK)->delete($report->minutes_path);
        }
    }

    private function statusValue(mixed $status): string
    {
        return $status instanceof ModuleStatus ? $status->value : (string) $status;
    }

    /**
     * @param  array<int, array<string, mixed>>|null  $notes
     * @return list<array{name: string, status: string|null, note: string|null}>|null
     */
    private function cleanDivisionNotes(?array $notes): ?array
    {
        $rows = collect($notes ?? [])
            ->filter(fn ($row): bool => is_array($row) && filled($row['name'] ?? null))
            ->map(fn (array $row): array => [
                'name' => trim((string) $row['name']),
                'status' => $this->cleanText($row['status'] ?? null),
                'note' => $this->cleanText($row['note'] ?? null),
            ])
            ->filter(fn (array $row): bool => $row['status'] !== null || $row['note'] !== null)
            ->values()
            ->all();

        return $rows !== [] ? $rows : null;
    }

    private function cleanText(?string $value): ?string
    {
        $value = trim((string) $value);

        return $value !== '' ? $value : null;
    }
}
