<?php

namespace Database\Seeders;

use App\Enums\OrderStatus;
use App\Enums\SourcePlatform;
use App\Models\Color;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Database\Seeder;

/**
 * Sample manual orders so the admin dashboard and widgets have something to
 * show locally. Not intended for production.
 */
class OrderSeeder extends Seeder
{
    public function run(): void
    {
        if (Order::query()->exists()) {
            return;
        }

        // Sample orders reference house shades, not imported ones.
        $colors = Color::query()->active()->pato()->ordered()->get();
        $products = Product::query()->active()->ordered()->get();

        if ($colors->isEmpty() || $products->isEmpty()) {
            return;
        }

        $rows = [
            ['Мария Иванова', '+359 88 123 4567', SourcePlatform::Viber, 0, 0, 15, 283.50, OrderStatus::New, 5, 'Доставка до адрес'],
            ['Георги Петров', '@georgi.petrov', SourcePlatform::Instagram, 1, 5, 40, 1380.00, OrderStatus::Contacted, 9, 'Взима от магазина'],
            ['Строй Инвест ЕООД', 'office@stroyinvest.example', SourcePlatform::Email, 4, 6, 120, 6960.00, OrderStatus::Confirmed, 14, 'Доставка до обект'],
            ['Николай Стоянов', '+359 89 555 1122', SourcePlatform::Phone, 2, 4, 8, 208.00, OrderStatus::InProduction, 3, 'Взима от магазина'],
            ['Елена Димитрова', '+359 87 777 3344', SourcePlatform::WhatsApp, 0, 1, 25, 472.50, OrderStatus::Ready, 2, 'Доставка до адрес'],
            ['Иван Колев', 'ivan.kolev@example.com', SourcePlatform::Facebook, 3, 3, 10, 124.00, OrderStatus::Completed, -4, 'Взима от магазина'],
            ['Ремонти Плюс', '+359 88 909 0909', SourcePlatform::Telegram, 1, 7, 60, 2070.00, OrderStatus::Completed, -10, 'Доставка до обект'],
            ['Петър Ангелов', '+359 88 444 5566', SourcePlatform::InStore, 5, 2, 6, 58.80, OrderStatus::Cancelled, -1, 'Отказана от клиента'],
        ];

        foreach ($rows as [$name, $contact, $platform, $productIndex, $colorIndex, $quantity, $price, $status, $deadlineOffset, $delivery]) {
            Order::create([
                'customer_name' => $name,
                'customer_contact' => $contact,
                'source_platform' => $platform,
                'product_id' => $products[$productIndex % $products->count()]->id,
                'color_id' => $colors[$colorIndex % $colors->count()]->id,
                'quantity' => $quantity,
                'price' => $price,
                'status' => $status,
                'deadline' => now()->addDays($deadlineOffset)->toDateString(),
                'delivery_method' => $delivery,
                'notes' => 'Примерна поръчка, създадена от seeder-а за локално тестване.',
            ]);
        }
    }
}
