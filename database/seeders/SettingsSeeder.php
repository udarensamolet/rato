<?php

namespace Database\Seeders;

use App\Models\Setting;
use App\Support\BusinessProfile;
use Illuminate\Database\Seeder;

/**
 * Public site data, editable afterwards from the admin panel ("Настройки").
 *
 * The phone, address, opening hours and delivery threshold are RATO's real
 * details, confirmed 2026-08-31, and are safe to publish.
 *
 * The email and the social profile URLs are seeded EMPTY. They used to hold
 * placeholders such as instagram.com/pato — somebody else's account — which
 * the schema then published as RATO's own `sameAs` identity and the footer
 * linked to. A wrong identity link misleads Google and answer engines more
 * than a missing one. The Maps link is only a search for the address, which
 * is harmless: BusinessProfile keeps search URLs out of `sameAs`.
 *
 * Postal code and coordinates are seeded EMPTY on purpose — they were never
 * supplied, and structured data is gated field by field, so a missing one is
 * omitted rather than guessed. Handing Google a made-up point is worse than
 * handing it nothing.
 */
class SettingsSeeder extends Seeder
{
    /**
     * Order value above which delivery is free, in euro.
     *
     * Shared between the setting and the FAQ answer so the seeded copy cannot
     * contradict the seeded figure. Changing it later in Настройки does NOT
     * rewrite the FAQ entry — that answer has to be edited by hand.
     */
    private const FREE_DELIVERY_THRESHOLD = '50';

    /** The shop's street and city, reused by the address, the map link and the FAQ. */
    private const STREET = 'ул. Константин Стоилов 55';

    private const CITY = 'София';

    public function run(): void
    {
        $settings = [
            'site_name' => 'РАТО',
            'tagline' => 'Строителни материали и тониране на бои на място',
            'phone' => '0894 717 313',
            // Empty until the real address is known — see the class docblock.
            'email' => '',
            'address' => self::STREET.', '.self::CITY,

            'street_address' => self::STREET,
            'address_locality' => self::CITY,
            'address_region' => 'София-град',
            'address_country' => 'BG',

            // Left blank deliberately — see the class docblock.
            'postal_code' => '',
            'latitude' => '',
            'longitude' => '',
            // Blank falls back to the city, which is the honest answer here.
            'area_served' => '',
            'price_range' => '',
            'google_place_id' => '',

            'hours_note' => 'Празнични дни по договаряне.',
            'free_delivery_threshold' => self::FREE_DELIVERY_THRESHOLD,
            // Placeholder: a Maps search for the address, so the link at least
            // lands somewhere real. Replace with the Google Business Profile
            // URL once the listing is claimed.
            'maps_url' => 'https://www.google.com/maps/search/?api=1&query='
                .rawurlencode(self::STREET.', '.self::CITY),
            'maps_embed_url' => '',
            // Empty until RATO's real accounts are entered — see the class docblock.
            'instagram_url' => '',
            'facebook_url' => '',
            'tiktok_url' => '',
            'whatsapp_url' => '',
            'viber_url' => '',
            'telegram_url' => '',
            'default_order_message' => implode("\n", [
                'Здравейте РАТО, искам да направя поръчка.',
                'Цвят:',
                'Количество:',
                'Град за доставка:',
                'Бележки:',
            ]),
            // The city is the strongest local signal a title can carry.
            'seo_title' => 'Тониране на бои и строителни материали в '.self::CITY.' — РАТО',
            // "Над 2000": 1320 Global Collection plus 696 Colorfull Collection shades.
            'seo_description' => 'РАТО тонира бои Vitex на място в '.self::CITY.' — над 2000 нюанса от две палитри. '
                .'Интериорни и фасадни бои, грундове и строителни материали.',
            // The Latin form matches rato.bg; "ЕТ РАТО" is how Google Maps lists the shop.
            'alternate_names' => 'RATO, ЕТ РАТО',
            'index_color_pages' => '0',

            BusinessProfile::HOURS_KEY => json_encode(self::openingHours(), JSON_UNESCAPED_UNICODE),
            BusinessProfile::FAQ_KEY => json_encode(self::faq(), JSON_UNESCAPED_UNICODE),
        ];

        foreach ($settings as $key => $value) {
            Setting::updateOrCreate(['key' => $key], ['value' => $value]);
        }

        // Superseded by the structured opening hours; kept out of the way.
        Setting::query()->where('key', 'working_hours')->delete();

        Setting::flushCache();
    }

    /**
     * @return array<string, array{open: ?string, close: ?string, closed: bool}>
     */
    private static function openingHours(): array
    {
        $weekday = ['open' => '08:30', 'close' => '19:00', 'closed' => false];

        return [
            'monday' => $weekday,
            'tuesday' => $weekday,
            'wednesday' => $weekday,
            'thursday' => $weekday,
            'friday' => $weekday,
            'saturday' => ['open' => '08:30', 'close' => '15:00', 'closed' => false],
            'sunday' => ['open' => null, 'close' => null, 'closed' => true],
        ];
    }

    /**
     * Questions a customer actually asks at the counter.
     *
     * Each answer is written to stand alone: an answer engine quotes one of
     * these without the surrounding page, so it must make sense in isolation
     * and name the business rather than saying "we".
     *
     * @return array<int, array{question: string, answer: string}>
     */
    private static function faq(): array
    {
        return [
            [
                'question' => 'Тонирате ли бои на място?',
                'answer' => 'Да. РАТО тонира интериорни и фасадни бои Vitex в магазина по палитрите Vitex '
                    .'Global Collection (над 1300 нюанса) и Vitex Colorfull Collection. Обикновено отнема до '
                    .'15 минути и се прави, докато изчакате.',
            ],
            [
                'question' => 'Трябва ли да поръчам предварително?',
                'answer' => 'Не е задължително. Можете да дойдете директно в магазина. Ако количеството е '
                    .'голямо или нюансът е специален, е добре да пишете предварително, за да го подготвим.',
            ],
            [
                'question' => 'Как да поръчам от РАТО?',
                'answer' => 'Изберете цвят или продукт от сайта и ни пишете във Viber, WhatsApp, Messenger, '
                    .'Instagram или Telegram, или се обадете по телефона. РАТО не приема поръчки и плащания през сайта.',
            ],
            [
                'question' => 'Как да разбера точния код на цвят?',
                'answer' => 'Всеки нюанс в каталога на сайта има код, например „Vitex 0741“. Копирайте кода и '
                    .'ни го изпратете. Ако имате мостра или парче от боядисана стена, донесете го в магазина и ще подберем нюанса.',
            ],
            [
                'question' => 'Какво количество боя ми трябва?',
                'answer' => 'Зависи от повърхността и броя пластове. Кажете ни колко квадратни метра ще '
                    .'боядисвате и каква е основата, и РАТО ще изчисли количеството вместо вас.',
            ],
            [
                'question' => 'Коя боя е подходяща за баня или кухня?',
                'answer' => 'За помещения с висока влажност РАТО предлага Vitex Kitchen & Bath — боя, чийто '
                    .'състав предотвратява развитието на мухъл и гъбички върху филма на боята по стандарт '
                    .'EN 15457. Тонира се на място в нюанс по ваш избор.',
            ],
            [
                'question' => 'Каква боя да използвам за фасада?',
                'answer' => 'За външни стени РАТО предлага Acrylan (100% акрилна) и Vito Acrylic. И двете са '
                    .'сертифицирани от Атинския университет като светлоотразяващи бои (cool paint) и се '
                    .'тонират на място по палитрите на Vitex.',
            ],
            [
                'question' => 'Какъв грунд е нужен за гипсокартон?',
                'answer' => 'За гипсокартон РАТО предлага Gypsum Board Primer на Vitex — бял грунд, който '
                    .'изравнява попиваемостта между плоскостите и съседните повърхности, за да легне боята '
                    .'равномерно. Предлага се само в бяло и не се тонира.',
            ],
            [
                'question' => 'С какво да покрия петна от влага, дим или никотин?',
                'answer' => 'Такива петна се запечатват с Vitosin — бял изолиращ грунд на Vitex, който не '
                    .'позволява на сажди, дим, никотин и мухъл да избият през новата боя. Използва се и за '
                    .'вътрешни, и за външни повърхности.',
            ],
            [
                'question' => 'Как се плаща?',
                'answer' => 'Плащането е в магазина или при получаване. Сайтът не приема онлайн плащания и не '
                    .'изисква регистрация.',
            ],
            [
                'question' => 'Правите ли доставка?',
                'answer' => 'Да. РАТО доставя до адрес в '.self::CITY.', а при поръчка над '
                    .self::FREE_DELIVERY_THRESHOLD.' € доставката е безплатна. При по-малка поръчка '
                    .'доставката се заплаща — пишете ни адреса и ще ви кажем цената, преди да потвърдите. '
                    .'Може и да вземете поръчката от магазина на '.self::STREET.'.',
            ],
            [
                'question' => 'Може ли тонираната боя да се върне?',
                'answer' => 'Тонираната боя се смесва специално за вашата поръчка и не подлежи на връщане. '
                    .'Затова РАТО препоръчва да сверите нюанса с ветрилото в магазина, преди да потвърдите.',
            ],
        ];
    }
}
