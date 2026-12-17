<?php

namespace Tests\Feature;

use App\Enums\ColorBrightness;
use App\Enums\ColorCollection;
use App\Enums\ColorFamily;
use App\Enums\ColorWarmth;
use App\Models\Color;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class VitexCatalogTest extends TestCase
{
    use RefreshDatabase;

    /** Matches ColorCatalogController::PER_PAGE. */
    private const PER_PAGE = 96;

    private function vitex(array $overrides = []): Color
    {
        static $n = 0;
        $n++;
        $code = str_pad((string) $n, 4, '0', STR_PAD_LEFT);

        return Color::create(array_merge([
            'name' => 'Shade '.$code,
            'slug' => 'vitex-'.$code.'-shade-'.$code,
            'hex_code' => '#AABBCC',
            'collection' => ColorCollection::VitexGlobal,
            'code' => $code,
            'family' => ColorFamily::Green,
            'warmth' => ColorWarmth::Normal,
            'brightness' => ColorBrightness::Medium,
            'sort_order' => 10_000 + ($n * 10),
            'is_active' => true,
        ], $overrides));
    }

    private function seedDeck(int $count): void
    {
        foreach (range(1, $count) as $ignored) {
            $this->vitex();
        }
    }

    #[Test]
    public function the_catalogue_page_stays_small_and_paginates(): void
    {
        // The failure this guards is silent: drop ->paginate() or ->vitex() and
        // the page balloons past a megabyte with no error anywhere.
        $this->seedDeck(300);

        $response = $this->get('/colors')->assertOk();

        $this->assertLessThan(
            150_000,
            strlen($response->getContent()),
            'The /colors page must stay well under 150 KB of HTML.'
        );

        $this->assertSame(
            self::PER_PAGE,
            substr_count($response->getContent(), 'aria-label="Мостра на цвят Shade'),
            'Exactly one page of swatches should render.'
        );
    }

    #[Test]
    public function the_second_page_is_disjoint_from_the_first(): void
    {
        $this->seedDeck(150);

        $first = Color::query()->vitex()->ordered()->limit(self::PER_PAGE)->pluck('name');
        $rest = Color::query()->vitex()->ordered()->skip(self::PER_PAGE)->limit(self::PER_PAGE)->pluck('name');

        $page2 = $this->get('/colors?page=2')->assertOk();

        $page2->assertSee($rest->first());
        $page2->assertDontSee($first->first());
    }

    #[Test]
    public function inactive_imported_colours_are_hidden(): void
    {
        $this->vitex(['name' => 'Visible Shade', 'is_active' => true]);
        $this->vitex(['name' => 'Hidden Shade', 'is_active' => false]);

        $this->get('/colors')
            ->assertOk()
            ->assertSee('Visible Shade')
            ->assertDontSee('Hidden Shade');
    }

    #[Test]
    public function inactive_imported_colours_stay_hidden_under_a_filter(): void
    {
        $this->vitex(['name' => 'Hidden Green', 'family' => ColorFamily::Green, 'is_active' => false]);

        $this->get('/colors?family=green')
            ->assertOk()
            ->assertDontSee('Hidden Green');
    }

    #[Test]
    public function the_family_filter_narrows_the_grid(): void
    {
        $this->vitex(['name' => 'Forest One', 'family' => ColorFamily::Green]);
        $this->vitex(['name' => 'Ocean One', 'family' => ColorFamily::Blue]);

        $this->get('/colors?family=green')
            ->assertOk()
            ->assertSee('Forest One')
            ->assertDontSee('Ocean One');
    }

    #[Test]
    public function the_secondary_filters_narrow_the_grid(): void
    {
        $this->vitex(['name' => 'Warm Bright Dusty', 'warmth' => ColorWarmth::Warm, 'brightness' => ColorBrightness::Light, 'is_dusty' => true]);
        $this->vitex(['name' => 'Cold Dark Clean', 'warmth' => ColorWarmth::Cold, 'brightness' => ColorBrightness::Dark, 'is_dusty' => false]);

        $this->get('/colors?warmth=warm')->assertSee('Warm Bright Dusty')->assertDontSee('Cold Dark Clean');
        $this->get('/colors?brightness=1')->assertSee('Cold Dark Clean')->assertDontSee('Warm Bright Dusty');
        $this->get('/colors?dusty=1')->assertSee('Warm Bright Dusty')->assertDontSee('Cold Dark Clean');
    }

    #[Test]
    public function search_matches_a_code_prefix_or_a_name_fragment(): void
    {
        $this->vitex(['name' => 'Turning Leaf', 'code' => '0741', 'slug' => 'vitex-0741-turning-leaf']);
        $this->vitex(['name' => 'Quiet Stone', 'code' => '0812', 'slug' => 'vitex-0812-quiet-stone']);

        $this->get('/colors?q=0741')->assertSee('Turning Leaf')->assertDontSee('Quiet Stone');
        $this->get('/colors?q=leaf')->assertSee('Turning Leaf')->assertDontSee('Quiet Stone');
    }

    #[Test]
    public function the_grid_respects_the_import_sort_order(): void
    {
        $this->vitex(['name' => 'Second Shade', 'sort_order' => 10_200]);
        $this->vitex(['name' => 'First Shade', 'sort_order' => 10_100]);

        $content = $this->get('/colors')->assertOk()->getContent();

        $this->assertLessThan(
            strpos($content, 'Second Shade'),
            strpos($content, 'First Shade')
        );
    }

    #[Test]
    public function the_catalogue_lists_the_imported_deck_only(): void
    {
        // House shades keep their detail pages but are no longer listed: the
        // curated block was removed from /colors on 2026-09-18.
        Color::create([
            'name' => 'Чисто бяло',
            'slug' => 'chisto-byalo',
            'hex_code' => '#FFFFFF',
            'sort_order' => 10,
            'is_active' => true,
        ]);
        $this->vitex(['name' => 'Imported Shade']);

        $this->get('/colors')
            ->assertOk()
            ->assertSee('Imported Shade')
            ->assertDontSee('Чисто бяло');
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

    #[Test]
    public function unknown_filter_values_render_the_clean_page(): void
    {
        $this->vitex(['name' => 'Still Here']);

        // Must not 302 and must not 500 — a mistyped URL is a normal event.
        $this->get('/colors?family=zzz&brightness=99&warmth=nope&page=abc')
            ->assertOk()
            ->assertSee('Still Here');
    }

    #[Test]
    public function filtered_urls_are_noindexed_and_canonicalise_to_the_clean_page(): void
    {
        $this->vitex(['family' => ColorFamily::Green]);

        $this->get('/colors?family=green')
            ->assertOk()
            ->assertSee('name="robots" content="noindex,follow"', escape: false)
            ->assertSee('<link rel="canonical" href="'.route('colors').'">', escape: false);
    }

    #[Test]
    public function the_clean_page_is_indexable_and_self_canonical(): void
    {
        $this->vitex();

        $response = $this->get('/colors')->assertOk();

        $response->assertSee('<link rel="canonical" href="'.route('colors').'">', escape: false);
        $response->assertDontSee('noindex', escape: false);
    }

    #[Test]
    public function paginated_urls_are_self_canonical_and_indexable(): void
    {
        $this->seedDeck(150);

        $this->get('/colors?page=2')
            ->assertOk()
            ->assertSee('<link rel="canonical" href="'.route('colors', ['page' => 2]).'">', escape: false)
            ->assertDontSee('noindex', escape: false);
    }

    #[Test]
    public function unrecognised_query_params_never_become_canonical(): void
    {
        // Otherwise any junk param mints a fresh self-canonical URL rendering
        // identical content — an unbounded indexable space.
        $this->vitex();

        $this->get('/colors?utm_source=viber&junk=1')
            ->assertOk()
            ->assertSee('<link rel="canonical" href="'.route('colors').'">', escape: false);
    }

    #[Test]
    public function the_detail_page_renders_with_its_code_and_copy_text(): void
    {
        $this->vitex(['name' => 'Turning Leaf', 'code' => '0741', 'slug' => 'vitex-0741-turning-leaf']);

        $this->get('/colors/vitex-0741-turning-leaf')
            ->assertOk()
            ->assertSee('Turning Leaf')
            ->assertSee('код 0741')
            ->assertSee('Vitex 0741 — Turning Leaf')
            // Links carry the slug now, so one format covers both palettes;
            // ?color= stays supported for links already shared in chats.
            ->assertSee(route('order', ['shade' => 'vitex-0741-turning-leaf']), escape: false);
    }

    #[Test]
    public function the_detail_page_404s_for_an_inactive_colour(): void
    {
        $this->vitex(['name' => 'Hidden', 'code' => '0999', 'slug' => 'vitex-0999-hidden', 'is_active' => false]);

        $this->get('/colors/vitex-0999-hidden')->assertNotFound();
    }

    #[Test]
    public function the_detail_page_404s_for_an_unknown_slug(): void
    {
        $this->get('/colors/does-not-exist')->assertNotFound();
    }

    #[Test]
    public function a_curated_shade_also_has_a_detail_page(): void
    {
        Color::create([
            'name' => 'Чисто бяло',
            'slug' => 'chisto-byalo',
            'hex_code' => '#FFFFFF',
            'is_active' => true,
        ]);

        $this->get('/colors/chisto-byalo')
            ->assertOk()
            ->assertSee('Чисто бяло')
            // No manufacturer chrome on a house shade.
            ->assertDontSee('Vitex Global Collection');
    }

    #[Test]
    public function the_detail_route_accepts_get_only(): void
    {
        $this->vitex(['code' => '0741', 'slug' => 'vitex-0741-turning-leaf']);

        $this->post('/colors/vitex-0741-turning-leaf')->assertMethodNotAllowed();
    }

    #[Test]
    public function the_catalogue_page_contains_no_form_post(): void
    {
        $this->vitex();

        $content = $this->get('/colors')->assertOk()->getContent();

        // A GET filter form is fine; a write is not.
        $this->assertDoesNotMatchRegularExpression('/method=["\']?post/i', $content);
        $this->assertStringNotContainsString('csrf-token', $content);
    }

    #[Test]
    public function an_empty_result_shows_the_bulgarian_empty_state(): void
    {
        $this->vitex(['family' => ColorFamily::Green]);

        $this->get('/colors?family=purple')
            ->assertOk()
            ->assertSee('Няма цветове по тези критерии.');
    }
}
