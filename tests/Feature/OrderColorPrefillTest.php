<?php

namespace Tests\Feature;

use App\Enums\ColorCollection;
use App\Enums\SourcePlatform;
use App\Models\Color;
use App\Models\Setting;
use App\Models\SocialLink;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * A colour chosen on a detail page must reach the channels the customer
 * actually uses — not just the copy block.
 *
 * order_url is built from the model's own message(), so an implementation that
 * personalises only the view variable passes a naive "the page shows the code"
 * test while WhatsApp and mailto quietly send the generic template. These tests
 * assert against the hrefs.
 */
class OrderColorPrefillTest extends TestCase
{
    use RefreshDatabase;

    private function template(): void
    {
        Setting::put('default_order_message', implode("\n", [
            'Здравейте РАТО, искам да направя поръчка.',
            'Цвят:',
            'Количество:',
            'Град за доставка:',
            'Бележки:',
        ]));
    }

    private function color(): Color
    {
        return Color::create([
            'name' => 'Turning Leaf',
            'slug' => 'vitex-0741-turning-leaf',
            'hex_code' => '#4D774E',
            'collection' => ColorCollection::VitexGlobal,
            'code' => '0741',
            'is_active' => true,
        ]);
    }

    private function whatsapp(): SocialLink
    {
        return SocialLink::create([
            'platform' => SourcePlatform::WhatsApp,
            'label' => 'WhatsApp',
            'url' => 'https://wa.me/359880000000',
            'is_active' => true,
        ]);
    }

    private function email(): SocialLink
    {
        return SocialLink::create([
            'platform' => SourcePlatform::Email,
            'label' => 'Имейл',
            'url' => 'mailto:info@pato.bg',
            'is_active' => true,
        ]);
    }

    #[Test]
    public function the_whatsapp_link_carries_the_selected_colour(): void
    {
        $this->template();
        $this->color();
        $this->whatsapp();

        $this->get('/order?color=0741')
            ->assertOk()
            ->assertSee(rawurlencode('Vitex 0741 — Turning Leaf'), escape: false);
    }

    #[Test]
    public function the_mailto_link_carries_the_selected_colour(): void
    {
        $this->template();
        $this->color();
        $this->email();

        $content = $this->get('/order?color=0741')->assertOk()->getContent();

        $this->assertMatchesRegularExpression(
            '/href="mailto:[^"]*'.preg_quote(rawurlencode('Vitex 0741'), '/').'/',
            $content
        );
    }

    #[Test]
    public function the_selected_colour_fills_the_templates_empty_line(): void
    {
        $this->template();
        $this->color();

        // Checked on the composed message, not the markup: the copy block was
        // removed on 2026-09-18, so the text now only travels inside the
        // WhatsApp and mailto links.
        $message = (string) $this->get('/order?color=0741')->assertOk()->viewData('orderMessage');

        // Fills the template's empty line rather than appending a second one.
        $this->assertStringContainsString('Цвят: Vitex 0741 — Turning Leaf', $message);
        $this->assertStringNotContainsString("Цвят:\nКоличество:", $message);
    }

    #[Test]
    public function the_selected_colour_is_confirmed_on_the_page(): void
    {
        $this->template();
        $this->color();

        $this->get('/order?color=0741')
            ->assertOk()
            ->assertSee('Избран нюанс')
            ->assertSee('Vitex 0741 — Turning Leaf');
    }

    #[Test]
    public function an_unpadded_code_still_resolves(): void
    {
        $this->template();
        Color::create([
            'name' => 'Hint of Vanilla',
            'slug' => 'vitex-0001-hint-of-vanilla',
            'hex_code' => '#EEE8DC',
            'collection' => ColorCollection::VitexGlobal,
            'code' => '0001',
            'is_active' => true,
        ]);

        $this->get('/order?color=1')
            ->assertOk()
            ->assertSee('Vitex 0001 — Hint of Vanilla');
    }

    #[Test]
    public function an_unknown_code_degrades_to_the_plain_message(): void
    {
        $this->template();
        $this->color();
        $this->whatsapp();

        foreach (['9999', 'zzz', '', '<script>'] as $bad) {
            $response = $this->get('/order?color='.urlencode($bad))->assertOk();

            $response->assertDontSee('Избран нюанс');
            // The template still goes out, just without a colour line filled in.
            $this->assertStringContainsString(
                'Здравейте РАТО, искам да направя поръчка.',
                (string) $response->viewData('orderMessage')
            );
        }
    }

    #[Test]
    public function an_inactive_colour_is_not_prefilled(): void
    {
        $this->template();
        $this->color()->update(['is_active' => false]);

        $this->get('/order?color=0741')
            ->assertOk()
            ->assertDontSee('Избран нюанс');
    }

    #[Test]
    public function the_order_page_without_a_colour_is_unchanged(): void
    {
        $this->template();
        $this->whatsapp();

        $this->get('/order')
            ->assertOk()
            ->assertDontSee('Избран нюанс')
            ->assertSee(rawurlencode('Здравейте РАТО'), escape: false);
    }

    #[Test]
    public function platforms_without_reliable_prefill_still_get_a_clean_url(): void
    {
        $this->template();
        $this->color();

        SocialLink::create([
            'platform' => SourcePlatform::Instagram,
            'label' => 'Instagram',
            'url' => 'https://instagram.com/pato',
            'is_active' => true,
        ]);

        $this->get('/order?color=0741')
            ->assertOk()
            ->assertSee('href="https://instagram.com/pato"', escape: false);
    }

    #[Test]
    public function order_url_with_returns_a_clean_url_for_an_empty_message(): void
    {
        $link = $this->whatsapp();

        $this->assertSame('https://wa.me/359880000000', $link->orderUrlWith('   '));
    }

    #[Test]
    public function the_contact_page_is_unaffected_by_the_colour_param(): void
    {
        $this->template();
        $this->color();
        $this->whatsapp();

        $this->get('/contact?color=0741')
            ->assertOk()
            ->assertDontSee('Vitex 0741');
    }
}
