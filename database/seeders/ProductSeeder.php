<?php

namespace Database\Seeders;

use App\Enums\TintPalette;
use App\Models\Product;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * RATO's Vitex range, as the shop listed it on 2026-09-17.
 *
 * The categories are the shop's own call — what it recommends for interior and
 * exterior work. Descriptions and tinting follow Vitex's product pages
 * (vitex.gr/bg/product/…) instead, because they are claims made to a customer.
 * That is why only the six paints are tintable: Vitex sells the five primers
 * white, colourless or semi-transparent, and saying otherwise would promise
 * something the tinting machine cannot do.
 *
 * No prices: none were supplied, and the card hides the row when it is empty.
 */
class ProductSeeder extends Seeder
{
    /**
     * Names of the placeholder range this seeder used to create. Their rows
     * are switched off, never deleted — orders may reference them, and an
     * admin may want one back.
     */
    private const RETIRED_SAMPLE_NAMES = [
        'Латекс за вътрешно боядисване',
        'Фасадна боя',
        'Боя за дърво и метал',
        'Грунд за основа',
        'Силиконова мазилка',
        'Лепило за плочки',
    ];

    private const RETIRED_SAMPLE_SLUGS = ['zimna-promotsiya-arhiv'];

    public function run(): void
    {
        $bothPalettes = [TintPalette::Global->value, TintPalette::Colorfull->value];
        $untinted = [];

        // sort_order is global, not per section, so every paint is numbered
        // before every primer. That keeps paints on top in the exterior section
        // too, where the shared primers would otherwise sort first.
        $products = [
            // ------------------------------------------------------ paints
            [
                'slug' => 'vitex-classic',
                'name' => 'Vitex Classic',
                'interior' => true,
                'exterior' => false,
                'palettes' => $bothPalettes,
                'description' => 'Матова интериорна боя от най-високия клас на Vitex. Много висока устойчивост '
                    .'на често миене (клас 1 по EN 13300), висока покривност и почти никаква миризма. '
                    .'Сертифицирана с Indoor Air Comfort GOLD за качеството на въздуха в помещението.',
            ],
            [
                'slug' => 'aspire',
                'name' => 'Aspire',
                'interior' => true,
                'exterior' => false,
                'palettes' => $bothPalettes,
                'description' => 'Матова емулсионна боя за интериор с висока покривност и отлична белота. '
                    .'Издържа на често миене и е с ниска миризма, защото не съдържа амоняк.',
            ],
            [
                'slug' => 'vitex-eco',
                'name' => 'Vitex Eco',
                'interior' => true,
                'exterior' => false,
                'palettes' => $bothPalettes,
                'description' => 'Екологична матова интериорна боя с екомаркировката на ЕС и антимикробно '
                    .'действие на боята (ISO 22196). Почти нулеви емисии на летливи органични съединения и '
                    .'клас 1 устойчивост на миене — подходяща за детски стаи.',
            ],
            [
                'slug' => 'vitex-kitchen-bath',
                'name' => 'Vitex Kitchen & Bath',
                'interior' => true,
                'exterior' => false,
                'palettes' => $bothPalettes,
                'description' => 'Боя за помещения с висока влажност — кухни, бани, тавани и мазета. '
                    .'Специалният ѝ състав спира развитието на мухъл и гъбички върху боята (EN 15457).',
            ],
            [
                'slug' => 'acrylan',
                'name' => 'Acrylan',
                'interior' => false,
                'exterior' => true,
                'palettes' => $bothPalettes,
                'description' => 'Фасадна боя от 100% акрилни смоли с отлична устойчивост на атмосферни '
                    .'условия и дишаща матова повърхност. Сертифицирана от Атинския университет като '
                    .'светлоотразяваща боя (cool paint). Подсилените HD нюанси са за максимална трайност.',
            ],
            [
                'slug' => 'vito-acrylic',
                'name' => 'Vito Acrylic',
                'interior' => false,
                'exterior' => true,
                'palettes' => $bothPalettes,
                'description' => 'Акрилна фасадна боя с висока покривност и лесно нанасяне. Сертифицирана от '
                    .'Атинския университет като светлоотразяваща боя (cool paint) с висока отражателна '
                    .'способност на слънчевите лъчи.',
            ],

            // ----------------------------------------------------- primers
            [
                'slug' => 'primer-100-acrylic',
                'name' => 'Primer – 100% Acrylic',
                'interior' => true,
                'exterior' => false,
                'palettes' => $untinted,
                'description' => 'Дълбокопроникващ акрилен грунд-концентрат на водна основа. Укрепва '
                    .'попиващи и алкални основи и подобрява сцеплението и покривността на латексови, '
                    .'акрилни и релефни бои. Разрежда се с 3–4 части вода. Полупрозрачен.',
            ],
            [
                'slug' => 'blanco-eco',
                'name' => 'Blanco Eco',
                'interior' => true,
                'exterior' => false,
                'palettes' => $untinted,
                'description' => 'Бял екологичен акрилен грунд на водна основа с екомаркировката на ЕС. '
                    .'Покрива петна от никотин, дим и пожълтяване и улеснява преминаването от тъмен към '
                    .'по-светъл цвят с по-малко ръце боя.',
            ],
            [
                'slug' => 'gypsum-board-primer',
                'name' => 'Gypsum Board Primer',
                'interior' => true,
                'exterior' => false,
                'palettes' => $untinted,
                'description' => 'Бял грунд за гипсокартон и други вътрешни повърхности. Изравнява '
                    .'попиваемостта между гипсокартона и съседните повърхности и скрива неравностите на '
                    .'хартията, така че боята да легне равномерно.',
            ],
            [
                'slug' => 'vitosin',
                'name' => 'Vitosin',
                'interior' => true,
                'exterior' => true,
                'palettes' => $untinted,
                'description' => 'Бял матов изолиращ грунд на разтворителна основа. Запечатва петна от '
                    .'сажди, дим, никотин и мухъл, така че да не избиват през новата боя. Подходящ и като '
                    .'финишна боя за тавани.',
            ],
            [
                'slug' => 'durovit',
                'name' => 'Durovit',
                'interior' => true,
                'exterior' => true,
                'palettes' => $untinted,
                'description' => 'Безцветен акрилен грунд на разтворителна основа. Прониква дълбоко в '
                    .'мазилка, бетон, тухла и гипсокартон, прави основата водоустойчива и я оставя да диша.',
            ],
        ];

        foreach ($products as $index => $product) {
            Product::updateOrCreate(
                ['slug' => $product['slug']],
                [
                    'name' => $product['name'],
                    'description' => $product['description'],
                    'is_interior' => $product['interior'],
                    'is_exterior' => $product['exterior'],
                    'tint_palettes' => $product['palettes'],
                    'sort_order' => ($index + 1) * 10,
                    'is_active' => true,
                ]
            );
        }

        // Slugged with the same function the old seeder used, so the match
        // is exact on databases seeded before this range existed.
        Product::query()
            ->whereIn('slug', collect(self::RETIRED_SAMPLE_NAMES)
                ->map(fn (string $name) => Str::slug($name))
                ->merge(self::RETIRED_SAMPLE_SLUGS)
                ->all())
            ->update(['is_active' => false]);
    }
}
