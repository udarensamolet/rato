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
        Setting::put('default_order_message', "Здравейте PATO, искам да направя поръчка.\nЦвят:");

        $link = SocialLink::create([
            'platform' => SourcePlatform::WhatsApp,
            'label' => 'WhatsApp',
            'url' => 'https://wa.me/359880000000',
            'is_active' => true,
        ]);

        $this->assertStringContainsString('?text=', $link->order_url);
        $this->assertStringContainsString(rawurlencode('Здравейте PATO'), $link->order_url);
        $this->assertFalse($link->needs_manual_message);
    }

    #[Test]
    public function platforms_without_reliable_prefill_keep_a_clean_url(): void
    {
        Setting::put('default_order_message', 'Здравейте PATO');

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
    public function it_shows_the_copyable_message_template(): void
    {
        Setting::put('default_order_message', "Здравейте PATO, искам да направя поръчка.\nЦвят:\nКоличество:");

        $this->get('/order')
            ->assertOk()
            ->assertSee('Копирай текста')
            ->assertSee('Здравейте PATO, искам да направя поръчка.');
    }
}
