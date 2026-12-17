<?php

namespace Tests\Feature;

use App\Enums\ColorCollection;
use App\Models\Color;
use App\Models\Setting;
use App\Support\BusinessProfile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class SeoEndpointsTest extends TestCase
{
    use RefreshDatabase;

    private function vitexColor(string $code = '0741', bool $active = true): Color
    {
        return Color::create([
            'name' => 'Shade '.$code,
            'slug' => 'vitex-'.$code.'-shade',
            'hex_code' => '#AABBCC',
            'collection' => ColorCollection::VitexGlobal,
            'code' => $code,
            'is_active' => $active,
        ]);
    }

    // ---------------------------------------------------------------- robots

    #[Test]
    public function no_static_robots_file_shadows_the_route(): void
    {
        /*
         * public/.htaccess serves an existing file before routing, so a
         * public/robots.txt would silently win and ship a sitemap-less file to
         * production. It was deleted deliberately; this keeps it deleted.
         */
        $this->assertFileDoesNotExist(public_path('robots.txt'));
    }

    #[Test]
    public function robots_txt_is_served_as_plain_text_with_the_sitemap(): void
    {
        $response = $this->get('/robots.txt')->assertOk();

        $this->assertStringStartsWith('text/plain', (string) $response->headers->get('Content-Type'));
        $response->assertSee('Sitemap: '.route('sitemap'), escape: false);
        $response->assertSee('Disallow: /admin', escape: false);
    }

    #[Test]
    public function robots_does_not_block_pages_that_rely_on_a_noindex_tag(): void
    {
        // Blocking these would stop crawlers ever reading the noindex, so the
        // URLs could still be indexed without a snippet.
        $content = (string) $this->get('/robots.txt')->assertOk()->getContent();

        $this->assertStringNotContainsString('Disallow: /colors', $content);
        $this->assertStringNotContainsString('Disallow: /?', $content);
    }

    // --------------------------------------------------------------- sitemap

    #[Test]
    public function the_sitemap_is_valid_xml_listing_the_public_pages(): void
    {
        $response = $this->get('/sitemap.xml')->assertOk();

        $this->assertStringStartsWith('application/xml', (string) $response->headers->get('Content-Type'));

        $xml = simplexml_load_string((string) $response->getContent());
        $this->assertNotFalse($xml, 'Sitemap is not well-formed XML.');

        $locs = [];
        foreach ($xml->url as $url) {
            $locs[] = (string) $url->loc;
        }

        foreach ([route('home'), route('colors'), route('offers'), route('order'), route('contact')] as $expected) {
            $this->assertContains($expected, $locs);
        }
    }

    #[Test]
    public function every_sitemap_url_is_absolute(): void
    {
        $xml = simplexml_load_string((string) $this->get('/sitemap.xml')->getContent());

        foreach ($xml->url as $url) {
            $this->assertStringStartsWith('http', (string) $url->loc);
        }
    }

    #[Test]
    public function colour_pages_are_excluded_from_the_sitemap_by_default(): void
    {
        $this->vitexColor();

        $this->get('/sitemap.xml')
            ->assertOk()
            ->assertDontSee('vitex-0741-shade');
    }

    #[Test]
    public function colour_pages_join_the_sitemap_when_indexing_is_enabled(): void
    {
        $this->vitexColor();
        Setting::put('index_color_pages', '1');

        $this->get('/sitemap.xml')
            ->assertOk()
            ->assertSee('vitex-0741-shade');
    }

    #[Test]
    public function inactive_colours_never_reach_the_sitemap(): void
    {
        $this->vitexColor('0800', active: false);
        Setting::put('index_color_pages', '1');

        $this->get('/sitemap.xml')
            ->assertOk()
            ->assertDontSee('vitex-0800-shade');
    }

    // ------------------------------------------------------------- llms.txt

    #[Test]
    public function llms_txt_describes_the_business_accurately(): void
    {
        Setting::put('phone', '+359 88 123 4567');
        Setting::put('street_address', 'ул. Иван Вазов 15');
        Setting::put('address_locality', 'Пловдив');
        Setting::put(BusinessProfile::HOURS_KEY, json_encode([
            'monday' => ['open' => '08:30', 'close' => '18:00', 'closed' => false],
        ]));

        $response = $this->get('/llms.txt')->assertOk();

        $this->assertStringStartsWith('text/plain', (string) $response->headers->get('Content-Type'));

        $response->assertSee('РАТО', escape: false);
        $response->assertSee('Пловдив', escape: false);
        $response->assertSee('+359 88 123 4567', escape: false);
        $response->assertSee('Понеделник: 08:30 – 18:00', escape: false);
        $response->assertSee(route('colors'), escape: false);
    }

    #[Test]
    public function llms_txt_states_that_the_site_takes_no_orders(): void
    {
        // The single most important fact for an assistant to get right about
        // this business — it must not tell anyone they can buy online.
        $this->get('/llms.txt')
            ->assertOk()
            ->assertSee('а не онлайн магазин', escape: false)
            ->assertSee('няма плащане онлайн', escape: false);
    }

    // ------------------------------------------------------- colour indexing

    #[Test]
    public function colour_pages_are_noindex_by_default(): void
    {
        $color = $this->vitexColor();

        $this->get('/colors/'.$color->slug)
            ->assertOk()
            ->assertSee('name="robots" content="noindex,follow"', escape: false);
    }

    #[Test]
    public function colour_pages_become_indexable_when_the_setting_is_on(): void
    {
        $color = $this->vitexColor();
        Setting::put('index_color_pages', '1');

        $this->get('/colors/'.$color->slug)
            ->assertOk()
            ->assertDontSee('noindex', escape: false);
    }

    #[Test]
    public function the_five_main_pages_stay_indexable(): void
    {
        foreach (['/', '/colors', '/offers', '/order', '/contact'] as $path) {
            $this->get($path)
                ->assertOk()
                ->assertDontSee('noindex', escape: false)
                // Without max-image-preview Google caps the preview at a
                // thumbnail; the social card is 1200x630 for a reason.
                ->assertSee('content="index,follow,max-image-preview:large"', escape: false);
        }
    }

    // ------------------------------------------------------------- discovery

    #[Test]
    public function the_seo_endpoints_accept_get_only(): void
    {
        foreach (['/sitemap.xml', '/robots.txt', '/llms.txt'] as $path) {
            $this->post($path)->assertMethodNotAllowed();
        }
    }

    #[Test]
    public function the_social_image_is_advertised_and_is_a_raster_file(): void
    {
        // Social platforms and Google's rich results cannot use SVG.
        $this->assertFileExists(public_path('images/og-image.png'));

        $this->get('/')
            ->assertOk()
            ->assertSee('property="og:image"', escape: false)
            ->assertSee('og-image.png', escape: false);
    }
}
