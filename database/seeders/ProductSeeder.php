<?php

namespace Database\Seeders;

use App\Models\Product;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Sample product lines. Prices are indicative "from" figures only — the site
 * never sells anything, it points customers to a messaging channel.
 */
class ProductSeeder extends Seeder
{
    public function run(): void
    {
        $products = [
            [
                'Латекс за вътрешно боядисване',
                'Миещ се интериорен латекс с матов завършек. Тонираме го в избрания от вас нюанс на място, докато изчакате.',
                18.90,
                'Тониране до 15 минути',
            ],
            [
                'Фасадна боя',
                'Устойчива на дъжд и слънце боя за външни стени. Подходяща за санирани и минерални основи.',
                34.50,
                'Тониране до 20 минути',
            ],
            [
                'Боя за дърво и метал',
                'Алкидна боя за дограма, парапети и метални елементи. Висока покривност и траен блясък.',
                26.00,
                'Тониране до 20 минути',
            ],
            [
                'Грунд за основа',
                'Дълбокопроникващ грунд, който изравнява попиваемостта преди боядисване.',
                12.40,
                'Налично на склад',
            ],
            [
                'Силиконова мазилка',
                'Структурна мазилка за фасади — драскана или влачена. Тонира се по каталог.',
                58.00,
                'Тониране до 24 часа',
            ],
            [
                'Лепило за плочки',
                'Циментово лепило за фаянс и гранитогрес, за вътрешна и външна употреба.',
                9.80,
                'Налично на склад',
            ],
        ];

        foreach ($products as $index => [$name, $description, $price, $time]) {
            Product::updateOrCreate(
                ['slug' => Str::slug($name)],
                [
                    'name' => $name,
                    'description' => $description,
                    'starting_price' => $price,
                    'estimated_time' => $time,
                    'sort_order' => ($index + 1) * 10,
                    'is_active' => true,
                ]
            );
        }

        // Kept inactive on purpose: proves the public pages filter correctly.
        Product::updateOrCreate(
            ['slug' => 'zimna-promotsiya-arhiv'],
            [
                'name' => 'Зимна промоция (архив)',
                'description' => 'Приключила кампания. Не се показва публично.',
                'starting_price' => 15.00,
                'estimated_time' => 'Не е активно',
                'sort_order' => 999,
                'is_active' => false,
            ]
        );
    }
}
