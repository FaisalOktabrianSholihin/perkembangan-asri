<?php

namespace App\Http\Controllers;

use App\Enums\ModuleStatus;
use App\Http\Requests\StoreDivisionRequest;
use App\Http\Requests\StoreModuleRequest;
use App\Http\Requests\UpdateDivisionRequest;
use App\Http\Requests\UpdateModuleRequest;
use App\Http\Requests\UpdateModuleStatusRequest;
use App\Models\Division;
use App\Models\Module;
use App\Services\AsriDataService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ManageAsriController extends Controller
{
    public function __construct(private readonly AsriDataService $asriDataService) {}

    public function index(Request $request): View
    {
        $dashboard = $this->asriDataService->getDashboardData();
        $divisions = $dashboard['divisi'];

        $selectedDivisionId = $request->query('divisi');
        $activeDivision = null;

        if ($selectedDivisionId !== null && $selectedDivisionId !== '' && $selectedDivisionId !== 'all') {
            $activeDivision = $divisions->firstWhere('id', (int) $selectedDivisionId);
        } elseif ($selectedDivisionId === null && $divisions->isNotEmpty()) {
            $activeDivision = $divisions->first();
        }

        $statusFilter = $request->string('status')->trim()->toString();
        $menuFilter = $request->string('menu')->trim()->toString();
        $search = $request->string('q')->trim()->toString();

        $modulesQuery = Module::query()
            ->with('division')
            ->orderBy('division_id')
            ->orderBy('sort_order')
            ->orderBy('id');

        if ($activeDivision !== null) {
            $modulesQuery->where('division_id', $activeDivision['id']);
        }

        if ($statusFilter !== '' && in_array($statusFilter, ModuleStatus::values(), true)) {
            $modulesQuery->where('status', $statusFilter);
        }

        if ($menuFilter !== '') {
            $modulesQuery->where('menu', $menuFilter);
        }

        if ($search !== '') {
            $modulesQuery->where(static function ($query) use ($search): void {
                $like = '%'.$search.'%';
                $query->where('name', 'like', $like)
                    ->orWhere('menu', 'like', $like)
                    ->orWhere('notes', 'like', $like);
            });
        }

        $modules = $modulesQuery->get();

        $menusByDivision = [];
        foreach ($divisions as $div) {
            $menusByDivision[$div['id']] = array_values(array_map(
                static fn (array $group): string => $group['menu'],
                $dashboard['modules'][$div['name']] ?? [],
            ));
        }

        $availableMenus = $activeDivision !== null
            ? ($menusByDivision[$activeDivision['id']] ?? [])
            : Module::query()->distinct()->orderBy('menu')->pluck('menu')->all();

        return view('kelola.index', [
            'total' => $dashboard['total'],
            'divisi' => $divisions,
            'activeDivision' => $activeDivision,
            'modules' => $modules,
            'statuses' => ModuleStatus::values(),
            'availableMenus' => $availableMenus,
            'menusByDivision' => $menusByDivision,
            'filters' => [
                'divisi' => $activeDivision !== null ? (string) $activeDivision['id'] : 'all',
                'status' => $statusFilter,
                'menu' => $menuFilter,
                'q' => $search,
            ],
        ]);
    }

    public function storeDivision(StoreDivisionRequest $request): JsonResponse|RedirectResponse
    {
        $nextOrder = (int) Division::query()->max('sort_order') + 1;

        $division = Division::query()->create([
            'name' => trim($request->string('name')->toString()),
            'sort_order' => $nextOrder,
        ]);

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Divisi berhasil ditambahkan.',
                'division' => $division,
                'dashboard' => $this->asriDataService->getDashboardData(),
            ], 201);
        }

        return redirect()
            ->route('kelola.index', ['divisi' => $division->id])
            ->with('success', "Divisi \"{$division->name}\" berhasil ditambahkan.");
    }

    public function updateDivision(UpdateDivisionRequest $request, Division $division): JsonResponse|RedirectResponse
    {
        $division->update([
            'name' => trim($request->string('name')->toString()),
        ]);

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Nama divisi berhasil diperbarui.',
                'division' => $division,
                'dashboard' => $this->asriDataService->getDashboardData(),
            ]);
        }

        return redirect()
            ->route('kelola.index', ['divisi' => $division->id])
            ->with('success', "Divisi berhasil diubah menjadi \"{$division->name}\".");
    }

    public function destroyDivision(Request $request, Division $division): JsonResponse|RedirectResponse
    {
        $name = $division->name;
        $division->delete();

        if ($request->expectsJson()) {
            return response()->json([
                'message' => "Divisi \"{$name}\" berhasil dihapus.",
                'dashboard' => $this->asriDataService->getDashboardData(),
            ]);
        }

        return redirect()
            ->route('kelola.index')
            ->with('success', "Divisi \"{$name}\" beserta modulnya berhasil dihapus.");
    }

    public function storeModule(StoreModuleRequest $request): JsonResponse|RedirectResponse
    {
        $divisionId = (int) $request->validated('division_id');
        $nextOrder = (int) Module::query()->where('division_id', $divisionId)->max('sort_order') + 1;
        $notes = trim((string) ($request->validated('notes') ?? ''));

        $module = Module::query()->create([
            'division_id' => $divisionId,
            'menu' => trim((string) $request->validated('menu')),
            'name' => trim((string) $request->validated('name')),
            'status' => $request->validated('status'),
            'notes' => $notes !== '' ? $notes : null,
            'sort_order' => $nextOrder,
        ]);

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Modul berhasil ditambahkan.',
                'module' => $this->formatModule($module),
                'dashboard' => $this->asriDataService->getDashboardData(),
            ], 201);
        }

        return redirect()
            ->route('kelola.index', ['divisi' => $divisionId])
            ->with('success', "Modul \"{$module->name}\" berhasil ditambahkan.");
    }

    public function updateModule(UpdateModuleRequest $request, Module $module): JsonResponse|RedirectResponse
    {
        $notes = trim((string) ($request->validated('notes') ?? ''));

        $module->update([
            'division_id' => (int) $request->validated('division_id'),
            'menu' => trim((string) $request->validated('menu')),
            'name' => trim((string) $request->validated('name')),
            'status' => $request->validated('status'),
            'notes' => $notes !== '' ? $notes : null,
        ]);

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Modul berhasil diperbarui.',
                'module' => $this->formatModule($module->fresh()),
                'dashboard' => $this->asriDataService->getDashboardData(),
            ]);
        }

        return back()->with('success', "Modul \"{$module->name}\" berhasil diperbarui.");
    }

    public function updateModuleStatus(UpdateModuleStatusRequest $request, Module $module): JsonResponse|RedirectResponse
    {
        $attributes = [
            'status' => $request->validated('status'),
        ];

        if ($request->exists('notes')) {
            $notes = trim((string) ($request->validated('notes') ?? ''));
            $attributes['notes'] = $notes !== '' ? $notes : null;
        }

        $module->update($attributes);

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Status modul berhasil diperbarui.',
                'module' => $this->formatModule($module->fresh()),
                'dashboard' => $this->asriDataService->getDashboardData(),
            ]);
        }

        return back()->with('success', "Status modul \"{$module->name}\" diperbarui.");
    }

    public function destroyModule(Request $request, Module $module): JsonResponse|RedirectResponse
    {
        $name = $module->name;
        $module->delete();

        if ($request->expectsJson()) {
            return response()->json([
                'message' => "Modul \"{$name}\" berhasil dihapus.",
                'dashboard' => $this->asriDataService->getDashboardData(),
            ]);
        }

        return back()->with('success', "Modul \"{$name}\" berhasil dihapus.");
    }

    /**
     * @return array{id: int, division_id: int, menu: string, name: string, status: string, notes: string}
     */
    private function formatModule(Module $module): array
    {
        return [
            'id' => $module->id,
            'division_id' => $module->division_id,
            'menu' => $module->menu,
            'name' => $module->name,
            'status' => $module->status instanceof ModuleStatus
                ? $module->status->value
                : (string) $module->status,
            'notes' => (string) ($module->notes ?? ''),
        ];
    }
}
