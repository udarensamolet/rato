<?php

namespace Tests\Feature;

use App\Enums\ColorCollection;
use App\Enums\ColorFamily;
use App\Models\Color;
use App\Models\Product;
use App\Models\Setting;
use App\Support\BusinessProfile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * JSON-LD is the main lever for appearing correctly in Google Maps and for
 * being quoted accurately by answer engines. Two properties matter most and
 * are asserted throughout: it must be valid JSON, and it must never contain
 * invented business details.
 */
class StructuredDataTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<int, array<string, mixed>>
     */
    private function schemas(string $path): array
    {
        $content = $this->get($path)->assertOk()->getContent();

        preg_match_all(
            '#<script type="application/ld\+json">(.*?)</script>#s',
            (string) $content,
            $matches
        );

        return collect($matches[1])
            ->map(function (string $json) {
                $decoded = json_decode($json, true);

                $this->assertNotNull(
                    $decoded,
                    'Structured data is not valid JSON: '.json_last_error_msg()
                );

                return $decoded;
            })
            ->all();
    }

    /**
     * @param  array<int, array<string, mixed>>  $schemas
     */
    private function ofType(array $schemas, string $type): ?array
    {
        return collect($schemas)->firstWhere('@type', $type);
    }

    private function completeProfile(): void
    {
        foreach ([
            'site_name' => 'РАТО',
            'phone' => '+359 88 123 4567',
            'email' => 'info@pato.bg',
            'street_address' => 'ул. Иван Вазов 15',
            'address_locality' => 'Пловдив',
            'postal_code' => '4000',
            'address_region' => 'Пловдив',
            'address_country' => 'BG',
            'latitude' => '42.142',
            'longitude' => '24.7453',
            'price_range' => '10–120 лв.',
            BusinessProfile::HOURS_KEY => json_encode([
                'monday' => ['open' => '08:30', 'close' => '18:00', 'closed' => false],
                'sunday' => ['open' => null, 'close' => null, 'closed' => true],
            ]),
        ] as $key => $value) {
            Setting::put($key, $value);
        }
    }

    /**
     * @return array<string, array{string}>
     */
    public static function publicPages(): array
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
    #[DataProvider('publicPages')]
    public function every_page_emits_only_valid_json(string $path): void
    {
        $this->completeProfile();

        // schemas() asserts each block parses.
        $this->assertNotEmpty($this->schemas($path));
    }

    #[Test]
    public function an_incomplete_profile_emits_no_local_business(): void
    {
        // Nothing seeded: no address, no phone.
        $schemas = $this->schemas('/');

        $this->assertNull($this->ofType($schemas, 'HardwareStore'));
        // Telling Google a fake address is worse than telling it nothing.
        $this->assertStringNotContainsString('PostalAddress', $this->get('/')->getContent());
    }

    #[Test]
    public function the_website_graph_does_not_reference_a_business_that_is_not_emitted(): void
    {
        $website = $this->ofType($this->schemas('/'), 'WebSite');

        $this->assertNotNull($website);
        $this->assertArrayNotHasKey('publisher', $website, 'Dangling @id reference.');
    }

    #[Test]
    public function a_complete_profile_emits_the_local_business(): void
    {
        $this->completeProfile();

        $business = $this->ofType($this->schemas('/contact'), 'HardwareStore');

        $this->assertNotNull($business);
        $this->assertSame('РАТО', $business['name']);
        $this->assertSame('+359881234567', $business['telephone']);
        $this->assertSame('ул. Иван Вазов 15', $business['address']['streetAddress']);
        $this->assertSame('Пловдив', $business['address']['addressLocality']);
        $this->assertSame('4000', $business['address']['postalCode']);
        $this->assertSame('BG', $business['address']['addressCountry']);
        $this->assertSame(42.142, $business['geo']['latitude']);
        $this->assertSame(24.7453, $business['geo']['longitude']);
    }

    #[Test]
    public function a_national_phone_number_is_published_in_international_form(): void
    {
        $this->completeProfile();

        // "0894 717 313" is what the shop prints and what a customer reads
        // out, but it does not dial from abroad and matches a Google Business
        // Profile less reliably than the E.164 form.
        Setting::put('phone', '0894 717 313');

        $this->assertSame('+359894717313', business()->phoneForLinks());
        $this->assertSame('0894 717 313', business()->phone(), 'The displayed number must stay national.');

        $business = $this->ofType($this->schemas('/contact'), 'HardwareStore');
        $this->assertSame('+359894717313', $business['telephone']);

        $this->get('/contact')->assertOk()->assertSee('tel:+359894717313', escape: false);
    }

    #[Test]
    public function an_already_international_number_is_left_alone(): void
    {
        $this->completeProfile();

        Setting::put('phone', '+359 2 123 4567');

        $this->assertSame('+35921234567', business()->phoneForLinks());
    }

    #[Test]
    public function opening_hours_match_the_settings_and_omit_closed_days(): void
    {
        $this->completeProfile();

        $business = $this->ofType($this->schemas('/contact'), 'HardwareStore');
        $hours = collect($business['openingHoursSpecification']);

        $this->assertSame(1, $hours->count(), 'Only the one open day should appear.');
        $this->assertSame('https://schema.org/Monday', $hours->first()['dayOfWeek']);
        $this->assertSame('08:30', $hours->first()['opens']);
        $this->assertSame('18:00', $hours->first()['closes']);
    }

    #[Test]
    public function the_displayed_hours_match_the_structured_hours(): void
    {
        // One source of truth: a drift here is invisible to a human but tells
        // Google something different from what the page says.
        $this->completeProfile();

        $this->get('/contact')
            ->assertOk()
            ->assertSee('Понеделник: 08:30 – 18:00');
    }

    #[Test]
    public function bulgarian_text_is_not_escaped(): void
    {
        $this->completeProfile();

        $this->get('/contact')
            ->assertOk()
            // ул would still be valid JSON but unreadable in review.
            ->assertSee('"streetAddress":"ул. Иван Вазов 15"', escape: false);
    }

    #[Test]
    public function no_purchasable_offer_is_ever_advertised(): void
    {
        $this->completeProfile();

        foreach (self::publicPages() as [$path]) {
            $raw = json_encode($this->schemas($path));

            $this->assertStringNotContainsString('"price"', (string) $raw, "Price found on {$path}");
            $this->assertStringNotContainsString('priceCurrency', (string) $raw, "priceCurrency on {$path}");
            $this->assertStringNotContainsString('AggregateOffer', (string) $raw);
            $this->assertStringNotContainsString('InStock', (string) $raw);
        }
    }

    #[Test]
    public function the_tinting_service_is_described_without_a_price(): void
    {
        $this->completeProfile();

        $business = $this->ofType($this->schemas('/'), 'HardwareStore');
        $offer = $business['makesOffer'];

        $this->assertSame('Service', $offer['itemOffered']['@type']);
        $this->assertSame('Тониране на бои на място', $offer['itemOffered']['name']);
        $this->assertArrayNotHasKey('price', $offer);
    }

    #[Test]
    public function the_search_action_points_at_a_url_that_actually_works(): void
    {
        $website = $this->ofType($this->schemas('/'), 'WebSite');
        $template = $website['potentialAction']['target']['urlTemplate'];

        $this->assertStringContainsString('/colors?q={search_term_string}', $template);

        // Prove the endpoint behind the template is real.
        $this->get(str_replace('{search_term_string}', 'vanilla', $template))->assertOk();
    }

    #[Test]
    public function the_offers_page_lists_products_without_pricing_them(): void
    {
        Product::create([
            'name' => 'Латекс за вътрешно боядисване',
            'slug' => 'lateks',
            'starting_price' => 18.90,
            'is_active' => true,
        ]);

        $list = $this->ofType($this->schemas('/offers'), 'ItemList');

        $this->assertNotNull($list);
        $this->assertSame('Латекс за вътрешно боядисване', $list['itemListElement'][0]['name']);
        $this->assertStringNotContainsString('18.9', json_encode($list));
    }

    #[Test]
    public function a_colour_page_carries_product_and_breadcrumb_data(): void
    {
        $color = Color::create([
            'name' => 'Turning Leaf',
            'slug' => 'vitex-0741-turning-leaf',
            'hex_code' => '#4D774E',
            'collection' => ColorCollection::VitexGlobal,
            'code' => '0741',
            'family' => ColorFamily::Green,
            'is_active' => true,
        ]);

        $schemas = $this->schemas('/colors/'.$color->slug);

        $product = $this->ofType($schemas, 'Product');
        $this->assertSame('Turning Leaf', $product['name']);
        $this->assertSame('0741', $product['sku']);
        $this->assertSame('Vitex', $product['brand']['name']);
        $this->assertArrayNotHasKey('offers', $product);

        $crumbs = $this->ofType($schemas, 'BreadcrumbList');
        $this->assertCount(4, $crumbs['itemListElement']);
        $this->assertSame('Turning Leaf', $crumbs['itemListElement'][3]['name']);
    }

    #[Test]
    public function admin_text_cannot_break_out_of_the_script_block(): void
    {
        $this->completeProfile();
        Setting::put('site_name', 'РАТО</script><script>alert(1)</script>');

        $content = $this->get('/')->assertOk()->getContent();

        $this->assertStringNotContainsString('<script>alert(1)</script>', (string) $content);
        // Still valid JSON after escaping.
        $this->schemas('/');
    }
}
