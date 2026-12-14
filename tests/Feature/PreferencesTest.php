<?php

namespace Tests\Feature;

use App\Models\Language;
use App\Models\Product;
use Database\Seeders\LocalizationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PreferencesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(LocalizationSeeder::class);
        $this->withoutVite();
        Product::factory()->create(['price' => 19.99]);
    }

    public function test_visitor_can_switch_country_and_see_its_currency(): void
    {
        $this->from('/')->post('/preferencias', ['country' => 'CR'])->assertRedirect('/');

        // CRC no usa decimales: 19.99 × 500 = 9,995
        $this->get('/')->assertSee('₡ 9,995 · US$ 19.99');
    }

    public function test_visitor_can_switch_language(): void
    {
        $this->post('/preferencias', ['locale' => 'en']);

        $this->get('/')
            ->assertSee('Featured')
            ->assertSee('<html lang="en">', false);
    }

    public function test_unknown_country_is_rejected(): void
    {
        $this->from('/')->post('/preferencias', ['country' => 'PH'])
            ->assertRedirect('/')
            ->assertSessionHasErrors('country');

        $this->get('/')->assertSee('C$');
    }

    public function test_inactive_language_cannot_be_selected(): void
    {
        Language::query()->where('code', 'en')->update(['active' => false]);

        $this->post('/preferencias', ['locale' => 'en'])->assertSessionHasErrors('locale');
    }
}
