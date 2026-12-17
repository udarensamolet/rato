<?php

namespace Tests\Feature;

use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class SettingsTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function it_returns_the_default_when_a_key_is_missing(): void
    {
        $this->assertSame('резервно', setting('nyama_takav_klyuch', 'резервно'));
        $this->assertNull(setting('nyama_takav_klyuch'));
    }

    #[Test]
    public function it_reads_a_stored_value(): void
    {
        Setting::put('phone', '+359 88 000 0000');

        $this->assertSame('+359 88 000 0000', setting('phone'));
    }

    #[Test]
    public function an_empty_value_falls_back_to_the_default(): void
    {
        Setting::put('address', '');

        $this->assertSame('няма адрес', setting('address', 'няма адрес'));
    }

    #[Test]
    public function updating_a_value_busts_the_cache(): void
    {
        Setting::put('site_name', 'Старо име');
        $this->assertSame('Старо име', setting('site_name'));

        Setting::put('site_name', 'РАТО');
        $this->assertSame('РАТО', setting('site_name'));
    }

    #[Test]
    public function contact_details_render_on_the_contact_page(): void
    {
        Setting::put('phone', '+359 88 111 2222');
        Setting::put('email', 'info@pato.bg');
        Setting::put('address', 'ул. Примерна 12, гр. София');

        $this->get('/contact')
            ->assertOk()
            ->assertSee('+359 88 111 2222')
            ->assertSee('info@pato.bg')
            ->assertSee('ул. Примерна 12, гр. София');
    }
}
