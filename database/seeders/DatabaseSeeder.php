<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * Note: deliberately does not use WithoutModelEvents — Order relies on its
 * `creating` hook to generate order numbers, and Setting flushes its cache
 * on save.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            AdminUserSeeder::class,
            SettingsSeeder::class,
            ColorSeeder::class,
            VitexColorSeeder::class,
            ColorfullColorSeeder::class,
            ProductSeeder::class,
            SocialLinkSeeder::class,
            OrderSeeder::class,
        ]);
    }
}
