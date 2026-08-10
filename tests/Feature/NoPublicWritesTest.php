<?php

namespace Tests\Feature;

use App\Enums\ColorCollection;
use App\Models\Color;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Route as RoutingRoute;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Guards the core product rule: the public site is read-only. No cart, no
 * checkout, no order submission, no payments.
 */
class NoPublicWritesTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function public_routes_accept_get_only(): void
    {
        foreach ([
            '/', '/colors', '/offers', '/order', '/contact',
            '/sitemap.xml', '/robots.txt', '/llms.txt',
        ] as $path) {
            $this->post($path)->assertMethodNotAllowed();
        }
    }

    #[Test]
    public function the_colour_detail_route_accepts_get_only(): void
    {
        Color::create([
            'name' => 'Turning Leaf',
            'slug' => 'vitex-0741-turning-leaf',
            'hex_code' => '#4D774E',
            'collection' => ColorCollection::VitexGlobal,
            'code' => '0741',
            'is_active' => true,
        ]);

        foreach (['post', 'put', 'patch', 'delete'] as $verb) {
            $this->{$verb}('/colors/vitex-0741-turning-leaf')->assertMethodNotAllowed();
        }
    }

    #[Test]
    public function no_public_route_registers_a_write_verb(): void
    {
        $writeRoutes = collect(Route::getRoutes()->getRoutes())
            ->reject(fn (RoutingRoute $route) => str_starts_with(ltrim($route->uri(), '/'), 'admin'))
            ->reject(fn (RoutingRoute $route) => str_starts_with(ltrim($route->uri(), '/'), 'livewire'))
            ->reject(fn (RoutingRoute $route) => str_starts_with(ltrim($route->uri(), '/'), 'filament'))
            ->reject(fn (RoutingRoute $route) => str_starts_with(ltrim($route->uri(), '/'), 'storage'))
            ->filter(fn (RoutingRoute $route) => (bool) array_intersect(
                $route->methods(),
                ['POST', 'PUT', 'PATCH', 'DELETE']
            ))
            ->map(fn (RoutingRoute $route) => implode('|', $route->methods()).' '.$route->uri())
            ->values()
            ->all();

        $this->assertSame(
            [],
            $writeRoutes,
            'The public site must expose no write endpoints: '.implode(', ', $writeRoutes)
        );
    }

    #[Test]
    public function the_site_exposes_no_cart_or_checkout_routes(): void
    {
        foreach (['/cart', '/checkout', '/payment', '/basket'] as $path) {
            $this->get($path)->assertNotFound();
        }
    }

    #[Test]
    public function no_public_order_tracking_route_exists_yet(): void
    {
        // v2 may add this; v1 deliberately does not.
        $this->get('/track')->assertNotFound();
    }
}
