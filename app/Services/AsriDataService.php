<?php

namespace App\Services;

use App\Enums\ModuleStatus;
use App\Models\Division;
use Illuminate\Support\Collection;

class AsriDataService
{
    /**
     * Build the full dashboard dataset from database records.
     *
     * @return array{
     *     total: array{name: string, used: int, unused: int, update: int, total: int, pct: float},
     *     divisi: Collection<int, array{id: int, name: string, used: int, unused: int, update: int, total: int, pct: float}>,
     *     modules: array<string, list<array{menu: string, items: list<array{id: int, menu: string, name: string, status: string, notes: string}>}>>,
     *     insight: array{
     *         low: list<string>,
     *         update: list<array{id: int, div: string, menu: string, nama: string, ket: string}>,
     *         sipas: int,
     *         ti: int,
     *         wms: int
     *     }
     * }
     */
    public function getDashboardData(): array
    {
        $divisions = Division::query()
            ->with('modules')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $divisiStats = [];
        $modulesByDivision = [];
        $updateInsights = [];
        $sipasCount = 0;
        $tiCount = 0;
        $wmsCount = 0;

        $totalUsed = 0;
        $totalOften = 0;
        $totalRarely = 0;
        $totalInactive = 0;
        $totalUnused = 0;
        $totalUpdate = 0;
        $totalAll = 0;

        foreach ($divisions as $division) {
            $used = 0;
            $often = 0;
            $rarely = 0;
            $inactive = 0;
            $unused = 0;
            $update = 0;
            $menuGroups = [];

            foreach ($division->modules as $module) {
                $status = $module->status instanceof ModuleStatus
                    ? $module->status->value
                    : (string) $module->status;
                $notes = (string) ($module->notes ?? '');
                $lowerNotes = mb_strtolower($notes);

                if ($status === ModuleStatus::RarelyUsed->value) {
                    $used++;
                    $rarely++;
                } elseif (ModuleStatus::isUsed($status)) {
                    $used++;
                    $often++;
                } elseif ($status === ModuleStatus::Inactive->value) {
                    $inactive++;
                } elseif ($status === ModuleStatus::Unused->value) {
                    $unused++;
                } elseif ($status === ModuleStatus::NeedsUpdate->value) {
                    $update++;
                    $updateInsights[] = [
                        'id' => $module->id,
                        'div' => $division->name,
                        'menu' => $module->menu,
                        'nama' => $module->name,
                        'ket' => $notes,
                    ];
                }

                if (str_contains($lowerNotes, 'sipas')) {
                    $sipasCount++;
                }

                if (str_contains($lowerNotes, 'oleh ti')) {
                    $tiCount++;
                }

                if (str_contains($lowerNotes, 'wms')) {
                    $wmsCount++;
                }

                if (! isset($menuGroups[$module->menu])) {
                    $menuGroups[$module->menu] = [
                        'menu' => $module->menu,
                        'items' => [],
                    ];
                }

                $menuGroups[$module->menu]['items'][] = [
                    'id' => $module->id,
                    'menu' => $module->menu,
                    'name' => $module->name,
                    'status' => $status,
                    'notes' => $notes,
                ];
            }

            $count = $used + $unused + $update;
            $pct = $count > 0 ? round(($used / $count) * 100, 1) : 0.0;

            $divisiStats[] = [
                'id' => $division->id,
                'name' => $division->name,
                'used' => $used,
                'often' => $often,
                'rarely' => $rarely,
                'unused' => $unused,
                'update' => $update,
                'inactive' => $inactive,
                'total' => $count,
                'pct' => $pct,
            ];

            $modulesByDivision[$division->name] = array_values($menuGroups);

            $totalUsed += $used;
            $totalOften += $often;
            $totalRarely += $rarely;
            $totalInactive += $inactive;
            $totalUnused += $unused;
            $totalUpdate += $update;
            $totalAll += $count;
        }

        $divisiCollection = collect($divisiStats)
            ->sortBy([
                ['pct', 'desc'],
                ['name', 'asc'],
            ])
            ->values();

        $lowDivisions = collect($divisiStats)
            ->filter(static fn (array $item): bool => $item['total'] > 0 && $item['pct'] < 50.0)
            ->sortBy('pct')
            ->pluck('name')
            ->values()
            ->all();

        $totalPct = $totalAll > 0 ? round(($totalUsed / $totalAll) * 100, 1) : 0.0;

        return [
            'total' => [
                'name' => 'TOTAL KESELURUHAN',
                'used' => $totalUsed,
                'often' => $totalOften,
                'rarely' => $totalRarely,
                'unused' => $totalUnused,
                'update' => $totalUpdate,
                'inactive' => $totalInactive,
                'total' => $totalAll,
                'pct' => $totalPct,
            ],
            'divisi' => $divisiCollection,
            'modules' => $modulesByDivision,
            'insight' => [
                'low' => $lowDivisions,
                'update' => $updateInsights,
                'sipas' => $sipasCount,
                'ti' => $tiCount,
                'wms' => $wmsCount,
            ],
        ];
    }
}
