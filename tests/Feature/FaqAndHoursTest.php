<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Support\BusinessProfile;
use Database\Seeders\SettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * The FAQ is the main Generative Engine Optimization surface, and opening
 * hours are the field most likely to drift between what the page says and what
 * Google is told. Both are covered here.
 */
class FaqAndHoursTest extends TestCase
{
    use RefreshDatabase;

    private function faq(array $entries): void
    {
        Setting::put(BusinessProfile::FAQ_KEY, json_encode($entries, JSON_UNESCAPED_UNICODE));
    }

    private function hours(array $week): void
    {
        Setting::put(BusinessProfile::HOURS_KEY, json_encode($week, JSON_UNESCAPED_UNICODE));
    }

    // ------------------------------------------------------------------ FAQ

    #[Test]
    public function every_rendered_question_also_appears_in_the_schema(): void
    {
        $this->faq([
            ['question' => 'Тонирате ли бои на място?', 'answer' => 'Да, до 15 минути в магазина.'],
            ['question' => 'Как се плаща?', 'answer' => 'В магазина или при получаване.'],
        ]);

        $content = (string) $this->get('/order')->assertOk()->getContent();

        preg_match('#<script type="application/ld\+json">(\{"@context[^<]*"FAQPage[^<]*)</script>#', $content, $m);
        $this->assertNotEmpty($m, 'No FAQPage schema found.');

        $schema = json_decode($m[1], true);
        $questions = array_column($schema['mainEntity'], 'name');

        foreach (['Тонирате ли бои на място?', 'Как се плаща?'] as $question) {
            $this->assertStringContainsString($question, $content, 'Question missing from the page.');
            $this->assertContains($question, $questions, 'Question missing from the schema.');
        }
    }

    #[Test]
    public function answers_are_rendered_in_the_html_not_hidden_behind_javascript(): void
    {
        // <details> keeps the answer in the markup whether open or not, which
        // is what lets crawlers and answer engines actually read it.
        $this->faq([['question' => 'Въпрос?', 'answer' => 'Пълен отговор в текста.']]);

        $this->get('/contact')
            ->assertOk()
            ->assertSee('Пълен отговор в текста.');
    }

    #[Test]
    public function no_faq_schema_is_emitted_when_there_are_no_entries(): void
    {
        $this->faq([]);

        $this->get('/order')
            ->assertOk()
            ->assertDontSee('FAQPage', escape: false);
    }

    #[Test]
    public function incomplete_faq_rows_are_discarded(): void
    {
        $this->faq([
            ['question' => 'Само въпрос', 'answer' => ''],
            ['question' => '', 'answer' => 'Само отговор'],
            ['question' => 'Пълен въпрос?', 'answer' => 'Пълен отговор.'],
        ]);

        $this->assertCount(1, business()->faq());

        $this->get('/order')
            ->assertOk()
            ->assertSee('Пълен въпрос?')
            ->assertDontSee('Само въпрос');
    }

    #[Test]
    public function the_seeded_faq_covers_the_questions_that_matter(): void
    {
        $this->seed(SettingsSeeder::class);

        $questions = business()->faq()->pluck('question')->implode(' ');

        $this->assertStringContainsString('Тонирате ли бои на място', $questions);
        $this->assertStringContainsString('Как да поръчам', $questions);

        // An answer must stand on its own when quoted out of context, so it
        // names the business rather than relying on "we".
        $this->assertStringContainsString(
            'РАТО',
            business()->faq()->pluck('answer')->implode(' ')
        );
    }

    // ---------------------------------------------------------------- hours

    #[Test]
    public function consecutive_days_with_the_same_hours_are_collapsed(): void
    {
        $weekday = ['open' => '08:30', 'close' => '18:00', 'closed' => false];

        $this->hours([
            'monday' => $weekday,
            'tuesday' => $weekday,
            'wednesday' => $weekday,
            'thursday' => $weekday,
            'friday' => $weekday,
            'saturday' => ['open' => '09:00', 'close' => '14:00', 'closed' => false],
            'sunday' => ['open' => null, 'close' => null, 'closed' => true],
        ]);

        $this->assertSame([
            'Понеделник – Петък: 08:30 – 18:00',
            'Събота: 09:00 – 14:00',
            'Неделя: почивен ден',
        ], business()->formattedHours());
    }

    #[Test]
    public function the_seeded_week_matches_the_hours_the_shop_actually_keeps(): void
    {
        $this->seed(SettingsSeeder::class);

        $this->assertSame([
            'Понеделник – Петък: 08:30 – 19:00',
            'Събота: 08:30 – 15:00',
            'Неделя: почивен ден',
        ], business()->formattedHours());
    }

    #[Test]
    public function the_seeded_contact_details_are_complete_enough_to_publish(): void
    {
        $this->seed(SettingsSeeder::class);

        $business = business();

        $this->assertSame('0894 717 313', $business->phone());
        $this->assertSame('ул. Константин Стоилов 55, София', $business->addressLine());
        $this->assertSame('София', $business->locality());

        // A real phone and a real address together lift the gate on structured
        // data: the shop now publishes a LocalBusiness entry rather than none.
        $this->assertTrue($business->isComplete());
    }

    #[Test]
    public function the_footer_and_contact_page_show_the_same_hours(): void
    {
        $this->hours(['monday' => ['open' => '09:00', 'close' => '17:00', 'closed' => false]]);

        foreach (['/', '/contact'] as $path) {
            $this->get($path)->assertOk()->assertSee('Понеделник: 09:00 – 17:00');
        }
    }

    #[Test]
    public function malformed_hours_degrade_to_closed_rather_than_breaking_the_page(): void
    {
        Setting::put(BusinessProfile::HOURS_KEY, 'not json at all');

        $this->assertSame([], business()->formattedHours());
        $this->get('/contact')->assertOk();

        Setting::put(BusinessProfile::HOURS_KEY, json_encode([
            'monday' => ['open' => '99:99', 'close' => 'nonsense', 'closed' => false],
        ]));

        $this->assertTrue(business()->openingHours()['monday']['closed']);
        $this->get('/contact')->assertOk();
    }

    #[Test]
    public function out_of_range_coordinates_are_treated_as_unset(): void
    {
        Setting::put('latitude', '999');
        Setting::put('longitude', 'not-a-number');

        $this->assertNull(business()->latitude());
        $this->assertNull(business()->longitude());
        $this->assertFalse(business()->hasGeo());
    }

    #[Test]
    public function the_hours_note_is_shown_alongside_the_hours(): void
    {
        $this->hours(['monday' => ['open' => '09:00', 'close' => '17:00', 'closed' => false]]);
        Setting::put('hours_note', 'Празнични дни по договаряне.');

        $this->get('/contact')
            ->assertOk()
            ->assertSee('Празнични дни по договаряне.');
    }
}
