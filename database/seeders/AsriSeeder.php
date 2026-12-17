<?php

namespace Database\Seeders;

use App\Models\Division;
use App\Models\Module;
use Illuminate\Database\Seeder;

class AsriSeeder extends Seeder
{
    /**
     * Seed divisions and modules from resources/data/asri.json if the database is empty.
     */
    public function run(): void
    {
        if (Division::query()->exists()) {
            return;
        }

        $path = resource_path('data/asri.json');
        if (! file_exists($path)) {
            return;
        }

        $raw = json_decode((string) file_get_contents($path), true);
        if (! is_array($raw) || ! isset($raw['divisi'], $raw['modules'])) {
            return;
        }

        foreach ($raw['divisi'] as $divIndex => $divData) {
            $division = Division::query()->create([
                'name' => $divData['name'],
                'sort_order' => $divIndex + 1,
            ]);

            $menus = $raw['modules'][$divData['name']] ?? [];
            $moduleOrder = 1;
            $rows = [];
            $now = now();

            foreach ($menus as $menuGroup) {
                $menuName = (string) ($menuGroup['menu'] ?? 'Umum');

                foreach ($menuGroup['items'] ?? [] as $item) {
                    $rows[] = [
                        'division_id' => $division->id,
                        'menu' => $menuName,
                        'name' => (string) ($item[0] ?? '(tanpa nama)'),
                        'status' => ($s = (string) ($item[1] ?? 'Sering Digunakan')) === 'Digunakan' ? 'Sering Digunakan' : $s,
                        'notes' => isset($item[2]) && $item[2] !== '' ? (string) $item[2] : null,
                        'sort_order' => $moduleOrder++,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }
            }

            if ($rows !== []) {
                Module::query()->insert($rows);
            }
        }
    }
}
