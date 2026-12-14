<?php

namespace Tests\Feature;

use App\Models\Page;
use App\Models\Product;
use App\Models\User;
use App\Support\Permissions;
use App\Support\Settings;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PagesAndSeoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->withoutVite();
    }

    public function test_legal_templates_are_seeded_with_store_data_and_linked_in_footer(): void
    {
        app(Settings::class)->setMany(['name' => 'Zapatería Rosa', 'contact.email' => 'hola@zapateria.test']);

        $this->assertSame(['devoluciones', 'privacidad', 'terminos'], Page::query()->orderBy('slug')->pluck('slug')->all());

        $this->get('/p/terminos')->assertOk()
            ->assertSee('Términos y condiciones')
            ->assertSee('Zapatería Rosa')->assertSee('hola@zapateria.test')
            ->assertDontSee('{tienda}');
        $this->get('/')->assertSee('/p/privacidad', false)->assertSee('Cambios y devoluciones');

        // Volver a sembrar no pisa lo que la tienda editó.
        Page::query()->where('slug', 'terminos')->update(['body' => json_encode(['es' => 'Texto propio'])]);
        $this->seed(DatabaseSeeder::class);
        $this->get('/p/terminos')->assertSee('Texto propio');
    }

    public function test_page_content_cannot_inject_html_and_drafts_are_hidden(): void
    {
        $page = Page::query()->create([
            'slug' => 'prueba', 'title' => ['es' => 'Prueba'], 'published' => true,
            'body' => ['es' => "Hola <script>alert(1)</script>\n\n[clic](javascript:alert(1)) **negrita**"],
        ]);

        $this->get('/p/prueba')->assertOk()
            ->assertSee('<strong>negrita</strong>', false)
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertDontSee('javascript:alert', false);

        $page->update(['published' => false]);
        $this->get('/p/prueba')->assertNotFound();
    }

    public function test_editor_manages_pages_and_employee_cannot(): void
    {
        $this->actingAs(User::factory()->withRole(Permissions::ROLE_EDITOR)->create());
        $this->get('/admin/paginas')->assertOk()->assertSee('Política de privacidad');

        $this->post('/admin/paginas', ['title' => ['es' => 'Quiénes somos'], 'body' => ['es' => 'Somos una tienda.'], 'published' => '1', 'in_footer' => '1'])
            ->assertSessionHasNoErrors();
        $this->assertTrue(Page::query()->where('slug', 'quienes-somos')->exists());
        $this->post('/admin/paginas', ['slug' => 'terminos', 'title' => ['es' => 'Otra'], 'body' => ['es' => 'x']])->assertSessionHasErrors('slug');

        $this->actingAs(User::factory()->withRole(Permissions::ROLE_EMPLOYEE)->create());
        $this->get('/admin/paginas')->assertForbidden();
    }

    public function test_checkout_links_terms(): void
    {
        $product = Product::factory()->withStock(3)->create(['price' => 10]);
        $this->post('/carrito', ['variant_id' => $product->variants()->first()->id]);
        $this->get('/checkout')->assertOk()->assertSee('Al confirmar aceptas los')->assertSee('/p/terminos', false);
    }

    public function test_product_page_has_meta_tags_and_structured_data(): void
    {
        $product = Product::factory()->withStock(3)->create([
            'name' => ['es' => 'Bota "Montaña"'], 'description' => ['es' => 'Bota de cuero </script> para caminar.'], 'price' => 45.5,
        ]);

        $response = $this->get('/producto/'.$product->slug)->assertOk();
        $response->assertSee('<meta name="description" content="Bota de cuero &lt;/script&gt; para caminar.">', false);
        $response->assertSee('<meta property="og:type" content="product">', false);
        $response->assertSee('<link rel="canonical" href="'.url('/producto/'.$product->slug).'">', false);

        preg_match('#<script type="application/ld\+json">(.*?)</script>#s', $response->getContent(), $match);
        $data = json_decode($match[1], true);
        $this->assertSame('Product', $data['@type']);
        $this->assertSame('Bota "Montaña"', $data['name']);
        $this->assertSame('45.50', $data['offers']['lowPrice']);
        $this->assertSame('USD', $data['offers']['priceCurrency']);
        $this->assertSame('https://schema.org/InStock', $data['offers']['availability']);
    }

    public function test_sitemap_lists_public_urls_only(): void
    {
        $visible = Product::factory()->withStock(1)->create();
        $hidden = Product::factory()->withStock(1)->create(['active' => false]);
        Page::query()->where('slug', 'devoluciones')->update(['published' => false]);

        $response = $this->get('/sitemap.xml')->assertOk()->assertHeader('Content-Type', 'application/xml; charset=UTF-8');
        $xml = $response->getContent();
        $this->assertStringContainsString(url('/producto/'.$visible->slug), $xml);
        $this->assertStringNotContainsString('/producto/'.$hidden->slug, $xml);
        $this->assertStringContainsString(url('/p/terminos'), $xml);
        $this->assertStringNotContainsString('/p/devoluciones', $xml);
        $this->assertNotFalse(simplexml_load_string($xml));
    }

    public function test_robots_blocks_everything_outside_production(): void
    {
        $this->get('/robots.txt')->assertOk()->assertSee('Disallow: /');

        $this->app->detectEnvironment(fn () => 'production');
        $this->get('/robots.txt')->assertOk()
            ->assertSee('Disallow: /admin')->assertSee('Disallow: /checkout')
            ->assertSee('Sitemap: '.url('/sitemap.xml'));
    }
}
