<?php

namespace Database\Seeders;

use App\Enums\AvailabilityStatus;
use App\Enums\ColorCollection;
use App\Models\Color;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Sample tinting shades. Swatches render straight from hex_code, so no
 * image files are needed for a realistic-looking catalogue.
 */
class ColorSeeder extends Seeder
{
    public function run(): void
    {
        $colors = [
            ['Чисто бяло', '#FFFFFF', 'Класическо матово бяло за тавани и стени. Най-често поръчваният нюанс.', AvailabilityStatus::InStock],
            ['Крем', '#F5E9D7', 'Топъл неутрален тон, подходящ за дневна и спалня.', AvailabilityStatus::InStock],
            ['Пясък', '#E4D3B2', 'Мек бежов нюанс, който не затъмнява помещението.', AvailabilityStatus::InStock],
            ['Светло сиво', '#D6D8D5', 'Съвременен тон за модерни интериори и коридори.', AvailabilityStatus::InStock],
            ['Антрацит', '#3A3F3E', 'Наситено тъмно сиво за акцентна стена или дограма.', AvailabilityStatus::InStock],
            ['Маслинено зелено', '#4D774E', 'Спокоен натурален зелен тон. Работи добре с дърво.', AvailabilityStatus::InStock],
            ['Горско зелено', '#164A41', 'Дълбоко зелено за акценти и външни елементи.', AvailabilityStatus::InStock],
            ['Фисташка', '#9DC88D', 'Свеж светлозелен нюанс за кухня и детска стая.', AvailabilityStatus::InStock],
            ['Охра', '#F1B24A', 'Топъл жълто-оранжев тон за акцентни повърхности.', AvailabilityStatus::InStock],
            ['Теракота', '#B5643C', 'Земен червено-оранжев нюанс, класика за фасади.', AvailabilityStatus::MadeToOrder],
            ['Небесно синьо', '#A9C7DE', 'Светъл студен тон за бани и северни стаи.', AvailabilityStatus::MadeToOrder],
            ['Графитено синьо', '#2E4457', 'Тъмно синьо с матов завършек за акцентни стени.', AvailabilityStatus::OutOfStock],
        ];

        foreach ($colors as $index => [$name, $hex, $description, $availability]) {
            Color::updateOrCreate(
                ['slug' => Str::slug($name)],
                [
                    'name' => $name,
                    'hex_code' => $hex,
                    'description' => $description,
                    'availability_status' => $availability,
                    'sort_order' => ($index + 1) * 10,
                    'is_active' => true,
                    // Explicit, so these never drift into the imported namespace.
                    'collection' => ColorCollection::Pato,
                ]
            );
        }

        // Kept inactive on purpose: proves the public pages filter correctly.
        Color::updateOrCreate(
            ['slug' => 'sezonen-nyuans-arhiv'],
            [
                'name' => 'Сезонен нюанс (архив)',
                'hex_code' => '#8A7B6B',
                'description' => 'Оттеглен от каталога нюанс. Не се показва публично.',
                'availability_status' => AvailabilityStatus::OutOfStock,
                'sort_order' => 999,
                'is_active' => false,
                'collection' => ColorCollection::Pato,
            ]
        );
    }
}
