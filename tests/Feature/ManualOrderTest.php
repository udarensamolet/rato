<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\SourcePlatform;
use App\Models\Order;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ManualOrderTest extends TestCase
{
    use RefreshDatabase;

    private function makeOrder(array $overrides = []): Order
    {
        return Order::create(array_merge([
            'customer_name' => 'Мария Иванова',
            'customer_contact' => '+359 88 123 4567',
            'source_platform' => SourcePlatform::Viber,
        ], $overrides));
    }

    #[Test]
    public function it_generates_an_order_number_on_create(): void
    {
        $order = $this->makeOrder();

        $this->assertMatchesRegularExpression(
            '/^PATO-\d{4}-\d{6}$/',
            $order->order_number
        );
        $this->assertStringStartsWith('PATO-'.now()->format('Y').'-', $order->order_number);
    }

    #[Test]
    public function order_numbers_increment_within_the_year(): void
    {
        $year = now()->format('Y');

        $first = $this->makeOrder();
        $second = $this->makeOrder(['customer_name' => 'Георги Петров']);
        $third = $this->makeOrder(['customer_name' => 'Иван Колев']);

        $this->assertSame("PATO-{$year}-000001", $first->order_number);
        $this->assertSame("PATO-{$year}-000002", $second->order_number);
        $this->assertSame("PATO-{$year}-000003", $third->order_number);
    }

    #[Test]
    public function the_year_segment_is_dynamic(): void
    {
        $this->travelTo(now()->setDate(2031, 3, 4), function () {
            $order = $this->makeOrder();

            $this->assertSame('PATO-2031-000001', $order->order_number);
        });
    }

    #[Test]
    public function an_explicit_order_number_is_respected(): void
    {
        $order = $this->makeOrder(['order_number' => 'PATO-2026-000999']);

        $this->assertSame('PATO-2026-000999', $order->order_number);
    }

    #[Test]
    public function new_orders_default_to_the_new_status(): void
    {
        $this->assertSame(OrderStatus::New, $this->makeOrder()->status);
    }

    #[Test]
    public function order_number_is_unique(): void
    {
        $this->makeOrder(['order_number' => 'PATO-2026-000001']);

        $this->expectException(QueryException::class);

        $this->makeOrder(['order_number' => 'PATO-2026-000001']);
    }
}
