<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Support\BusinessProfile;
use App\Support\StructuredData;
use Database\Seeders\ProductSeeder;
use Database\Seeders\SettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * What a search engine or an answer engine reads off a page: the title, the
 * page entity, the identity of the business behind it, and the pages it is
 * told not to index.
 */
class SeoMetadataTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<int, array<string, mixed>>
     */
    private function schemas(string $path): array
    {
        preg_match_all(
            '#<script type="application/ld\+json">(.*?)</script>#s',
            (string) $this->get($path)->assertOk()->getContent(),
            $matches
        );

        return collect($matches[1])
            ->map(function (string $json) {
                $decoded = json_decode($json, true);
                $this->assertIsArray($decoded, 'Invalid JSON-LD block.');

                return $decoded;
            })
            ->all();
    }

    /**
     * @param  array<int, array<string, mixed>>  $schemas
     * @return array<string, mixed>|null
     */
    private function ofType(array $schemas, string $type): ?array
    {
        return collect($schemas)->firstWhere('@type', $type);
    }

    private function title(string $path): string
    {
        preg_match('#<title>(.*?)</title>#s', (string) $this->get($path)->assertOk()->getContent(), $m);

        return trim($m[1] ?? '');
    }

    // ------------------------------------------------------------- page entity

    /**
     * @return array<string, array{string, string}>
     */
    public static function pageTypes(): array
    {
        return [
            'home' => ['/', 'WebPage'],
            'colours' => ['/colors', 'CollectionPage'],
            'products' => ['/offers', 'CollectionPage'],
            'order' => ['/order', 'WebPage'],
            'contact' => ['/contact', 'ContactPage'],
        ];
    }

    #[Test]
    #[DataProvider('pageTypes')]
    public function every_page_describes_itself_and_joins_the_graph(string $path, string $type): void
    {
        $this->seed(SettingsSeeder::class);

        $page = $this->ofType($this->schemas($path), $type);

        $this->assertNotNull($page, "No {$type} on {$path}.");
        $this->assertSame(url($path === '/' ? '/' : $path).'#webpage', $page['@id']);
        $this->assertSame('bg-BG', $page['inLanguage']);
        $this->assertSame(url('/').'#website', $page['isPartOf']['@id']);
        // Seeded details are complete, so the page points at the business.
        $this->assertSame(url('/').'#business', $page['about']['@id']);
        $this->assertNotEmpty($page['name']);
    }

    #[Test]
    public function an_unknown_page_type_degrades_to_a_plain_web_page(): void
    {
        $schema = app(StructuredData::class)->webPage('NonsenseType', url('/x'), 'X');

        $this->assertSame('WebPage', $schema['@type']);
    }

    #[Test]
    public function a_page_entity_never_points_at_a_business_that_is_not_emitted(): void
    {
        // Nothing seeded: no address, no phone, so no LocalBusiness block.
        $page = $this->ofType($this->schemas('/'), 'WebPage');

        $this->assertNotNull($page);
        $this->assertArrayNotHasKey('about', $page, 'Dangling @id reference.');
    }

    // ------------------------------------------------------------------ titles

    #[Test]
    public function titles_carry_the_city_so_local_searches_can_match_them(): void
    {
        $this->seed(SettingsSeeder::class);

        $this->assertStringContainsString('София', $this->title('/'));
        $this->assertStringContainsString('София', $this->title('/colors'));
        $this->assertStringContainsString('София', $this->title('/offers'));
        // The contact page carries the whole address — it is the page a local
        // search should land on.
        $this->assertStringContainsString('ул. Константин Стоилов 55, София', $this->title('/contact'));
    }

    #[Test]
    public function titles_survive_an_empty_address_without_stray_punctuation(): void
    {
        // A fresh install has no city at all.
        $this->assertSame('Цветове Vitex за тониране — РАТО', $this->title('/colors'));
        $this->assertSame('Контакти — РАТО', $this->title('/contact'));
    }

    #[Test]
    public function paginated_catalogue_pages_do_not_share_one_title(): void
    {
        $this->assertStringNotContainsString('страница', $this->title('/colors'));
        $this->assertStringContainsString('страница 2', $this->title('/colors?page=2'));
    }

    // ---------------------------------------------------------------- identity

    #[Test]
    public function the_brand_is_never_written_with_latin_lookalikes(): void
    {
        // Latin P-A-T-O and Cyrillic Р-А-Т-О are indistinguishable on screen but
        // are different words to a search engine. Written as escapes so this
        // test cannot itself be "corrected" into the wrong alphabet.
        $latin = "\x50\x41\x54\x4F";
        $cyrillic = "\u{0420}\u{0410}\u{0422}\u{041E}";

        $this->seed([SettingsSeeder::class, ProductSeeder::class]);

        foreach (['/', '/colors', '/offers', '/order', '/contact', '/llms.txt'] as $path) {
            $content = (string) $this->get($path)->assertOk()->getContent();

            $this->assertStringNotContainsString($latin, $content, "Latin lookalike on {$path}.");
            $this->assertStringContainsString($cyrillic, $content);
        }
    }

    #[Test]
    public function the_latin_and_registered_spellings_are_published_as_alternate_names(): void
    {
        $this->seed(SettingsSeeder::class);

        $schemas = $this->schemas('/');

        // rato.bg is Latin, and Google Maps lists the shop as "ЕТ РАТО".
        $this->assertSame(['RATO', 'ЕТ РАТО'], $this->ofType($schemas, 'HardwareStore')['alternateName']);
        $this->assertSame(['RATO', 'ЕТ РАТО'], $this->ofType($schemas, 'WebSite')['alternateName']);
    }

    #[Test]
    public function the_primary_name_is_not_repeated_as_its_own_alternate(): void
    {
        Setting::put('site_name', 'РАТО');
        Setting::put('alternate_names', 'RATO, рато , ЕТ РАТО, RATO');

        $this->assertSame(['RATO', 'ЕТ РАТО'], business()->alternateNames());
    }

    #[Test]
    public function a_maps_search_link_is_never_published_as_proof_of_identity(): void
    {
        $this->seed(SettingsSeeder::class);
        Setting::put('facebook_url', 'https://www.facebook.com/patobg');

        $business = $this->ofType($this->schemas('/'), 'HardwareStore');

        // A ?q= link describes a query, not the shop.
        $this->assertSame(['https://www.facebook.com/patobg'], $business['sameAs']);
        $this->assertStringContainsString('/maps/search/', $business['hasMap']);
    }

    #[Test]
    public function a_real_google_business_profile_link_stays_in_same_as(): void
    {
        $this->seed(SettingsSeeder::class);
        Setting::put('maps_url', 'https://maps.app.goo.gl/abc123');

        $business = $this->ofType($this->schemas('/'), 'HardwareStore');

        $this->assertContains('https://maps.app.goo.gl/abc123', $business['sameAs']);
    }

    #[Test]
    public function the_seeder_publishes_no_borrowed_social_profiles(): void
    {
        $this->seed(SettingsSeeder::class);

        // instagram.com/pato belongs to somebody else.
        $this->assertSame([], business()->socialUrls());
        $this->assertArrayNotHasKey('sameAs', $this->ofType($this->schemas('/'), 'HardwareStore'));
        $this->assertArrayNotHasKey('email', $this->ofType($this->schemas('/'), 'HardwareStore'));
    }

    #[Test]
    public function trader_details_reach_both_the_footer_and_the_schema_once_entered(): void
    {
        $this->seed(SettingsSeeder::class);

        $this->get('/')->assertOk()->assertDontSee('ЕИК');

        Setting::put('legal_name', 'ЕТ РАТО');
        Setting::put('company_eik', '123456789');
        Setting::put('vat_number', 'BG123456789');

        $this->get('/')->assertOk()->assertSee('ЕТ РАТО')->assertSee('ЕИК 123456789');

        $business = $this->ofType($this->schemas('/'), 'HardwareStore');
        $this->assertSame('ЕТ РАТО', $business['legalName']);
        $this->assertSame('123456789', $business['taxID']);
        $this->assertSame('BG123456789', $business['vatID']);
    }

    // ------------------------------------------------------------ verification

    #[Test]
    public function search_console_tokens_are_accepted_bare_or_as_a_pasted_meta_tag(): void
    {
        Setting::put('google_site_verification', 'abc123token');
        Setting::put('bing_site_verification', '<meta name="msvalidate.01" content="BING456" />');

        $this->get('/')
            ->assertOk()
            ->assertSee('<meta name="google-site-verification" content="abc123token">', escape: false)
            ->assertSee('<meta name="msvalidate.01" content="BING456">', escape: false);
    }

    #[Test]
    public function no_verification_tags_are_emitted_when_nothing_is_configured(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertDontSee('google-site-verification', escape: false)
            ->assertDontSee('msvalidate.01', escape: false);
    }

    // ------------------------------------------------------------- breadcrumbs

    #[Test]
    public function the_inner_pages_all_carry_breadcrumbs(): void
    {
        foreach (['/colors', '/offers', '/order', '/contact'] as $path) {
            $crumbs = $this->ofType($this->schemas($path), 'BreadcrumbList');

            $this->assertNotNull($crumbs, "No breadcrumbs on {$path}.");
            $this->assertSame('Начало', $crumbs['itemListElement'][0]['name']);
        }
    }

    #[Test]
    public function the_faq_is_marked_up_once_across_the_site(): void
    {
        Setting::put(BusinessProfile::FAQ_KEY, json_encode([
            ['question' => 'Въпрос?', 'answer' => 'Отговор.'],
        ], JSON_UNESCAPED_UNICODE));

        $this->assertNotNull($this->ofType($this->schemas('/order'), 'FAQPage'));

        // Same questions are visible on /contact, but marking them up twice is
        // duplicate structured data.
        $this->assertNull($this->ofType($this->schemas('/contact'), 'FAQPage'));
        $this->get('/contact')->assertOk()->assertSee('Отговор.');
    }

    // ------------------------------------------------------------- error pages

    #[Test]
    public function an_unknown_url_returns_a_bulgarian_404_that_keeps_the_visitor(): void
    {
        $response = $this->get('/no-such-page');

        $response->assertNotFound()
            ->assertSee('Страницата не е намерена')
            ->assertSee('noindex', escape: false)
            // Routes out, so neither a visitor nor a crawler hits a dead end.
            ->assertSee(route('colors'), escape: false)
            ->assertSee(route('contact'), escape: false);
    }

    #[Test]
    public function server_errors_show_the_bulgarian_page_not_the_framework_default(): void
    {
        config(['app.debug' => false]);
        Route::get('/_boom', fn () => throw new \RuntimeException('database is gone'));
        Route::get('/_down', fn () => abort(503));

        $this->get('/_boom')->assertStatus(500)->assertSee('Сайтът временно не отговаря')->assertDontSee('database is gone');
        $this->get('/_down')->assertStatus(503)->assertSee('Сайтът временно не отговаря');
    }

    #[Test]
    public function the_404_page_does_not_claim_to_be_a_page_worth_indexing(): void
    {
        $content = (string) $this->get('/no-such-page')->getContent();

        $this->assertStringNotContainsString('#webpage', $content);
    }

    // ----------------------------------------------------------------- robots

    #[Test]
    public function no_ai_crawler_is_blocked(): void
    {
        $content = (string) $this->get('/robots.txt')->assertOk()->getContent();

        foreach (['GPTBot', 'ClaudeBot', 'PerplexityBot', 'Google-Extended', 'OAI-SearchBot'] as $agent) {
            $this->assertStringNotContainsString("User-agent: {$agent}\nDisallow: /", $content);
        }

        $this->assertStringContainsString('Allow: /', $content);
    }
}
