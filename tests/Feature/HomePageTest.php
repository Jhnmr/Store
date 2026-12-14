<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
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
        Product::factory()->create(['price' => 19.99, 'featured' => true]);

        $this->get('/')
            ->assertOk()
            ->assertSee('Mi Tienda')
            ->assertSee('C$ 732.12 · US$ 19.99');
    }

    public function test_home_without_products_says_catalog_is_coming(): void
    {
        $this->get('/')->assertOk()->assertSee('Estamos preparando el catálogo');
    }

    public function test_home_hides_inactive_products(): void
    {
        Product::factory()->create(['name' => ['es' => 'Oculto'], 'active' => false]);
        Product::factory()->create(['name' => ['es' => 'En categoría oculta'], 'category_id' => Category::factory()->inactive()]);

        $this->get('/')->assertDontSee('Oculto')->assertDontSee('En categoría oculta');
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
