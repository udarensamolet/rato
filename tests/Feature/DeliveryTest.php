<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Support\BusinessProfile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * The free-delivery threshold is a promise to a customer, so it follows the
 * same rule as the address: one setting, rendered everywhere from one
 * accessor, and completely silent when the owner has not set it.
 */
class DeliveryTest extends TestCase
{
    use RefreshDatabase;

    private function threshold(?string $value): void
    {
        Setting::put(BusinessProfile::DELIVERY_KEY, $value);
    }

    #[Test]
    public function the_same_sentence_appears_on_every_public_page(): void
    {
        $this->threshold('50');

        // The footer rides on every page, so '/' and '/contact' would pass on
        // the footer alone; each of these also renders it in the body.
        foreach (['/', '/order', '/contact'] as $path) {
            $this->get($path)
                ->assertOk()
                ->assertSee('Безплатна доставка при поръчка над 50 €.');
        }
    }

    #[Test]
    public function llms_txt_states_the_threshold_for_answer_engines(): void
    {
        $this->threshold('50');

        $this->get('/llms.txt')
            ->assertOk()
            ->assertSee('## Доставка')
            ->assertSee('Безплатна доставка при поръчка над 50 €.');
    }

    #[Test]
    public function nothing_is_promised_when_no_threshold_is_set(): void
    {
        $this->threshold(null);

        $this->assertNull(business()->deliveryNote());
        $this->assertFalse(business()->deliversFree());

        foreach (['/', '/order', '/contact', '/llms.txt'] as $path) {
            $this->get($path)
                ->assertOk()
                ->assertDontSee('Безплатна доставка')
                ->assertDontSee('Доставка</h2>', escape: false);
        }
    }

    #[Test]
    public function zero_negative_and_junk_thresholds_are_treated_as_unset(): void
    {
        foreach (['0', '-5', 'петдесет', ''] as $value) {
            $this->threshold($value);

            $this->assertNull(
                business()->freeDeliveryThreshold(),
                "Threshold '{$value}' should not be published."
            );
        }
    }

    #[Test]
    public function whole_amounts_drop_the_decimals_and_fractions_keep_a_comma(): void
    {
        $this->threshold('50');
        $this->assertSame('50 €', business()->freeDeliveryAmount());

        $this->threshold('49.90');
        $this->assertSame('49,90 €', business()->freeDeliveryAmount());

        $this->threshold('1000');
        $this->assertSame('1 000 €', business()->freeDeliveryAmount());
    }

    #[Test]
    public function the_order_page_card_only_appears_alongside_a_threshold(): void
    {
        $this->threshold('50');
        $this->get('/order')->assertOk()->assertSee('При поръчка над 50 €.');

        $this->threshold(null);
        $this->get('/order')->assertOk()->assertDontSee('При поръчка над');
    }
}
