<?php

namespace Tests\Feature;

use App\Enums\ColorCollection;
use App\Models\Color;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * The home page shows a short curated strip of PATO's own shades.
 *
 * Once an imported fan deck exists it dwarfs the house shades, so an unscoped
 * query silently fills the strip with English manufacturer names — a Bulgarian
 * copy-rule violation that raises no error. These tests make it loud.
 */
class HomePageColorsTest extends TestCase
{
    use RefreshDatabase;

    private function vitex(string $name, string $code, int $sortOrder): Color
    {
        return Color::create([
            'name' => $name,
            'slug' => 'vitex-'.$code.'-'.strtolower(str_replace(' ', '-', $name)),
            'hex_code' => '#EEE8DC',
            'collection' => ColorCollection::VitexGlobal,
            'code' => $code,
            'sort_order' => $sortOrder,
            'is_active' => true,
        ]);
    }

    #[Test]
    public function home_strip_never_shows_vitex_colors(): void
    {
        Color::create([
            'name' => 'Чисто бяло',
            'slug' => 'chisto-byalo',
            'hex_code' => '#FFFFFF',
            'sort_order' => 10,
            'is_active' => true,
        ]);

        // Far more Vitex rows than the strip's limit of 8.
        foreach (range(1, 20) as $i) {
            $this->vitex('Hint of Vanilla '.$i, str_pad((string) $i, 4, '0', STR_PAD_LEFT), 10000 + $i);
        }

        $this->get('/')
            ->assertOk()
            ->assertSee('Чисто бяло')
            ->assertDontSee('Hint of Vanilla');
    }

    #[Test]
    public function home_strip_shows_house_shades_even_when_they_sort_after_vitex_rows(): void
    {
        // sort_order is admin-editable, so the strip must not rely on the
        // importer's 10000+ offset to keep house shades first.
        Color::create([
            'name' => 'Късен нюанс',
            'slug' => 'kasen-nyuans',
            'hex_code' => '#164A41',
            'sort_order' => 99000,
            'is_active' => true,
        ]);

        $this->vitex('Elusive White', '0002', 10010);

        $this->get('/')
            ->assertOk()
            ->assertSee('Късен нюанс')
            ->assertDontSee('Elusive White');
    }

    #[Test]
    public function colors_created_without_a_collection_default_to_pato(): void
    {
        $color = Color::create([
            'name' => 'Без колекция',
            'slug' => 'bez-kolektsiya',
            'hex_code' => '#9DC88D',
            'is_active' => true,
        ]);

        $this->assertSame(ColorCollection::Pato, $color->fresh()->collection);
    }
}
