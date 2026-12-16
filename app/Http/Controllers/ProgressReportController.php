<?php

namespace App\Http\Controllers;

use App\Enums\ModuleStatus;
use App\Http\Requests\StoreProgressReportRequest;
use App\Http\Requests\UpdateProgressReportRequest;
use App\Models\Module;
use App\Models\ProgressReport;
use App\Services\AsriDataService;
use App\Services\ProgressReportService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ProgressReportController extends Controller
{
    public function __construct(
        private readonly ProgressReportService $progressReportService,
        private readonly AsriDataService $asriDataService,
    ) {}

    /**
     * Halaman kelola laporan mingguan (risalah rapat + modul yang diupdate).
     */
    public function index(): View
    {
        $timeline = $this->progressReportService->getTimeline();
        $dashboard = $this->asriDataService->getDashboardData();

        $modules = Module::query()
            ->with('division')
            ->orderBy('division_id')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->map(static fn (Module $module): array => [
                'id' => $module->id,
                'division_id' => $module->division_id,
                'division' => $module->division->name,
                'menu' => $module->menu,
                'name' => $module->name,
                'status' => $module->status instanceof ModuleStatus ? $module->status->value : (string) $module->status,
                'notes' => (string) ($module->notes ?? ''),
            ])
            ->values();

        return view('kelola.laporan-mingguan', [
            'timeline' => $timeline,
            'total' => $dashboard['total'],
            'divisions' => $dashboard['divisi']->sortBy('name')->values(),
            'modules' => $modules,
            'statuses' => ModuleStatus::values(),
            'logs' => $this->progressReportService->statusLogs(),
            'auditStatuses' => ProgressReport::AUDIT_STATUSES,
        ]);
    }

    public function store(StoreProgressReportRequest $request): RedirectResponse
    {
        $report = $this->progressReportService->createReport(
            $request->safe()->only(['report_date', 'title', 'summary', 'division_notes']),
            $request->file('minutes'),
            $request->validated('updates') ?? [],
            $request->user()?->id,
            $request->validated('new_modules') ?? [],
            array_map('intval', $request->validated('deletes') ?? []),
        );

        $count = $report->items->count();

        return redirect()
            ->route('kelola.reports.index')
            ->with('success', "Laporan \"{$report->title}\" tersimpan".($count ? " dengan {$count} modul diupdate" : '').'. Persentase kini '.number_format($report->pct, 1, ',', '.').'%.');
    }

    public function update(UpdateProgressReportRequest $request, ProgressReport $report): RedirectResponse
    {
        $this->progressReportService->updateReport(
            $report,
            $request->safe()->only(['report_date', 'title', 'summary', 'division_notes']),
            $request->file('minutes'),
            $request->boolean('remove_minutes'),
        );

        return redirect()
            ->route('kelola.reports.index')
            ->with('success', "Laporan \"{$report->title}\" berhasil diperbarui.");
    }

    public function destroy(ProgressReport $report): RedirectResponse
    {
        if ($report->is_baseline) {
            return redirect()
                ->route('kelola.reports.index')
                ->withErrors(['report' => 'Data Awal tidak dapat dihapus karena menjadi titik awal grafik progres.']);
        }

        $title = $report->title;
        $this->progressReportService->deleteReport($report);

        return redirect()
            ->route('kelola.reports.index')
            ->with('success', "Laporan \"{$title}\" berhasil dihapus.");
    }

    /**
     * Tampilkan / unduh file risalah rapat (bisa dibuka pimpinan dari landing page).
     */
    public function minutes(ProgressReport $report): StreamedResponse
    {
        $disk = Storage::disk(ProgressReportService::MINUTES_DISK);

        abort_if(! $report->minutes_path || ! $disk->exists($report->minutes_path), 404);

        return $disk->response($report->minutes_path, $report->minutes_name ?: basename($report->minutes_path));
    }
}
