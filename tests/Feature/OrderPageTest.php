<?php

namespace Tests\Feature;

use App\Enums\SourcePlatform;
use App\Models\Setting;
use App\Models\SocialLink;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * The order page is a social-ordering gateway, not a shop checkout.
 * These tests lock in that it stays that way.
 */
class OrderPageTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function it_lists_active_social_links_and_hides_inactive_ones(): void
    {
        SocialLink::create([
            'platform' => SourcePlatform::Viber,
            'label' => 'Активен канал',
            'url' => 'viber://chat?number=%2B359880000000',
            'icon' => 'viber',
            'is_active' => true,
        ]);

        SocialLink::create([
            'platform' => SourcePlatform::Telegram,
            'label' => 'Изключен канал',
            'url' => 'https://t.me/disabled',
            'icon' => 'telegram',
            'is_active' => false,
        ]);

        $this->get('/order')
            ->assertOk()
            ->assertSee('Активен канал')
            ->assertDontSee('Изключен канал');
    }

    #[Test]
    public function it_contains_no_form_and_no_write_target(): void
    {
        SocialLink::create([
            'platform' => SourcePlatform::WhatsApp,
            'label' => 'WhatsApp',
            'url' => 'https://wa.me/359880000000',
            'is_active' => true,
        ]);

        $content = $this->get('/order')->assertOk()->getContent();

        $this->assertStringNotContainsString('<form', $content, 'The order page must never contain a form.');
        $this->assertDoesNotMatchRegularExpression('/method=["\']?post/i', $content);
        $this->assertStringNotContainsString('csrf-token', $content);
    }

    #[Test]
    public function whatsapp_links_carry_the_prefilled_message(): void
    {
        Setting::put('default_order_message', "Здравейте РАТО, искам да направя поръчка.\nЦвят:");

        $link = SocialLink::create([
            'platform' => SourcePlatform::WhatsApp,
            'label' => 'WhatsApp',
            'url' => 'https://wa.me/359880000000',
            'is_active' => true,
        ]);

        $this->assertStringContainsString('?text=', $link->order_url);
        $this->assertStringContainsString(rawurlencode('Здравейте РАТО'), $link->order_url);
        $this->assertFalse($link->needs_manual_message);
    }

    #[Test]
    public function platforms_without_reliable_prefill_keep_a_clean_url(): void
    {
        Setting::put('default_order_message', 'Здравейте РАТО');

        $link = SocialLink::create([
            'platform' => SourcePlatform::Instagram,
            'label' => 'Instagram',
            'url' => 'https://instagram.com/pato',
            'is_active' => true,
        ]);

        $this->assertSame('https://instagram.com/pato', $link->order_url);
        $this->assertTrue(
            $link->needs_manual_message,
            'Instagram cannot prefill, so the page must fall back to the copyable template.'
        );
    }

    #[Test]
    public function a_link_specific_message_overrides_the_global_default(): void
    {
        Setting::put('default_order_message', 'Общо съобщение');

        $link = SocialLink::create([
            'platform' => SourcePlatform::WhatsApp,
            'label' => 'WhatsApp',
            'url' => 'https://wa.me/359880000000',
            'prefilled_message' => 'Специално съобщение',
            'is_active' => true,
        ]);

        $this->assertSame('Специално съобщение', $link->message());
    }

    #[Test]
    public function the_message_template_is_not_printed_for_copying(): void
    {
        Setting::put('default_order_message', "Здравейте РАТО, искам да направя поръчка.\nЦвят:\nКоличество:");

        // The instructions replace the copy block, so they only render where
        // the buttons do — with no channel at all the page says so instead.
        SocialLink::create([
            'platform' => SourcePlatform::Viber,
            'label' => 'Viber',
            'url' => 'viber://chat?number=%2B359894717313',
            'icon' => 'viber',
            'is_active' => true,
        ]);

        // The copy block was removed on 2026-09-18 — customers did not use it.
        // The template still exists; it rides inside the WhatsApp and mailto
        // links, which OrderColorPrefillTest covers.
        $this->get('/order')
            ->assertOk()
            ->assertDontSee('Копирай текста')
            ->assertDontSee('Здравейте РАТО, искам да направя поръчка.')
            // What replaced it: plain instructions.
            ->assertSee('Напишете ни нюанса или продукта, количеството и града за доставка.');
    }
}
