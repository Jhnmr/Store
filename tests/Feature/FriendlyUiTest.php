<?php

namespace Tests\Feature;

use App\Models\Cart;
use App\Models\Product;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Exceptions\PostTooLargeException;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/** Etapa 1: ver la contraseña, avisos claros, carrito y stock para clientes con sesión. */
class FriendlyUiTest extends TestCase
{
    use RefreshDatabase;

    private Product $shirt;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->withoutVite();

        $this->shirt = Product::factory()->withStock(5)->create(['name' => ['es' => 'Camisa'], 'price' => 20]);
    }

    public function test_password_fields_have_a_show_button(): void
    {
        $this->get('/login')->assertOk()
            ->assertSee('data-password-toggle="f-password"', false)
            ->assertSee('Mostrar contraseña');

        $this->get('/register')->assertOk()->assertSee('data-password-toggle="f-password_confirmation"', false);
    }

    public function test_changing_cart_quantity_always_gives_feedback(): void
    {
        $variant = $this->shirt->variants()->first();
        $this->post('/carrito', ['variant_id' => $variant->id, 'quantity' => 1]);
        $item = Cart::query()->sole()->items()->sole();

        $this->patch('/carrito/'.$item->id, ['quantity' => 3])
            ->assertRedirect('/carrito')->assertSessionHas('status', 'Cantidad actualizada.');
        $this->assertSame(3, $item->fresh()->quantity);

        // Pide más de lo que hay: se ajusta al stock y se avisa.
        $this->patch('/carrito/'.$item->id, ['quantity' => 9])
            ->assertSessionHas('status', 'Solo hay 5 unidades disponibles; ajustamos tu carrito.');
        $this->assertSame(5, $item->fresh()->quantity);

        $this->get('/carrito')->assertOk()->assertSee('data-qty-step="1"', false)->assertSee('Solo hay 5 unidades');

        $this->patch('/carrito/'.$item->id, ['quantity' => 0])->assertSessionHas('status', 'Producto quitado del carrito.');
        $this->assertNull($item->fresh());
    }

    public function test_only_signed_in_customers_see_exact_stock(): void
    {
        $url = '/producto/'.$this->shirt->slug;

        $this->get($url)->assertOk()->assertDontSee('data-stock-url', false)->assertSee('"stock":null', false);
        $this->get($url.'/stock')->assertRedirect('/login');

        $customer = User::factory()->create();
        $this->actingAs($customer)->get($url)->assertOk()
            ->assertSee('data-stock-url', false)->assertSee('"stock":5', false);

        $variant = $this->shirt->variants()->first();
        $this->actingAs($customer)->getJson($url.'/stock')->assertOk()
            ->assertExactJson(['stock' => [(string) $variant->id => 5]]);
    }

    public function test_signed_in_customers_see_stock_in_the_cart(): void
    {
        $customer = User::factory()->create();
        $this->actingAs($customer)->post('/carrito', ['variant_id' => $this->shirt->variants()->first()->id, 'quantity' => 2]);

        $this->actingAs($customer)->get('/carrito')->assertOk()->assertSee('Quedan 5 disponibles');
    }

    public function test_error_pages_explain_what_happened(): void
    {
        $this->get('/no-existe-esta-pagina')->assertNotFound()->assertSee('No encontramos esta página');

        Route::post('/prueba-archivo-grande', fn () => throw new PostTooLargeException);
        $this->post('/prueba-archivo-grande')->assertStatus(413)->assertSee('El archivo es demasiado grande');
    }
}
