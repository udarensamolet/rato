<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Local admin account for /admin.
 *
 * For a fresh local install only. An existing account is left alone, so
 * re-seeding can never reset a real password to the documented default, and
 * production is refused outright.
 */
class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->isProduction()) {
            $this->command?->warn('Skipped: create the production admin by hand, see README.');

            return;
        }

        User::firstOrCreate(
            ['email' => 'admin@pato.bg'],
            [
                'name' => 'РАТО администратор',
                'password' => Hash::make('password'),
                'is_admin' => true,
            ]
        );
    }
}
