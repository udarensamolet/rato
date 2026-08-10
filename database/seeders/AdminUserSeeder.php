<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Local admin account for /admin.
 *
 * Change the password immediately on any deployed environment — these
 * credentials are documented in the README for local development only.
 */
class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'admin@pato.bg'],
            [
                'name' => 'PATO администратор',
                'password' => Hash::make('password'),
                'is_admin' => true,
            ]
        );
    }
}
