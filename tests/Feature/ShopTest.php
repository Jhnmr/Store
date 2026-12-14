<?php

namespace Tests\Feature;

use App\Models\Cart;
use App\Models\Country;
use App\Models\InventoryMovement;
use App\Models\Order;
use App\Models\Product;
use App\Models\Region;
use App\Models\ShippingZone;
use App\Models\User;
use App\Notifications\OrderPlaced;
use App\Notifications\OrderStatusChanged;
use App\Notifications\StaffAlert;
use App\Services\Catalog\InventoryService;
use App\Services\Shop\CartManager;
use App\Support\Permissions;
use App\Support\Settings;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class ShopTest extends TestCase
{
    use RefreshDatabase;

    private Product $shirt;

    private Region $managua;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->withoutVite();
        Notification::fake();
        app(Settings::class)->set('contact.email', 'tienda@example.com');

        $this->shirt = Product::factory()->withStock(5)->create(['name' => ['es' => 'Camisa'], 'price' => 20, 'weight_grams' => 400]);

        $nicaragua = Country::query()->where('code', 'NI')->firstOrFail();
        $zone = ShippingZone::query()->create(['country_id' => $nicaragua->id, 'name' => ['es' => 'Managua'], 'active' => true, 'free_over' => 100]);
        $zone->rates()->create(['max_weight_grams' => 1000, 'price' => 3, 'delivery_time' => '1 día']);
        $zone->rates()->create(['max_weight_grams' => null, 'price' => 6]);
        $this->managua = Region::query()->where('name', 'Managua')->firstOrFail();
        $this->managua->update(['shipping_zone_id' => $zone->id]);
    }

    private function variantId(?Product $product = null): int
    {
        return ($product ?? $this->shirt)->variants()->first()->id;
    }

    private function checkoutData(array $overrides = []): array
    {
        return array_replace([
            'name' => 'Ana Pérez', 'email' => 'ana@example.com', 'phone' => '8888 8888',
            'shipping' => 'zone:'.$this->managua->shipping_zone_id, 'region_id' => $this->managua->id,
            'city' => 'Managua', 'address' => 'Del parque 2 c. al sur', 'payment' => 'cash_on_delivery',
        ], $overrides);
    }

    public function test_regions_are_seeded_for_both_countries(): void
    {
        $this->assertSame(17, Region::query()->whereHas('country', fn ($q) => $q->where('code', 'NI'))->count());
        $this->assertSame(7, Region::query()->whereHas('country', fn ($q) => $q->where('code', 'CR'))->count());
    }

    public function test_guest_adds_to_cart_within_stock_and_limits(): void
    {
        $this->post('/carrito', ['variant_id' => $this->variantId(), 'quantity' => 3])->assertRedirect('/carrito');
        $this->post('/carrito', ['variant_id' => $this->variantId(), 'quantity' => 4]);

        // Solo hay 5 en stock.
        $this->assertSame(5, Cart::query()->sole()->items()->sole()->quantity);
        $this->get('/carrito')->assertOk()->assertSee('Camisa')->assertSee('C$ 3,662.43');
        $this->get('/')->assertSee('Carrito');
    }

    public function test_services_inactive_and_sold_out_items_cannot_be_added(): void
    {
        $service = Product::factory()->create(['type' => Product::TYPE_SERVICE, 'service_mode' => 'quote', 'track_inventory' => false]);
        $inactive = Product::factory()->withStock(5)->create(['active' => false]);
        $soldOut = Product::factory()->withStock(0)->create();

        foreach ([$service, $inactive] as $product) {
            $this->post('/carrito', ['variant_id' => $this->variantId($product)])->assertSessionHasErrors('variant_id');
        }
        $this->post('/carrito', ['variant_id' => $this->variantId($soldOut)])->assertSessionHasErrors('variant_id');
        $this->post('/carrito', ['variant_id' => 999999])->assertSessionHasErrors('variant_id');
    }

    public function test_cart_items_of_another_visitor_cannot_be_touched(): void
    {
        $this->post('/carrito', ['variant_id' => $this->variantId()]);
        $item = Cart::query()->sole()->items()->sole();

        // Otra sesión (otro visitante).
        $this->flushSession();
        $this->patch('/carrito/'.$item->id, ['quantity' => 2])->assertNotFound();
        $this->delete('/carrito/'.$item->id)->assertNotFound();
        $this->assertSame(1, $item->fresh()->quantity);
    }

    public function test_guest_cart_merges_into_account_cart_on_login(): void
    {
        $user = User::factory()->withRole(Permissions::ROLE_CUSTOMER)->create(['password' => bcrypt('ClaveSegura123')]);
        Cart::query()->create(['token' => 'user-cart', 'user_id' => $user->id])->items()->create(['product_variant_id' => $this->variantId(), 'quantity' => 2]);

        $this->post('/carrito', ['variant_id' => $this->variantId(), 'quantity' => 2]);
        $this->post('/login', ['email' => $user->email, 'password' => 'ClaveSegura123']);

        $this->assertSame(1, Cart::query()->count());
        $this->assertSame(4, Cart::query()->sole()->items()->sole()->quantity);
    }

    public function test_shipping_options_depend_on_region_weight_and_subtotal(): void
    {
        $this->post('/carrito', ['variant_id' => $this->variantId(), 'quantity' => 2]);

        // Sin región solo hay retiro en tienda.
        $this->getJson('/checkout/envio')->assertJsonCount(1, 'options')->assertJsonPath('options.0.key', 'pickup');

        // 800 g → tarifa de hasta 1 kg (3 USD).
        $this->getJson('/checkout/envio?region='.$this->managua->id)
            ->assertJsonPath('options.1.key', 'zone:'.$this->managua->shipping_zone_id)
            ->assertJsonPath('options.1.price', 'C$ 109.87 · US$ 3.00');

        // 1.6 kg → tarifa sin límite (6 USD).
        $this->post('/carrito', ['variant_id' => $this->variantId(), 'quantity' => 2]);
        $this->getJson('/checkout/envio?region='.$this->managua->id)->assertJsonPath('options.1.price', 'C$ 219.75 · US$ 6.00');

        // Región sin zona: no hay envío a domicilio.
        $leon = Region::query()->where('name', 'León')->firstOrFail();
        $this->getJson('/checkout/envio?region='.$leon->id)->assertJsonCount(1, 'options');

        // Desde 100 USD el envío es gratis.
        $big = Product::factory()->withStock(5)->create(['price' => 150, 'weight_grams' => 100]);
        $this->post('/carrito', ['variant_id' => $this->variantId($big)]);
        $this->getJson('/checkout/envio?region='.$this->managua->id)->assertJsonPath('options.1.price', 'Gratis');
    }

    public function test_guest_checkout_creates_order_and_deducts_stock(): void
    {
        $this->post('/carrito', ['variant_id' => $this->variantId(), 'quantity' => 2]);
        $this->get('/checkout')->assertOk()->assertSee('Managua');

        $response = $this->post('/checkout', $this->checkoutData());
        $order = Order::query()->sole();
        $response->assertRedirect('/pedido/'.$order->reference.'/gracias');

        $this->assertSame('pending', $order->status);
        $this->assertSame('40.00', $order->subtotal);
        $this->assertSame('3.00', $order->shipping_cost);
        $this->assertSame('43.00', $order->total);
        $this->assertSame('NIO', $order->currency_code);
        $this->assertSame('Managua', $order->region_name);
        $this->assertSame(800, $order->weight_grams);
        $this->assertSame('Camisa', $order->items()->sole()->name);

        $this->assertSame(3, $this->shirt->variants()->first()->stock);
        $this->assertSame(1, InventoryMovement::query()->where('reason', 'sale')->where('note', $order->reference)->count());
        $this->assertSame(0, Cart::query()->sole()->items()->count());

        Notification::assertSentTo(new AnonymousNotifiable, OrderPlaced::class);
        Notification::assertSentTo(new AnonymousNotifiable, StaffAlert::class);

        $this->get('/pedido/'.$order->reference.'/gracias')->assertOk()->assertSee($order->reference)->assertSee('C$ 1,574.84');

        // Otra persona no puede ver la confirmación.
        $this->flushSession();
        $this->get('/pedido/'.$order->reference.'/gracias')->assertNotFound();
    }

    public function test_pickup_needs_no_address_and_home_delivery_does(): void
    {
        $this->post('/carrito', ['variant_id' => $this->variantId()]);

        $this->post('/checkout', $this->checkoutData(['address' => '', 'city' => '']))->assertSessionHasErrors(['address', 'city']);
        $this->post('/checkout', $this->checkoutData(['shipping' => 'pickup', 'region_id' => null, 'address' => '', 'city' => '']))->assertSessionHasNoErrors();

        $order = Order::query()->sole();
        $this->assertSame('pickup', $order->shipping_method);
        $this->assertNull($order->address);
        $this->assertSame('0.00', $order->shipping_cost);
    }

    public function test_checkout_rejects_tampered_shipping_and_foreign_regions(): void
    {
        $this->post('/carrito', ['variant_id' => $this->variantId()]);

        $this->post('/checkout', $this->checkoutData(['shipping' => 'zone:9999']))->assertSessionHasErrors('shipping');

        $sanJose = Region::query()->where('name', 'San José')->firstOrFail();
        $this->post('/checkout', $this->checkoutData(['region_id' => $sanJose->id]))->assertSessionHasErrors('region_id');

        $this->assertSame(0, Order::query()->count());
    }

    public function test_stock_bought_by_someone_else_stops_the_order(): void
    {
        $this->post('/carrito', ['variant_id' => $this->variantId(), 'quantity' => 3]);
        // Otro cliente compra 4 de las 5 unidades mientras tanto.
        app(InventoryService::class)->adjust($this->shirt->variants()->first(), -4, 'sale');

        $this->post('/checkout', $this->checkoutData())->assertRedirect('/carrito');

        $this->assertSame(0, Order::query()->count());
        $this->assertSame(1, $this->shirt->variants()->first()->stock);
        $this->assertSame(1, Cart::query()->sole()->items()->sole()->quantity);
    }

    public function test_tax_is_added_when_prices_exclude_it(): void
    {
        Country::query()->where('code', 'NI')->update(['tax_rate' => 15, 'prices_include_tax' => false]);
        $this->post('/carrito', ['variant_id' => $this->variantId()]);
        $this->post('/checkout', $this->checkoutData(['shipping' => 'pickup']));

        $order = Order::query()->sole();
        $this->assertSame('3.00', $order->tax_amount);
        $this->assertSame('23.00', $order->total);
    }

    public function test_customer_sees_own_orders_only(): void
    {
        $customer = User::factory()->withRole(Permissions::ROLE_CUSTOMER)->create();
        $this->actingAs($customer)->post('/carrito', ['variant_id' => $this->variantId()]);
        $this->post('/checkout', $this->checkoutData(['shipping' => 'pickup']));
        $order = Order::query()->sole();
        $this->assertSame($customer->id, $order->user_id);

        $this->get('/cuenta')->assertSee($order->reference);
        $this->get('/cuenta/pedidos/'.$order->reference)->assertOk()->assertSee('Camisa');

        $other = User::factory()->withRole(Permissions::ROLE_CUSTOMER)->create();
        $this->actingAs($other)->get('/cuenta/pedidos/'.$order->reference)->assertNotFound();
    }

    public function test_staff_moves_order_through_statuses_and_cancel_restores_stock(): void
    {
        $this->post('/carrito', ['variant_id' => $this->variantId(), 'quantity' => 2]);
        $this->post('/checkout', $this->checkoutData());
        $order = Order::query()->sole();
        $employee = User::factory()->withRole(Permissions::ROLE_EMPLOYEE)->create();
        $this->actingAs($employee);

        $this->get('/admin/pedidos')->assertOk()->assertSee($order->reference);
        $this->get('/admin/pedidos/'.$order->reference)->assertOk();

        // No se puede saltar a "entregado" desde "pendiente".
        $this->put('/admin/pedidos/'.$order->reference, ['status' => 'delivered'])->assertSessionHasErrors('status');

        $this->put('/admin/pedidos/'.$order->reference, ['status' => 'paid', 'notify' => '1'])->assertSessionHasNoErrors();
        Notification::assertSentTo(new AnonymousNotifiable, OrderStatusChanged::class);

        $this->put('/admin/pedidos/'.$order->reference, ['status' => 'cancelled', 'note' => 'Sin respuesta del cliente']);
        $this->assertSame('cancelled', $order->fresh()->status);
        $this->assertSame(5, $this->shirt->variants()->first()->stock);
        $this->assertSame(['pending', 'paid', 'cancelled'], $order->statusChanges()->pluck('to_status')->all());

        // Cancelado es final.
        $this->put('/admin/pedidos/'.$order->reference, ['status' => 'paid'])->assertSessionHasErrors('status');
        $this->assertSame(5, $this->shirt->variants()->first()->stock);
    }

    public function test_staff_configures_shipping_zones(): void
    {
        $employee = User::factory()->withRole(Permissions::ROLE_EMPLOYEE)->create();
        $nicaragua = Country::query()->where('code', 'NI')->firstOrFail();
        $leon = Region::query()->where('name', 'León')->firstOrFail();
        $this->actingAs($employee)->get('/admin/envios')->assertOk()->assertSee('Managua');
        $this->get('/admin/envios/zonas/crear?country='.$nicaragua->id)->assertOk();

        $this->post('/admin/envios/zonas', [
            'country_id' => $nicaragua->id, 'name' => ['es' => 'Occidente'], 'active' => '1',
            'regions' => [$leon->id, $this->managua->id],
            'rates' => [['max_kg' => '2', 'price' => '4'], ['max_kg' => '', 'price' => '8']],
        ])->assertSessionHasNoErrors();

        $zone = ShippingZone::query()->where('name->es', 'Occidente')->sole();
        $this->assertSame([2000, null], $zone->rates()->get()->pluck('max_weight_grams')->all());
        // Managua pasó de su zona a esta.
        $this->assertSame($zone->id, $this->managua->fresh()->shipping_zone_id);

        $this->put('/admin/envios/zonas/'.$zone->id, ['name' => ['es' => 'Occidente'], 'rates' => [['max_kg' => '', 'price' => '1'], ['max_kg' => '', 'price' => '2']]])
            ->assertSessionHasErrors('rates');
        $this->put('/admin/envios/zonas/'.$zone->id, ['name' => ['es' => 'Occidente'], 'rates' => [['max_kg' => '1']]])
            ->assertSessionHasErrors('rates.0.price');

        $costaRicaRegion = Region::query()->where('name', 'Heredia')->firstOrFail();
        $this->put('/admin/envios/zonas/'.$zone->id, ['name' => ['es' => 'Occidente'], 'regions' => [$costaRicaRegion->id], 'rates' => [['price' => '1']]])
            ->assertSessionHasErrors('regions.0');

        $this->put('/admin/envios/retiro', ['pickup_address' => 'Bodega central'])->assertSessionHasNoErrors();
        $this->assertFalse(app(Settings::class)->get('shipping.pickup_enabled'));
    }

    public function test_editor_cannot_see_orders(): void
    {
        $editor = User::factory()->withRole(Permissions::ROLE_EDITOR)->create();
        $this->actingAs($editor)->get('/admin/pedidos')->assertForbidden();
        $this->actingAs($editor)->get('/admin/envios')->assertForbidden();
    }

    public function test_cart_drops_items_that_became_unavailable(): void
    {
        $this->post('/carrito', ['variant_id' => $this->variantId(), 'quantity' => 4]);
        $this->shirt->variants()->update(['stock' => 2]);

        $this->get('/carrito')->assertSee('Solo quedan 2 unidades de Camisa.');
        $this->assertSame(2, Cart::query()->sole()->items()->sole()->quantity);

        $this->shirt->update(['active' => false]);
        $this->get('/carrito')->assertSee('Camisa ya no está disponible');
        $this->assertSame(0, app(CartManager::class)->count());
    }
}
