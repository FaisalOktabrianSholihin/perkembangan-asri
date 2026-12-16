<?php

namespace Tests\Feature;

use App\Enums\ModuleStatus;
use App\Models\Division;
use App\Models\Module;
use App\Models\ModuleStatusLog;
use App\Models\ProgressReport;
use App\Models\User;
use App\Services\ProgressReportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProgressReportTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array{0: Division, 1: list<Module>}
     */
    private function makeModules(): array
    {
        $division = Division::query()->create(['name' => 'Budidaya', 'sort_order' => 1]);
        $modules = [];

        foreach (['A', 'B', 'C', 'D'] as $index => $name) {
            $modules[] = Module::query()->create([
                'division_id' => $division->id,
                'menu' => 'Transaksi',
                'name' => 'Modul '.$name,
                'status' => $index === 0 ? ModuleStatus::Used->value : ModuleStatus::Unused->value,
                'sort_order' => $index,
            ]);
        }

        return [$division, $modules];
    }

    public function test_guests_cannot_manage_weekly_reports(): void
    {
        $this->get(route('kelola.reports.index'))->assertRedirect(route('login'));
        $this->post(route('kelola.reports.store'), [])->assertRedirect(route('login'));
    }

    public function test_weekly_report_updates_modules_and_keeps_history(): void
    {
        Storage::fake('local');
        [, $modules] = $this->makeModules();
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('kelola.reports.index'))->assertOk()->assertSee('Data Awal');

        $baseline = ProgressReport::query()->where('is_baseline', true)->sole();
        $this->assertSame(25.0, $baseline->pct);

        $this->actingAs($user)->post(route('kelola.reports.store'), [
            'report_date' => '2026-12-07',
            'title' => 'Rapat Minggu 1',
            'summary' => 'Modul B mulai dipakai.',
            'minutes' => UploadedFile::fake()->create('risalah-1.pdf', 120, 'application/pdf'),
            'updates' => [
                ['module_id' => $modules[1]->id, 'status' => ModuleStatus::Used->value, 'notes' => 'Sudah dipakai'],
                ['module_id' => '', 'status' => ModuleStatus::Used->value],
            ],
        ])->assertRedirect(route('kelola.reports.index'))->assertSessionHasNoErrors();

        $this->actingAs($user)->post(route('kelola.reports.store'), [
            'report_date' => '2026-12-14',
            'title' => 'Rapat Minggu 2',
            'updates' => [
                ['module_id' => $modules[2]->id, 'status' => ModuleStatus::Used->value],
                ['module_id' => $modules[3]->id, 'status' => ModuleStatus::NeedsUpdate->value],
            ],
        ])->assertSessionHasNoErrors();

        $this->assertSame(ModuleStatus::Used, $modules[1]->fresh()->status);
        $this->assertSame('Sudah dipakai', $modules[1]->fresh()->notes);

        $timeline = app(ProgressReportService::class)->getTimeline();

        $this->assertSame([25.0, 50.0, 75.0], array_column($timeline['points'], 'pct'));
        $this->assertSame(['Data Awal', 'Minggu ke-1', 'Minggu ke-2'], array_column($timeline['points'], 'label'));
        $this->assertSame(50.0, $timeline['summary']['delta']);
        $this->assertSame(2, $timeline['summary']['report_count']);
        $this->assertSame(3, $timeline['summary']['updated_modules']);
        $this->assertSame(2, $timeline['summary']['promoted_modules']);

        // Riwayat terbaru tampil paling atas, data lama tetap ada.
        $this->assertSame('Rapat Minggu 2', $timeline['reports'][0]['title']);
        $this->assertSame(25.0, $timeline['reports'][2]['pct']);

        $first = ProgressReport::query()->where('title', 'Rapat Minggu 1')->sole();
        Storage::disk('local')->assertExists($first->minutes_path);
        $this->get(route('reports.minutes', $first))->assertOk();

        $this->get(route('asri'))
            ->assertOk()
            ->assertSee('Progres Mingguan')
            ->assertSee('Rapat Minggu 2')
            ->assertSee('75,0%');
    }

    public function test_live_point_appears_when_modules_change_outside_a_report(): void
    {
        [, $modules] = $this->makeModules();
        app(ProgressReportService::class)->ensureBaseline();

        $modules[1]->update(['status' => ModuleStatus::Used->value]);

        $timeline = app(ProgressReportService::class)->getTimeline();
        $last = end($timeline['points']);

        $this->assertTrue($last['is_live']);
        $this->assertSame(50.0, $last['pct']);
    }

    public function test_baseline_cannot_be_deleted_but_weekly_report_can(): void
    {
        Storage::fake('local');
        [, $modules] = $this->makeModules();
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('kelola.reports.store'), [
            'report_date' => '2026-12-07',
            'title' => 'Rapat',
            'minutes' => UploadedFile::fake()->create('r.pdf', 10, 'application/pdf'),
            'updates' => [['module_id' => $modules[1]->id, 'status' => ModuleStatus::Used->value]],
        ]);

        $baseline = ProgressReport::query()->where('is_baseline', true)->sole();
        $report = ProgressReport::query()->where('is_baseline', false)->sole();

        $this->actingAs($user)->delete(route('kelola.reports.destroy', $baseline))->assertSessionHasErrors('report');
        $this->assertModelExists($baseline);

        $this->actingAs($user)->put(route('kelola.reports.update', $report), [
            'report_date' => '2026-12-08',
            'title' => 'Rapat Revisi',
            'remove_minutes' => '1',
        ])->assertSessionHasNoErrors();
        $this->assertSame('Rapat Revisi', $report->fresh()->title);
        $this->assertNull($report->fresh()->minutes_path);

        $this->actingAs($user)->delete(route('kelola.reports.destroy', $report))->assertSessionHasNoErrors();
        $this->assertModelMissing($report);
        $this->assertDatabaseCount('progress_report_items', 0);
    }

    public function test_invalid_minutes_file_and_duplicate_modules_are_rejected(): void
    {
        [, $modules] = $this->makeModules();
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('kelola.reports.store'), [
            'report_date' => '2026-12-07',
            'title' => 'Rapat',
            'minutes' => UploadedFile::fake()->create('virus.exe', 10),
            'updates' => [
                ['module_id' => $modules[1]->id, 'status' => ModuleStatus::Used->value],
                ['module_id' => $modules[1]->id, 'status' => ModuleStatus::Used->value],
            ],
        ])->assertSessionHasErrors(['minutes', 'updates.0.module_id']);

        $this->assertSame(0, ProgressReport::query()->where('is_baseline', false)->count());
    }

    public function test_audit_report_can_add_new_modules_and_logs_every_change_with_dates(): void
    {
        [$division, $modules] = $this->makeModules();
        $this->assertSame(4, ModuleStatusLog::query()->where('old_status', 'Baru')->count());
        ModuleStatusLog::query()->delete();
        $user = User::factory()->create();

        // Perubahan dari Kelola Modul tercatat dengan tanggal hari ini.
        $modules[3]->update(['status' => ModuleStatus::NeedsUpdate->value]);

        $this->actingAs($user)->post(route('kelola.reports.store'), [
            'report_date' => '2026-12-14',
            'title' => 'Audit Budidaya',
            'updates' => [
                ['module_id' => $modules[0]->id, 'status' => ModuleStatus::Unused->value, 'notes' => 'Dinonaktifkan saat audit'],
                ['module_id' => $modules[1]->id, 'status' => ModuleStatus::Unused->value, 'notes' => ''],
            ],
            'new_modules' => [
                ['division_id' => $division->id, 'menu' => 'Laporan', 'name' => 'Modul Baru X', 'status' => ModuleStatus::Used->value],
                ['division_id' => $division->id, 'menu' => '', 'name' => '', 'status' => ModuleStatus::Used->value],
            ],
        ])->assertSessionHasNoErrors();

        $report = ProgressReport::query()->where('title', 'Audit Budidaya')->sole();

        // Modul B tidak berubah (status sama, tanpa catatan) jadi tidak dicatat.
        $this->assertSame(2, $report->items()->count());
        $this->assertSame(ModuleStatus::Unused, $modules[0]->fresh()->status);
        $this->assertDatabaseHas('modules', ['name' => 'Modul Baru X', 'division_id' => $division->id]);
        $this->assertSame('Baru', $report->items()->where('module_name', 'Modul Baru X')->value('old_status'));

        $logs = ModuleStatusLog::query()->orderBy('id')->get();
        $this->assertCount(3, $logs);
        $this->assertSame(now()->toDateString(), $logs[0]->changed_on->toDateString());
        $this->assertSame('kelola', $logs[0]->source);
        $this->assertSame('2026-12-14', $logs[1]->changed_on->toDateString());
        $this->assertSame($report->id, $logs[1]->progress_report_id);
        $this->assertSame('Baru', $logs[2]->old_status);

        // Laporan berikutnya: catatan lama tetap ada.
        $this->actingAs($user)->post(route('kelola.reports.store'), [
            'report_date' => '2026-12-21',
            'title' => 'Audit ulang',
            'updates' => [['module_id' => $modules[0]->id, 'status' => ModuleStatus::Used->value]],
        ])->assertSessionHasNoErrors();

        $this->assertSame(4, ModuleStatusLog::query()->count());
        $this->assertSame(2, ModuleStatusLog::query()->where('module_id', $modules[0]->id)->count());

        $this->actingAs($user)->get(route('kelola.reports.index'))
            ->assertOk()
            ->assertSee('Riwayat Perubahan Modul')
            ->assertSee('Modul Baru X');
    }

    public function test_report_can_delete_modules_and_store_division_notes(): void
    {
        [$division, $modules] = $this->makeModules();
        $other = Division::query()->create(['name' => 'Teknik', 'sort_order' => 2]);
        $user = User::factory()->create();

        // Awal: 1 dari 4 digunakan = 25%. Hapus 2 modul tidak dipakai -> 1 dari 2 = 50%.
        $this->actingAs($user)->post(route('kelola.reports.store'), [
            'report_date' => '2026-12-14',
            'title' => 'Audit Minggu 1',
            'deletes' => [$modules[2]->id, $modules[3]->id],
            'updates' => [['module_id' => $modules[3]->id, 'status' => ModuleStatus::Used->value]],
            'division_notes' => [
                ['name' => 'Budidaya', 'status' => 'Sudah diaudit', 'note' => '2 modul dihapus'],
                ['name' => 'Teknik', 'status' => 'Menunggu jadwal', 'note' => ''],
                ['name' => 'Kosong', 'status' => '', 'note' => ''],
            ],
        ])->assertSessionHasNoErrors();

        $report = ProgressReport::query()->where('title', 'Audit Minggu 1')->sole();

        $this->assertSame(50.0, $report->pct);
        $this->assertModelMissing($modules[2]);
        $this->assertModelMissing($modules[3]);
        $this->assertSame(2, $report->items()->where('new_status', 'Dihapus')->count());
        $this->assertSame(2, ModuleStatusLog::query()->where('new_status', 'Dihapus')->whereDate('changed_on', '2026-12-14')->count());
        $this->assertCount(2, $report->division_notes);

        $timeline = app(ProgressReportService::class)->getTimeline();
        $this->assertSame('Menunggu jadwal', $timeline['audit_notes']['Teknik']['status']);

        $this->get(route('asri'))->assertOk()->assertSee('Menunggu jadwal')->assertSee('2 modul dihapus');
        $this->get(route('laporan'))->assertOk()->assertSee('Status Audit Divisi');

        // Keterangan divisi bisa diubah lewat Edit.
        $this->actingAs($user)->put(route('kelola.reports.update', $report), [
            'report_date' => '2026-12-14',
            'title' => 'Audit Minggu 1',
            'division_notes' => [['name' => 'Teknik', 'status' => 'Dalam proses', 'note' => 'Audit Kamis']],
        ])->assertSessionHasNoErrors();
        $this->assertSame('Dalam proses', $report->fresh()->division_notes[0]['status']);
    }
}
