<?php

namespace Tests\Feature;

use App\Enums\ModuleStatus;
use App\Models\Division;
use App\Models\Module;
use App\Models\User;
use App\Services\AsriDataService;
use Database\Seeders\AsriSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AsriManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_asri_seeder_imports_exact_dataset_totals(): void
    {
        $this->seed(AsriSeeder::class);

        $data = app(AsriDataService::class)->getDashboardData();

        $this->assertSame(14, $data['divisi']->count());
        $this->assertSame(769, $data['total']['total']);
        $this->assertSame(497, $data['total']['used']);
        $this->assertSame(268, $data['total']['unused']);
        $this->assertSame(4, $data['total']['update']);
        $this->assertSame(64.6, $data['total']['pct']);
        $this->assertSame(13, $data['insight']['sipas']);
        $this->assertSame(59, $data['insight']['ti']);
        $this->assertSame(2, $data['insight']['wms']);
        $this->assertCount(4, $data['insight']['update']);
    }

    public function test_guests_cannot_access_management_or_mutate_modules(): void
    {
        $division = Division::query()->create(['name' => 'Budidaya', 'sort_order' => 1]);
        $module = Module::query()->create([
            'division_id' => $division->id,
            'menu' => 'File',
            'name' => 'Login',
            'status' => ModuleStatus::Used->value,
        ]);

        $this->get(route('kelola.index'))->assertRedirect(route('login'));
        $this->post(route('kelola.divisions.store'), ['name' => 'TI'])->assertRedirect(route('login'));
        $this->post(route('kelola.modules.store'), [
            'division_id' => $division->id,
            'menu' => 'Master',
            'name' => 'Baru',
            'status' => ModuleStatus::Used->value,
        ])->assertRedirect(route('login'));
        $this->patchJson(route('kelola.modules.status', $module), [
            'status' => ModuleStatus::Unused->value,
        ])->assertUnauthorized();
    }

    public function test_user_can_login_and_logout(): void
    {
        $user = User::factory()->create([
            'email' => 'admin@asri.id',
            'password' => 'admin12345',
        ]);

        $this->get(route('login'))->assertOk()->assertSee('Login ASRI');

        $this->post(route('login.attempt'), [
            'email' => 'admin@asri.id',
            'password' => 'wrong-password',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();

        $this->post(route('login.attempt'), [
            'email' => 'admin@asri.id',
            'password' => 'admin12345',
        ])->assertRedirect(route('kelola.index'));

        $this->assertAuthenticatedAs($user);

        $this->post(route('logout'))->assertRedirect(route('asri'));
        $this->assertGuest();
    }

    public function test_authenticated_user_can_manage_divisions_and_empty_division_renders_safely(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('kelola.divisions.store'), ['name' => 'Teknologi Informasi'])
            ->assertRedirect();

        $division = Division::query()->where('name', 'Teknologi Informasi')->firstOrFail();

        $this->get(route('asri'))->assertOk()->assertSee('Teknologi Informasi');
        $this->get(route('laporan'))->assertOk()->assertSee('Teknologi Informasi');
        $this->get(route('laporan', ['divisi' => 'Teknologi Informasi', 'lengkap' => 1]))
            ->assertOk()
            ->assertSee('Belum ada modul terdaftar');

        $this->actingAs($user)
            ->put(route('kelola.divisions.update', $division), ['name' => 'Divisi TI'])
            ->assertRedirect();

        $this->assertDatabaseHas('divisions', ['id' => $division->id, 'name' => 'Divisi TI']);

        $this->actingAs($user)
            ->delete(route('kelola.divisions.destroy', $division))
            ->assertRedirect(route('kelola.index'));

        $this->assertDatabaseMissing('divisions', ['id' => $division->id]);
    }

    public function test_authenticated_user_can_add_edit_update_status_and_delete_modules(): void
    {
        $user = User::factory()->create();
        $division = Division::query()->create(['name' => 'Budidaya', 'sort_order' => 1]);

        // Add module via JSON (simulating inline modal editor)
        $createResponse = $this->actingAs($user)
            ->postJson(route('kelola.modules.store'), [
                'division_id' => $division->id,
                'menu' => 'Master',
                'name' => 'Monitoring Lahan',
                'status' => ModuleStatus::Unused->value,
                'notes' => 'Rencana Q4',
            ]);

        $createResponse->assertCreated()
            ->assertJsonPath('module.name', 'Monitoring Lahan')
            ->assertJsonPath('module.status', 'Tidak Digunakan')
            ->assertJsonPath('dashboard.total.total', 1)
            ->assertJsonPath('dashboard.total.unused', 1);

        $moduleId = $createResponse->json('module.id');
        $module = Module::query()->findOrFail($moduleId);

        // Quick status update via PATCH JSON
        $statusResponse = $this->actingAs($user)
            ->patchJson(route('kelola.modules.status', $module), [
                'status' => ModuleStatus::NeedsUpdate->value,
            ]);

        $statusResponse->assertOk()
            ->assertJsonPath('module.status', 'Butuh Update')
            ->assertJsonPath('dashboard.total.update', 1)
            ->assertJsonPath('dashboard.total.unused', 0);

        // Full module edit via PUT
        $this->actingAs($user)
            ->putJson(route('kelola.modules.update', $module), [
                'division_id' => $division->id,
                'menu' => 'Transaksi',
                'name' => 'Monitoring Lahan v2',
                'status' => ModuleStatus::Used->value,
                'notes' => 'Aktif dipakai',
            ])
            ->assertOk()
            ->assertJsonPath('module.name', 'Monitoring Lahan v2')
            ->assertJsonPath('module.status', 'Digunakan')
            ->assertJsonPath('dashboard.total.used', 1)
            ->assertJsonPath('dashboard.total.pct', 100);

        // Validation rejects invalid status
        $this->actingAs($user)
            ->patchJson(route('kelola.modules.status', $module), [
                'status' => 'Status Tidak Valid',
            ])
            ->assertUnprocessable();

        // Filter on /kelola
        $this->actingAs($user)
            ->get(route('kelola.index', [
                'divisi' => $division->id,
                'status' => ModuleStatus::Used->value,
                'q' => 'Monitoring',
            ]))
            ->assertOk()
            ->assertSee('Monitoring Lahan v2');

        // Delete module
        $this->actingAs($user)
            ->deleteJson(route('kelola.modules.destroy', $module))
            ->assertOk()
            ->assertJsonPath('dashboard.total.total', 0);

        $this->assertDatabaseMissing('modules', ['id' => $moduleId]);
    }
}
