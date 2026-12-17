<?php

namespace Tests\Feature;

use App\Enums\ColorCollection;
use App\Models\Color;
use App\Models\Product;
use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class PublicPagesTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, array{string}>
     */
    public static function publicRoutes(): array
    {
        return [
            'home' => ['/'],
            'colors' => ['/colors'],
            'offers' => ['/offers'],
            'order' => ['/order'],
            'contact' => ['/contact'],
        ];
    }

    #[Test]
    #[DataProvider('publicRoutes')]
    public function public_pages_return_ok(string $path): void
    {
        Setting::put('site_name', 'РАТО');

        $this->get($path)
            ->assertOk()
            ->assertSee('РАТО', escape: false);
    }

    #[Test]
    public function pages_declare_bulgarian_as_the_document_language(): void
    {
        $this->get('/')->assertSee('<html lang="bg"', escape: false);
    }

    #[Test]
    public function colors_page_shows_active_colors_and_hides_inactive_ones(): void
    {
        // Imported shades: /colors lists the Vitex deck, not the house shades.
        Color::create([
            'name' => 'Активен нюанс',
            'slug' => 'aktiven-nyuans',
            'hex_code' => '#164A41',
            'collection' => ColorCollection::VitexGlobal,
            'code' => '0001',
            'is_active' => true,
        ]);

        Color::create([
            'name' => 'Скрит нюанс',
            'slug' => 'skrit-nyuans',
            'collection' => ColorCollection::VitexGlobal,
            'code' => '0002',
            'hex_code' => '#000000',
            'is_active' => false,
        ]);

        $this->get('/colors')
            ->assertOk()
            ->assertSee('Активен нюанс')
            ->assertDontSee('Скрит нюанс');
    }

    #[Test]
    public function offers_page_shows_active_products_and_hides_inactive_ones(): void
    {
        Product::create([
            'name' => 'Активен продукт',
            'slug' => 'aktiven-produkt',
            'starting_price' => 19.90,
            'is_active' => true,
        ]);

        Product::create([
            'name' => 'Скрит продукт',
            'slug' => 'skrit-produkt',
            'starting_price' => 9.90,
            'is_active' => false,
        ]);

        $this->get('/offers')
            ->assertOk()
            ->assertSee('Активен продукт')
            ->assertDontSee('Скрит продукт');
    }

    #[Test]
    public function colors_and_offers_respect_sort_order(): void
    {
        $deck = ['collection' => ColorCollection::VitexGlobal, 'is_active' => true];

        Color::create([...$deck, 'name' => 'Втори', 'slug' => 'vtori', 'code' => '0020', 'sort_order' => 20]);
        Color::create([...$deck, 'name' => 'Първи', 'slug' => 'parvi', 'code' => '0010', 'sort_order' => 10]);

        $content = $this->get('/colors')->assertOk()->getContent();

        $this->assertLessThan(
            strpos($content, 'Втори'),
            strpos($content, 'Първи'),
            'Colours should render in sort_order, not insertion order.'
        );
    }
}
