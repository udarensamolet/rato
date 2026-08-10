<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Artisan;

/**
 * Imports the Vitex fan deck as part of `migrate --seed`.
 *
 * Colours land switched off: the owner reviews them in the admin panel against
 * the physical fan deck, then bulk-activates. See database/data/README.md.
 */
class VitexColorSeeder extends Seeder
{
    public function run(): void
    {
        $fixture = base_path('database/data/vitex-global-collection.json');

        if (! is_file($fixture)) {
            $this->command?->warn('Vitex fixture missing — skipping. See database/data/README.md.');

            return;
        }

        Artisan::call('colors:import-vitex', ['--inactive' => true], $this->command?->getOutput());
    }
}
