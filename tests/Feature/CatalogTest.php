<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Services\Catalog\VariantSynchronizer;
use Database\Seeders\LocalizationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CatalogTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(LocalizationSeeder::class);
        $this->withoutVite();
    }

    public function test_catalog_lists_only_visible_products(): void
    {
        Product::factory()->create(['name' => ['es' => 'Camisa visible']]);
        Product::factory()->create(['name' => ['es' => 'Camisa inactiva'], 'active' => false]);
        Product::factory()->create(['name' => ['es' => 'Camisa oculta'], 'category_id' => Category::factory()->inactive()]);
        Product::factory()->create(['name' => ['es' => 'Camisa borrada']])->delete();

        $this->get('/tienda')->assertOk()
            ->assertSee('Camisa visible')
            ->assertDontSee('Camisa inactiva')
            ->assertDontSee('Camisa oculta')
            ->assertDontSee('Camisa borrada');
    }

    public function test_category_page_includes_subcategories(): void
    {
        $parent = Category::factory()->create(['name' => ['es' => 'Calzado']]);
        $child = Category::factory()->create(['parent_id' => $parent->id]);
        $other = Category::factory()->create();
        Product::factory()->create(['name' => ['es' => 'Tenis rojos'], 'category_id' => $child->id]);
        Product::factory()->create(['name' => ['es' => 'Gorra azul'], 'category_id' => $other->id]);

        $this->get('/tienda/'.$parent->slug)->assertOk()
            ->assertSee('Tenis rojos')
            ->assertDontSee('Gorra azul');
    }

    public function test_inactive_category_page_is_not_found(): void
    {
        $category = Category::factory()->inactive()->create();

        $this->get('/tienda/'.$category->slug)->assertNotFound();
    }

    public function test_search_matches_accents_and_brand(): void
    {
        Product::factory()->create(['name' => ['es' => 'Pantalón chino']]);
        Product::factory()->create(['name' => ['es' => 'Gorra'], 'brand' => 'Costa']);
        Product::factory()->create(['name' => ['es' => 'Mochila']]);

        $this->get('/tienda?q=pantalón')->assertSee('Pantalón chino')->assertDontSee('Mochila');
        $this->get('/tienda?q=costa')->assertSee('Gorra')->assertDontSee('Mochila');
    }

    public function test_search_treats_wildcards_literally(): void
    {
        Product::factory()->create(['name' => ['es' => 'Mochila']]);

        $this->get('/tienda?q=%25')->assertOk()->assertDontSee('Mochila');
    }

    public function test_price_filter_uses_the_visitor_currency(): void
    {
        Product::factory()->create(['name' => ['es' => 'Barato'], 'price' => 10]);
        Product::factory()->create(['name' => ['es' => 'Caro'], 'price' => 100]);

        // El país por defecto es Nicaragua: 1 USD = 36.6243 C$. 1000 C$ ≈ 27.30 USD.
        $this->get('/tienda?max=1000')->assertSee('Barato')->assertDontSee('Caro');
        $this->get('/tienda?min=1000')->assertSee('Caro')->assertDontSee('Barato');
    }

    public function test_invalid_sort_is_rejected(): void
    {
        $this->get('/tienda?orden=drop')->assertSessionHasErrors('orden');
    }

    public function test_product_page_shows_options_and_variant_data(): void
    {
        $product = Product::factory()->create(['name' => ['es' => 'Tenis urbanos', 'en' => 'Urban sneakers']]);
        app(VariantSynchronizer::class)->sync($product, [
            ['name' => ['es' => 'Talla', 'en' => 'Size'], 'values' => [['es' => '40'], ['es' => '41']]],
        ]);

        $this->get('/producto/'.$product->slug)->assertOk()
            ->assertSee('Tenis urbanos')
            ->assertSee('Talla')
            ->assertSee('variant-data', false)
            ->assertSee('C$ 732.12');

        $this->post('/preferencias', ['locale' => 'en']);
        $this->get('/producto/'.$product->slug)->assertSee('Urban sneakers')->assertSee('Size');
    }

    public function test_inactive_product_page_is_not_found(): void
    {
        $product = Product::factory()->create(['active' => false]);

        $this->get('/producto/'.$product->slug)->assertNotFound();
    }

    public function test_sold_out_products_are_marked(): void
    {
        Product::factory()->withStock(0)->create(['name' => ['es' => 'Sin stock']]);

        $this->get('/tienda')->assertSee('Agotado');
    }
}
