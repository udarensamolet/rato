<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class AdminAccessTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function guests_are_redirected_away_from_the_admin_panel(): void
    {
        $this->get('/admin')->assertRedirect('/admin/login');
    }

    #[Test]
    public function guests_are_redirected_away_from_every_admin_resource(): void
    {
        foreach (['/admin/orders', '/admin/colors', '/admin/products', '/admin/social-links', '/admin/manage-settings'] as $path) {
            $this->get($path)->assertRedirect('/admin/login');
        }
    }

    #[Test]
    public function the_login_page_is_reachable(): void
    {
        $this->get('/admin/login')->assertOk();
    }

    #[Test]
    public function an_admin_user_can_reach_the_dashboard(): void
    {
        $admin = User::create([
            'name' => 'РАТО администратор',
            'email' => 'admin@pato.bg',
            'password' => Hash::make('password'),
            'is_admin' => true,
        ]);

        $this->actingAs($admin)->get('/admin')->assertOk();
    }

    #[Test]
    public function a_non_admin_user_cannot_reach_the_panel(): void
    {
        $user = User::create([
            'name' => 'Обикновен потребител',
            'email' => 'user@example.com',
            'password' => Hash::make('password'),
            'is_admin' => false,
        ]);

        $this->actingAs($user)->get('/admin')->assertForbidden();
    }

    #[Test]
    public function there_is_no_public_registration_route(): void
    {
        $this->assertFalse(
            app('router')->getRoutes()->hasNamedRoute('register'),
            'РАТО must not expose public user registration.'
        );

        $this->get('/register')->assertNotFound();
    }
}
