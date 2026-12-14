<?php

namespace Tests\Feature;

use App\Support\Settings;
use Database\Seeders\LocalizationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HomePageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(LocalizationSeeder::class);
        $this->withoutVite();
    }

    public function test_home_shows_prices_in_default_country_currency_with_usd_equivalent(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Mi Tienda')
            ->assertSee('C$ 732.12 · US$ 19.99');
    }

    public function test_home_sends_security_headers(): void
    {
        $this->get('/')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN');
    }

    public function test_store_name_comes_from_settings(): void
    {
        app(Settings::class)->set('name', 'Zapatería Daniel');

        $this->get('/')->assertSee('Zapatería Daniel');
    }
}
