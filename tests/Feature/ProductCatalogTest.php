<?php

namespace Tests\Feature;

use App\Enums\ColorCollection;
use App\Enums\TintPalette;
use App\Filament\Resources\Products\Pages\CreateProduct;
use App\Models\Color;
use App\Models\Product;
use App\Models\User;
use Database\Seeders\ProductSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Interior / exterior categories and per-product tint palettes.
 *
 * The two claims that matter to a customer are where a product belongs and
 * whether it can be tinted, so both are checked on the page, in /llms.txt and
 * against the seeded range.
 */
class ProductCatalogTest extends TestCase
{
    use RefreshDatabase;

    private const BOTH_PALETTES = [TintPalette::Global->value, TintPalette::Colorfull->value];

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function product(string $name, array $attributes = []): Product
    {
        return Product::create(array_merge([
            'name' => $name,
            'slug' => Str::slug($name),
            'is_active' => true,
        ], $attributes));
    }

    // ---------------------------------------------------------------- /offers

    #[Test]
    public function products_are_grouped_into_interior_and_exterior_sections(): void
    {
        $this->product('Само интериор', ['is_interior' => true]);
        $this->product('Само екстериор', ['is_exterior' => true]);
        $this->product('Грунд за навсякъде', ['is_interior' => true, 'is_exterior' => true]);

        // Counted in the visible markup only: the JSON-LD ItemList names each
        // product once more, and that is asserted separately below.
        $content = (string) preg_replace(
            '#<script type="application/ld\+json">.*?</script>#s',
            '',
            (string) $this->get('/offers')->assertOk()->getContent()
        );

        $interior = strpos($content, 'id="interior"');
        $exterior = strpos($content, 'id="exterior"');

        $this->assertNotFalse($interior, 'Interior section missing.');
        $this->assertNotFalse($exterior, 'Exterior section missing.');
        $this->assertLessThan($exterior, $interior, 'Interior should come first.');

        // A product in both categories is listed in both sections.
        $this->assertSame(2, substr_count($content, 'Грунд за навсякъде'));
        $this->assertSame(1, substr_count($content, 'Само интериор'));

        $interiorSection = substr($content, $interior, $exterior - $interior);
        $this->assertStringContainsString('Само интериор', $interiorSection);
        $this->assertStringNotContainsString('Само екстериор', $interiorSection);
    }

    #[Test]
    public function a_product_without_a_category_goes_to_other_products_instead_of_vanishing(): void
    {
        $this->product('Боя с категория', ['is_interior' => true]);
        $this->product('Продукт без категория');

        $this->get('/offers')
            ->assertOk()
            ->assertSee('Други продукти')
            ->assertSee('Продукт без категория');
    }

    #[Test]
    public function jump_links_appear_only_when_there_is_more_than_one_section(): void
    {
        $this->product('Само интериор', ['is_interior' => true]);

        $this->get('/offers')->assertOk()->assertDontSee('href="#interior"', escape: false);

        $this->product('Само екстериор', ['is_exterior' => true]);

        $this->get('/offers')
            ->assertOk()
            ->assertSee('href="#interior"', escape: false)
            ->assertSee('href="#exterior"', escape: false);
    }

    #[Test]
    public function a_tintable_paint_links_its_palettes_and_a_primer_does_not(): void
    {
        $this->product('Тонируема боя', ['is_interior' => true, 'tint_palettes' => self::BOTH_PALETTES]);
        $this->product('Бял грунд', ['is_interior' => true, 'tint_palettes' => []]);

        $content = (string) $this->get('/offers')->assertOk()->getContent();

        // One card carries the row; the primer's card does not.
        $this->assertSame(1, substr_count($content, 'Тонира се в:'));

        // Both palettes are imported, so both chips stay on this site.
        $this->assertStringContainsString('href="'.route('colors').'"', $content);
        $this->assertStringContainsString('href="'.TintPalette::Colorfull->url().'"', $content);
        $this->assertStringNotContainsString('vitex.gr', $content);

        $this->assertStringContainsString('Палитри за тониране', $content);
    }

    #[Test]
    public function each_palette_card_counts_its_own_shades(): void
    {
        $this->product('Тонируема боя', ['is_interior' => true, 'tint_palettes' => self::BOTH_PALETTES]);

        $shade = function (ColorCollection $collection, int $n): void {
            Color::create([
                'name' => $collection->value.' '.$n,
                'slug' => $collection->value.'-'.$n,
                'hex_code' => '#AABBCC',
                'collection' => $collection,
                'code' => strtoupper(substr($collection->value, 6, 1)).$n,
                'is_active' => true,
            ]);
        };

        foreach (range(1, 3) as $n) {
            $shade(ColorCollection::VitexGlobal, $n);
        }

        foreach (range(1, 2) as $n) {
            $shade(ColorCollection::VitexColorfull, $n);
        }

        $content = (string) $this->get('/offers')->assertOk()->getContent();

        // Both cards once shared the Global count, telling visitors the
        // Colorfull deck was four times the size it is.
        $this->assertStringContainsString('Разгледайте 3 нюанса', $content);
        $this->assertStringContainsString('Разгледайте 2 нюанса', $content);
    }

    #[Test]
    public function the_palette_panel_is_hidden_when_nothing_on_the_page_is_tintable(): void
    {
        $this->product('Безцветен грунд', ['is_exterior' => true]);

        $this->get('/offers')
            ->assertOk()
            ->assertDontSee('Палитри за тониране')
            ->assertDontSee('Тонира се в:');
    }

    #[Test]
    public function unknown_palette_values_are_dropped_rather_than_breaking_the_page(): void
    {
        $product = $this->product('Боя със стара палитра', [
            'is_interior' => true,
            'tint_palettes' => ['vitex_global', 'discontinued_palette'],
        ]);

        $this->assertSame([TintPalette::Global], $product->tintPalettes()->all());

        $this->get('/offers')
            ->assertOk()
            ->assertSee('Global Collection')
            ->assertDontSee('discontinued_palette');
    }

    #[Test]
    public function palettes_are_listed_in_a_fixed_order_whatever_order_they_were_ticked_in(): void
    {
        $product = $this->product('Боя', ['tint_palettes' => array_reverse(self::BOTH_PALETTES)]);

        $this->assertSame([TintPalette::Global, TintPalette::Colorfull], $product->tintPalettes()->all());
    }

    #[Test]
    public function a_product_in_both_sections_is_listed_once_in_structured_data(): void
    {
        $this->product('Грунд за навсякъде', ['is_interior' => true, 'is_exterior' => true]);

        $content = (string) $this->get('/offers')->assertOk()->getContent();
        preg_match('#<script type="application/ld\+json">(\{[^<]*"ItemList"[^<]*)</script>#', $content, $m);

        $this->assertNotEmpty($m, 'No ItemList schema found.');
        $this->assertCount(1, json_decode($m[1], true)['itemListElement']);
    }

    // ------------------------------------------------------------ seeded range

    #[Test]
    public function the_seeded_range_is_filed_the_way_the_shop_listed_it(): void
    {
        $this->seed(ProductSeeder::class);

        $active = Product::query()->active()->get()->keyBy('slug');

        $this->assertCount(11, $active);

        $interior = $active->filter->is_interior->keys()->sort()->values()->all();
        $exterior = $active->filter->is_exterior->keys()->sort()->values()->all();

        $this->assertSame([
            'aspire', 'blanco-eco', 'durovit', 'gypsum-board-primer', 'primer-100-acrylic',
            'vitex-classic', 'vitex-eco', 'vitex-kitchen-bath', 'vitosin',
        ], $interior);

        $this->assertSame(['acrylan', 'durovit', 'vito-acrylic', 'vitosin'], $exterior);
    }

    #[Test]
    public function only_the_paints_are_seeded_as_tintable(): void
    {
        $this->seed(ProductSeeder::class);

        $tintable = Product::query()->active()->get()
            ->filter(fn (Product $product) => $product->isTintable());

        // Vitex sells the five primers white, colourless or semi-transparent.
        $this->assertSame(
            ['acrylan', 'aspire', 'vitex-classic', 'vitex-eco', 'vitex-kitchen-bath', 'vito-acrylic'],
            $tintable->pluck('slug')->sort()->values()->all()
        );

        foreach ($tintable as $product) {
            $this->assertSame([TintPalette::Global, TintPalette::Colorfull], $product->tintPalettes()->all());
        }
    }

    #[Test]
    public function seeded_paints_sort_above_the_shared_primers_in_the_exterior_section(): void
    {
        $this->seed(ProductSeeder::class);

        $content = (string) $this->get('/offers')->assertOk()->getContent();
        $exterior = substr($content, (int) strpos($content, 'id="exterior"'));

        $this->assertLessThan(strpos($exterior, 'Vitosin'), strpos($exterior, 'Acrylan'));
        $this->assertLessThan(strpos($exterior, 'Durovit'), strpos($exterior, 'Vito Acrylic'));
    }

    #[Test]
    public function reseeding_retires_the_old_placeholder_products_without_deleting_them(): void
    {
        $placeholder = $this->product('Латекс за вътрешно боядисване', ['starting_price' => 18.90]);

        $this->seed(ProductSeeder::class);

        $this->assertFalse($placeholder->fresh()->is_active);
        $this->get('/offers')->assertOk()->assertDontSee('Латекс за вътрешно боядисване');
    }

    #[Test]
    public function reseeding_is_idempotent(): void
    {
        $this->seed(ProductSeeder::class);
        $this->seed(ProductSeeder::class);

        $this->assertSame(11, Product::query()->count());
    }

    // ---------------------------------------------------------------- llms.txt

    #[Test]
    public function llms_txt_lists_the_range_and_says_what_can_be_tinted(): void
    {
        $this->seed(ProductSeeder::class);

        $this->get('/llms.txt')
            ->assertOk()
            ->assertSee('## Продукти', escape: false)
            ->assertSee('### За интериор', escape: false)
            ->assertSee('### За екстериор', escape: false)
            ->assertSee('[Vitex Classic](', escape: false)
            ->assertSee('Тонира се в: Vitex Global Collection, Vitex Colorfull Collection.', escape: false)
            ->assertSee('[Durovit](', escape: false)
            ->assertSee('Не се тонира.', escape: false);
    }

    // ------------------------------------------------------------------ admin

    #[Test]
    public function an_admin_can_file_a_product_under_both_categories_with_palettes(): void
    {
        $this->actingAs(User::create([
            'name' => 'РАТО администратор',
            'email' => 'admin@pato.bg',
            'password' => Hash::make('password'),
            'is_admin' => true,
        ]));

        Livewire::test(CreateProduct::class)
            ->fillForm([
                'name' => 'Vitosin',
                'slug' => 'vitosin',
                'is_interior' => true,
                'is_exterior' => true,
                'tint_palettes' => [TintPalette::Global->value],
                'sort_order' => 10,
                'is_active' => true,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $product = Product::query()->where('slug', 'vitosin')->firstOrFail();

        $this->assertTrue($product->is_interior);
        $this->assertTrue($product->is_exterior);
        $this->assertSame([TintPalette::Global], $product->tintPalettes()->all());

        // The list renders the palette badges and the category icons.
        $this->get('/admin/products')->assertOk()->assertSee('Global Collection');
        $this->get("/admin/products/{$product->id}/edit")->assertOk();
    }
}
