<?php

namespace Tests\Feature;

use App\Enums\AvailabilityStatus;
use App\Enums\ColorBrightness;
use App\Enums\ColorCollection;
use App\Enums\ColorFamily;
use App\Enums\ColorWarmth;
use App\Enums\SourcePlatform;
use App\Filament\Pages\ManageSettings;
use App\Filament\Resources\Colors\Pages\CreateColor;
use App\Filament\Resources\Colors\Pages\ListColors;
use App\Models\Color;
use App\Models\Order;
use App\Models\Product;
use App\Models\Setting;
use App\Models\SocialLink;
use App\Models\User;
use App\Support\BusinessProfile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Renders every admin screen with real records, so a broken column, filter or
 * form schema fails here rather than in front of the owner.
 */
class AdminPanelSmokeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $admin = User::create([
            'name' => 'РАТО администратор',
            'email' => 'admin@pato.bg',
            'password' => Hash::make('password'),
            'is_admin' => true,
        ]);

        $this->actingAs($admin);

        $color = Color::create([
            'name' => 'Охра',
            'slug' => 'ohra',
            'hex_code' => '#F1B24A',
            'is_active' => true,
        ]);

        $product = Product::create([
            'name' => 'Латекс за вътрешно боядисване',
            'slug' => 'lateks',
            'starting_price' => 18.90,
            'estimated_time' => 'Тониране до 15 минути',
            'is_active' => true,
        ]);

        SocialLink::create([
            'platform' => SourcePlatform::Viber,
            'label' => 'Viber',
            'url' => 'viber://chat?number=%2B359880000000',
            'icon' => 'viber',
            'is_active' => true,
        ]);

        Order::create([
            'customer_name' => 'Мария Иванова',
            'customer_contact' => '+359 88 123 4567',
            'source_platform' => SourcePlatform::Viber,
            'product_id' => $product->id,
            'color_id' => $color->id,
            'quantity' => 15,
            'price' => 283.50,
            'deadline' => now()->addDays(5)->toDateString(),
        ]);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function adminPages(): array
    {
        return [
            'dashboard' => ['/admin'],
            'orders index' => ['/admin/orders'],
            'order create' => ['/admin/orders/create'],
            'colors index' => ['/admin/colors'],
            'color create' => ['/admin/colors/create'],
            'products index' => ['/admin/products'],
            'product create' => ['/admin/products/create'],
            'social links index' => ['/admin/social-links'],
            'social link create' => ['/admin/social-links/create'],
            'settings' => ['/admin/manage-settings'],
        ];
    }

    #[Test]
    #[DataProvider('adminPages')]
    public function admin_pages_render(string $path): void
    {
        $this->get($path)->assertOk();
    }

    #[Test]
    public function order_edit_page_renders(): void
    {
        $order = Order::query()->firstOrFail();

        $this->get("/admin/orders/{$order->id}/edit")->assertOk();
    }

    #[Test]
    public function the_order_form_does_not_ship_every_colour_option(): void
    {
        // ->preload() on color_id would emit an <option> per colour AND
        // serialise them all into every Livewire snapshot. With a full fan deck
        // that is megabytes on each round trip.
        foreach (range(1, 40) as $i) {
            $code = str_pad((string) $i, 4, '0', STR_PAD_LEFT);
            Color::create([
                'name' => 'Imported Shade '.$code,
                'slug' => 'vitex-'.$code.'-imported-shade',
                'hex_code' => '#AABBCC',
                'collection' => ColorCollection::VitexGlobal,
                'code' => $code,
                'is_active' => true,
            ]);
        }

        $this->get('/admin/orders/create')
            ->assertOk()
            ->assertDontSee('Imported Shade 0001');
    }

    #[Test]
    public function the_colours_table_renders_for_the_imported_collection(): void
    {
        Color::create([
            'name' => 'Turning Leaf',
            'slug' => 'vitex-0741-turning-leaf',
            'hex_code' => '#4D774E',
            'collection' => ColorCollection::VitexGlobal,
            'code' => '0741',
            'family' => ColorFamily::Green,
            'warmth' => ColorWarmth::Normal,
            'brightness' => ColorBrightness::Medium,
            'is_active' => true,
        ]);

        Livewire::test(ListColors::class)
            ->assertOk()
            ->filterTable('collection', ColorCollection::VitexGlobal->value)
            ->assertCanSeeTableRecords(Color::query()->vitex()->get());
    }

    #[Test]
    public function an_imported_colour_edit_page_renders_with_its_source_data(): void
    {
        $color = Color::create([
            'name' => 'Turning Leaf',
            'slug' => 'vitex-0741-turning-leaf',
            'hex_code' => '#4D774E',
            'collection' => ColorCollection::VitexGlobal,
            'code' => '0741',
            'family' => ColorFamily::Green,
            'warmth' => ColorWarmth::Warm,
            'brightness' => ColorBrightness::Light,
            'rgb' => '77,119,78',
            'is_active' => true,
        ]);

        $this->get("/admin/colors/{$color->id}/edit")
            ->assertOk()
            ->assertSee('Данни от Vitex')
            ->assertSee('0741');
    }

    #[Test]
    public function a_colour_created_by_hand_is_always_a_pato_colour(): void
    {
        Livewire::test(CreateColor::class)
            ->fillForm([
                'name' => 'Нов нюанс',
                'slug' => 'nov-nyuans',
                'hex_code' => '#164A41',
                'availability_status' => AvailabilityStatus::InStock->value,
                'sort_order' => 15,
                'is_active' => true,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $created = Color::query()->where('slug', 'nov-nyuans')->firstOrFail();

        $this->assertSame(ColorCollection::Pato, $created->collection);
        $this->assertNull($created->code);
    }

    #[Test]
    public function the_settings_page_round_trips_opening_hours_and_the_faq(): void
    {
        // These two go through JSON encoding on the way in and out, so a
        // regression here silently empties the schema and the /llms.txt brief.
        Livewire::test(ManageSettings::class)
            ->fillForm([
                'site_name' => 'РАТО',
                'street_address' => 'ул. Иван Вазов 15',
                'address_locality' => 'Пловдив',
                BusinessProfile::HOURS_KEY => [
                    'monday' => ['open' => '08:30', 'close' => '18:00', 'closed' => false],
                    'sunday' => ['open' => null, 'close' => null, 'closed' => true],
                ],
                BusinessProfile::FAQ_KEY => [
                    ['question' => 'Тонирате ли на място?', 'answer' => 'Да, до 15 минути.'],
                ],
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $business = app(BusinessProfile::class);

        $this->assertSame('08:30', $business->openingHours()['monday']['open']);
        $this->assertTrue($business->openingHours()['sunday']['closed']);
        $this->assertSame(['Понеделник: 08:30 – 18:00'], array_slice($business->formattedHours(), 0, 1));

        $this->assertCount(1, $business->faq());
        $this->assertSame('Тонирате ли на място?', $business->faq()->first()['question']);

        // And it reaches the public page.
        $this->get('/contact')->assertOk()->assertSee('Тонирате ли на място?');
    }

    #[Test]
    public function the_colour_indexing_toggle_persists_as_a_string(): void
    {
        Livewire::test(ManageSettings::class)
            ->fillForm(['site_name' => 'РАТО', 'index_color_pages' => true])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('1', Setting::get('index_color_pages'));
        $this->assertTrue(app(BusinessProfile::class)->indexesColorPages());
    }

    #[Test]
    public function the_settings_page_saves_values(): void
    {
        Livewire::test(ManageSettings::class)
            ->fillForm([
                'site_name' => 'РАТО',
                'phone' => '+359 88 999 8877',
                'default_order_message' => "Здравейте РАТО, искам да направя поръчка.\nЦвят:",
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('+359 88 999 8877', Setting::get('phone'));
        $this->assertStringContainsString('Здравейте РАТО', (string) Setting::get('default_order_message'));
    }
}
