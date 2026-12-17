<?php

namespace Tests\Feature;

use App\Enums\ColorCollection;
use App\Models\Color;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Browsing the two palettes on /colors.
 *
 * The Global deck stays the default so every shared link keeps working; the
 * Colorfull deck lives behind ?palette= and filters by its own series, because
 * Vitex publishes no family, warmth or brightness for it.
 */
class ColorfullCatalogTest extends TestCase
{
    use RefreshDatabase;

    private const COLORFULL = '/colors?palette=vitex_colorfull';

    private function colorfull(array $overrides = []): Color
    {
        static $n = 0;
        $n++;

        return Color::create(array_merge([
            'name' => 'Нюанс '.$n,
            'slug' => 'colorfull-cl-'.$n,
            'hex_code' => '#F3F3E8',
            'collection' => ColorCollection::VitexColorfull,
            'code' => 'CL '.$n,
            'series' => 'CL',
            'sort_order' => 50_000 + $n,
            'is_active' => true,
        ], $overrides));
    }

    private function global(array $overrides = []): Color
    {
        static $n = 0;
        $n++;
        $code = str_pad((string) $n, 4, '0', STR_PAD_LEFT);

        return Color::create(array_merge([
            'name' => 'Global Shade '.$code,
            'slug' => 'vitex-'.$code.'-global',
            'hex_code' => '#AABBCC',
            'collection' => ColorCollection::VitexGlobal,
            'code' => $code,
            'sort_order' => 10_000 + $n,
            'is_active' => true,
        ], $overrides));
    }

    #[Test]
    public function the_default_catalogue_is_still_the_global_deck(): void
    {
        $this->global(['name' => 'Global Shade']);
        $this->colorfull(['name' => 'Colorfull Shade']);

        $this->get('/colors')
            ->assertOk()
            ->assertSee('Global Shade')
            ->assertDontSee('Colorfull Shade');
    }

    #[Test]
    public function the_palette_switch_offers_both_decks(): void
    {
        $this->get('/colors')
            ->assertOk()
            ->assertSee('Global Collection')
            ->assertSee('Colorfull Collection')
            ->assertSee('href="'.route('colors', ['palette' => 'vitex_colorfull']).'"', escape: false);
    }

    #[Test]
    public function the_colorfull_palette_lists_only_its_own_shades(): void
    {
        $this->global(['name' => 'Global Shade']);
        $this->colorfull(['name' => 'Colorfull Shade']);

        $this->get(self::COLORFULL)
            ->assertOk()
            ->assertSee('Colorfull Shade')
            ->assertDontSee('Global Shade')
            ->assertSee('Vitex Colorfull Collection');
    }

    #[Test]
    public function an_unknown_palette_falls_back_to_the_global_deck(): void
    {
        $this->global(['name' => 'Global Shade']);

        foreach (['pato', 'nonsense', '', '1'] as $value) {
            $this->get('/colors?palette='.urlencode($value))
                ->assertOk()
                ->assertSee('Global Shade');
        }
    }

    #[Test]
    public function the_series_filter_narrows_the_colorfull_deck(): void
    {
        $this->colorfull(['name' => 'CL шейд', 'series' => 'CL']);
        $this->colorfull(['name' => 'KP шейд', 'series' => 'KP', 'code' => 'KP 101', 'slug' => 'colorfull-kp-101']);

        $this->get(self::COLORFULL.'&series=KP')
            ->assertOk()
            ->assertSee('KP шейд')
            ->assertDontSee('CL шейд');
    }

    #[Test]
    public function a_global_only_facet_is_ignored_on_the_colorfull_palette(): void
    {
        // family is never filled for Colorfull rows; applying it would empty
        // the grid instead of being dropped.
        $this->colorfull(['name' => 'Colorfull Shade']);

        $this->get(self::COLORFULL.'&family=green')
            ->assertOk()
            ->assertSee('Colorfull Shade');
    }

    #[Test]
    public function searching_the_colorfull_deck_matches_a_code_with_spaces(): void
    {
        $this->colorfull(['name' => '900-10 Y', 'code' => '900-10 Y', 'slug' => 'colorfull-900-10-y', 'series' => 'CODE']);
        $this->colorfull(['name' => 'Друг', 'code' => 'CL 77', 'slug' => 'colorfull-cl-77']);

        $this->get(self::COLORFULL.'&q='.urlencode('900-10'))
            ->assertOk()
            ->assertSee('900-10 Y')
            ->assertDontSee('CL 77');
    }

    #[Test]
    public function the_sitemap_lists_the_colorfull_palette_once_it_has_shades(): void
    {
        $url = route('colors', ['palette' => 'vitex_colorfull']);

        $this->get('/sitemap.xml')->assertOk()->assertDontSee($url, escape: false);

        $this->colorfull();

        $this->get('/sitemap.xml')->assertOk()->assertSee($url, escape: false);
    }

    #[Test]
    public function the_colorfull_palette_is_self_canonical_and_indexable(): void
    {
        $this->colorfull();

        $this->get(self::COLORFULL)
            ->assertOk()
            ->assertSee('<link rel="canonical" href="'.route('colors', ['palette' => 'vitex_colorfull']).'">', escape: false)
            ->assertDontSee('noindex', escape: false);
    }

    #[Test]
    public function a_filtered_colorfull_url_is_noindex_and_canonicalises_to_the_palette(): void
    {
        $this->colorfull();

        $this->get(self::COLORFULL.'&series=CL')
            ->assertOk()
            ->assertSee('name="robots" content="noindex,follow"', escape: false)
            ->assertSee('<link rel="canonical" href="'.route('colors', ['palette' => 'vitex_colorfull']).'">', escape: false);
    }

    #[Test]
    public function a_colorfull_shade_has_a_detail_page_that_points_back_at_its_palette(): void
    {
        $color = $this->colorfull(['name' => 'Αρμονία', 'code' => 'CL 11', 'slug' => 'colorfull-cl-11-armonia']);

        $this->get('/colors/'.$color->slug)
            ->assertOk()
            ->assertSee('Αρμονία')
            ->assertSee('Vitex Colorfull Collection')
            ->assertSee('код CL 11')
            ->assertSee(route('colors', ['palette' => 'vitex_colorfull']), escape: false)
            ->assertSee(route('order', ['shade' => $color->slug]), escape: false);
    }

    #[Test]
    public function an_unnamed_shade_does_not_print_its_code_twice(): void
    {
        $color = $this->colorfull([
            'name' => '900-10 Y',
            'code' => '900-10 Y',
            'slug' => 'colorfull-900-10-y',
            'series' => 'CODE',
        ]);

        $content = (string) $this->get('/colors/'.$color->slug)->assertOk()->getContent();

        $this->assertStringNotContainsString('код 900-10 Y', $content, 'The heading already is the code.');
        $this->assertStringContainsString('900-10 Y', $content);
    }

    #[Test]
    public function ordering_a_colorfull_shade_prefills_the_message_with_its_code(): void
    {
        $color = $this->colorfull(['name' => 'Αρμονία', 'code' => 'CL 11', 'slug' => 'colorfull-cl-11-armonia']);

        $this->get(route('order', ['shade' => $color->slug]))
            ->assertOk()
            ->assertSee('Vitex CL 11 — Αρμονία');
    }

    #[Test]
    public function an_inactive_colorfull_shade_stays_out_of_the_grid(): void
    {
        $this->colorfull(['name' => 'Скрит нюанс', 'is_active' => false]);

        $this->get(self::COLORFULL)->assertOk()->assertDontSee('Скрит нюанс');
    }
}
