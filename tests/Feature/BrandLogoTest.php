<?php

namespace Tests\Feature;

use App\Support\Brand;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * The logo is a committed file, not an upload, so the site has to behave in
 * both states: before the real asset is added and after.
 *
 * IMPORTANT: every test here runs against a throwaway directory under public/,
 * never public/images. An earlier version of this file wrote a stub to the real
 * public/images/logo.svg and deleted it on teardown, destroying the operator's
 * uploaded logo. The sandbox below is what stops that happening again.
 */
class BrandLogoTest extends TestCase
{
    use RefreshDatabase;

    private string $sandbox;

    protected function setUp(): void
    {
        parent::setUp();

        $this->sandbox = 'testing-brand-'.bin2hex(random_bytes(6));
        config(['brand.directory' => $this->sandbox]);

        mkdir(public_path($this->sandbox), 0777, true);

        Brand::flush();
    }

    protected function tearDown(): void
    {
        $dir = public_path($this->sandbox);

        // Guard against ever deleting a real asset directory.
        if (is_dir($dir) && str_starts_with($this->sandbox, 'testing-brand-')) {
            foreach ((array) glob($dir.'/*') as $file) {
                @unlink((string) $file);
            }
            @rmdir($dir);
        }

        Brand::flush();

        parent::tearDown();
    }

    private function writeAsset(string $file, string $contents): void
    {
        file_put_contents(public_path($this->sandbox.'/'.$file), $contents);

        Brand::flush();
    }

    private function svg(): string
    {
        return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 120 32"><rect width="120" height="32"/></svg>';
    }

    #[Test]
    public function the_sandbox_is_isolated_from_the_real_brand_directory(): void
    {
        $this->assertNotSame('images', Brand::directory());
        $this->assertStringStartsWith('testing-brand-', Brand::directory());
    }

    #[Test]
    public function the_header_falls_back_to_a_placeholder_when_no_mark_is_present(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('PATO')
            ->assertSee('>PA</span>', escape: false)
            ->assertDontSee('logo.svg');
    }

    #[Test]
    public function the_header_pairs_the_mark_with_live_text(): void
    {
        // The full lockup carries a two-line tagline that is illegible at
        // header height, so the header uses the mark plus real text.
        $this->writeAsset(Brand::MARK, $this->svg());

        $content = $this->get('/')->assertOk()->getContent();

        $this->assertStringContainsString('logo-mark.svg?v=', $content);
        $this->assertStringContainsString('<span>PATO</span>', $content);
        $this->assertStringNotContainsString('>PA</span>', $content);
    }

    #[Test]
    public function the_full_lockup_is_used_in_the_footer_only(): void
    {
        $this->writeAsset(Brand::FULL, $this->svg());
        $this->writeAsset(Brand::MARK, $this->svg());

        $content = $this->get('/')->assertOk()->getContent();

        $this->assertSame(
            1,
            substr_count($content, 'logo.svg?v='),
            'The wordmark lockup belongs in the footer and nowhere else.'
        );
    }

    #[Test]
    public function the_mark_is_used_for_the_favicon(): void
    {
        $this->writeAsset(Brand::MARK, $this->svg());

        $this->get('/')
            ->assertOk()
            ->assertSee('rel="icon" type="image/svg+xml"', escape: false)
            ->assertSee('logo-mark.svg?v=', escape: false);
    }

    #[Test]
    public function no_favicon_link_is_emitted_before_the_mark_exists(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertDontSee('rel="icon" type="image/svg+xml"', escape: false);
    }

    #[Test]
    public function the_social_image_is_only_advertised_when_a_png_exists(): void
    {
        $this->get('/')->assertOk()->assertDontSee('property="og:image"', escape: false);

        // 1x1 transparent PNG.
        $this->writeAsset(Brand::SOCIAL, base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg=='
        ));

        $this->get('/')
            ->assertOk()
            ->assertSee('property="og:image"', escape: false)
            ->assertSee('name="twitter:card"', escape: false);
    }

    #[Test]
    public function an_empty_asset_is_treated_as_missing(): void
    {
        // public/favicon.ico ships as a zero-byte file; declaring it would give
        // browsers a broken icon rather than letting them fall back.
        $this->writeAsset(Brand::FULL, '');

        $this->assertFalse(Brand::has(Brand::FULL));
        $this->assertNull(Brand::url(Brand::FULL));

        $this->get('/')->assertOk()->assertDontSee('logo.svg');
    }

    #[Test]
    public function the_url_is_cache_busted_by_modification_time(): void
    {
        $this->writeAsset(Brand::FULL, $this->svg());

        $this->assertMatchesRegularExpression(
            '#/logo\.svg\?v=\d+$#',
            (string) Brand::url(Brand::FULL)
        );
    }

    #[Test]
    public function the_aspect_ratio_is_read_from_the_view_box(): void
    {
        // Without this the header reflows once the logo loads.
        $this->writeAsset(Brand::FULL, $this->svg());

        $this->assertSame('120 / 32', Brand::ratio(Brand::FULL));

        $this->get('/')->assertOk()->assertSee('aspect-ratio: 120 / 32', escape: false);
    }

    #[Test]
    public function a_missing_view_box_yields_no_ratio_rather_than_breaking(): void
    {
        $this->writeAsset(Brand::FULL, '<svg xmlns="http://www.w3.org/2000/svg"><rect/></svg>');

        $this->assertNull(Brand::ratio(Brand::FULL));
        $this->get('/')->assertOk();
    }

    #[Test]
    public function the_catalogue_and_order_pages_still_render_with_a_logo(): void
    {
        $this->writeAsset(Brand::FULL, $this->svg());
        $this->writeAsset(Brand::MARK, $this->svg());

        foreach (['/', '/colors', '/offers', '/order', '/contact'] as $path) {
            $this->get($path)->assertOk();
        }
    }
}
