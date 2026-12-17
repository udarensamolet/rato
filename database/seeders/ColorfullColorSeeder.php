<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Artisan;

/**
 * Imports the Vitex Colorfull Collection as part of `migrate --seed`.
 *
 * Colours land switched off, exactly like the Global deck: the owner reviews
 * them in the admin panel against the printed fan deck, then bulk-activates.
 * See database/data/README.md.
 */
class ColorfullColorSeeder extends Seeder
{
    public function run(): void
    {
        $fixture = base_path('database/data/vitex-colorfull-collection.json');

        if (! is_file($fixture)) {
            $this->command?->warn('Colorfull fixture missing — skipping. See database/data/README.md.');

            return;
        }

        Artisan::call('colors:import-colorfull', ['--inactive' => true], $this->command?->getOutput());
    }
}
