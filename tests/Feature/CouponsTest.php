<?php

namespace Tests\Feature;

use App\Models\Cart;
use App\Models\Country;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\Product;
use App\Models\Region;
use App\Models\ShippingZone;
use App\Models\User;
use App\Support\Permissions;
use App\Support\Settings;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class CouponsTest extends TestCase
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

        $this->shirt = Product::factory()->withStock(10)->create(['name' => ['es' => 'Camisa'], 'price' => 20, 'weight_grams' => 400]);

        $nicaragua = Country::query()->where('code', 'NI')->firstOrFail();
        $zone = ShippingZone::query()->create(['country_id' => $nicaragua->id, 'name' => ['es' => 'Managua'], 'active' => true, 'free_over' => 100]);
        $zone->rates()->create(['max_weight_grams' => null, 'price' => 3]);
        $this->managua = Region::query()->where('name', 'Managua')->firstOrFail();
        $this->managua->update(['shipping_zone_id' => $zone->id]);
    }

    private function addShirts(int $quantity = 2): void
    {
        $this->post('/carrito', ['variant_id' => $this->shirt->variants()->first()->id, 'quantity' => $quantity]);
    }

    private function checkout(array $overrides = []): TestResponse
    {
        return $this->post('/checkout', array_replace([
            'name' => 'Ana', 'email' => 'ana@example.com', 'phone' => '8888',
            'shipping' => 'zone:'.$this->managua->shipping_zone_id, 'region_id' => $this->managua->id,
            'city' => 'Managua', 'address' => 'Centro', 'payment' => 'cash_on_delivery',
        ], $overrides));
    }

    public function test_percent_coupon_discounts_the_order_and_is_counted(): void
    {
        $coupon = Coupon::query()->create(['code' => 'BIENVENIDA', 'type' => 'percent', 'value' => 10]);
        $this->addShirts(2); // 40 USD

        $this->post('/carrito/cupon', ['code' => ' bienvenida '])->assertSessionHasNoErrors();
        $this->get('/carrito')->assertSee('Cupón BIENVENIDA');

        $this->checkout()->assertSessionHasNoErrors();
        $order = Order::query()->sole();
        $this->assertSame('BIENVENIDA', $order->coupon_code);
        $this->assertSame('4.00', $order->discount_amount);
        $this->assertSame('39.00', $order->total); // 40 - 4 + 3 de envío
        $this->assertSame(1, $coupon->fresh()->used_count);
        $this->assertSame('ana@example.com', $coupon->redemptions()->sole()->email);
        $this->assertNull(Cart::query()->first()->coupon_id);

        $this->get('/pedido/'.$order->reference.'/gracias')->assertSee('Descuento (BIENVENIDA)');
    }

    public function test_fixed_coupon_never_goes_below_zero_and_free_shipping_zeroes_delivery(): void
    {
        Coupon::query()->create(['code' => 'REGALO', 'type' => 'fixed', 'value' => 500]);
        $this->addShirts(1);
        $this->post('/carrito/cupon', ['code' => 'REGALO']);
        $this->checkout()->assertSessionHasNoErrors();
        $order = Order::query()->sole();
        $this->assertSame('20.00', $order->discount_amount);
        $this->assertSame('3.00', $order->total);

        Coupon::query()->create(['code' => 'ENVIO', 'type' => 'free_shipping', 'value' => 0]);
        $this->addShirts(1);
        $this->post('/carrito/cupon', ['code' => 'ENVIO']);
        $this->checkout(['email' => 'otra@example.com'])->assertSessionHasNoErrors();
        $second = Order::query()->latest('id')->first();
        $this->assertSame('0.00', $second->shipping_cost);
        $this->assertSame('0.00', $second->discount_amount);
        $this->assertSame('20.00', $second->total);
    }

    public function test_invalid_coupons_are_refused(): void
    {
        $this->addShirts(1); // 20 USD
        Coupon::query()->create(['code' => 'VIEJO', 'type' => 'percent', 'value' => 10, 'ends_at' => now()->subDay()]);
        Coupon::query()->create(['code' => 'FUTURO', 'type' => 'percent', 'value' => 10, 'starts_at' => now()->addDay()]);
        Coupon::query()->create(['code' => 'APAGADO', 'type' => 'percent', 'value' => 10, 'active' => false]);
        Coupon::query()->create(['code' => 'GRANDE', 'type' => 'percent', 'value' => 10, 'min_subtotal' => 50]);
        $used = Coupon::query()->create(['code' => 'AGOTADO', 'type' => 'percent', 'value' => 10, 'max_uses' => 1]);
        $used->forceFill(['used_count' => 1])->save();

        foreach (['NOEXISTE', 'VIEJO', 'FUTURO', 'APAGADO', 'GRANDE', 'AGOTADO'] as $code) {
            $this->post('/carrito/cupon', ['code' => $code])->assertSessionHasErrors('coupon');
        }
        $this->assertNull(Cart::query()->first()->coupon_id);
    }

    public function test_per_customer_limit_is_checked_by_email_at_checkout(): void
    {
        Coupon::query()->create(['code' => 'UNAVEZ', 'type' => 'percent', 'value' => 10, 'max_uses_per_customer' => 1]);

        $this->addShirts(1);
        $this->post('/carrito/cupon', ['code' => 'UNAVEZ']);
        $this->checkout()->assertSessionHasNoErrors();

        $this->addShirts(1);
        $this->post('/carrito/cupon', ['code' => 'UNAVEZ'])->assertSessionHasNoErrors(); // invitado: aún no sabemos el correo
        $this->checkout(['email' => 'ANA@example.com'])->assertRedirect('/carrito')->assertSessionHasErrors('coupon');

        $this->assertSame(1, Order::query()->count());
        $this->assertNull(Cart::query()->first()->coupon_id);
    }

    public function test_coupon_that_expires_before_checkout_is_dropped(): void
    {
        $coupon = Coupon::query()->create(['code' => 'HOY', 'type' => 'fixed', 'value' => 5]);
        $this->addShirts(1);
        $this->post('/carrito/cupon', ['code' => 'HOY']);
        $coupon->update(['active' => false]);

        $this->get('/carrito')->assertSee('no está vigente');
        $this->checkout()->assertSessionHasErrors('coupon');
        $this->assertSame(0, Order::query()->count());
    }

    public function test_guest_coupon_moves_to_account_cart_on_login(): void
    {
        $user = User::factory()->create();
        Cart::query()->create(['token' => str_repeat('a', 40), 'user_id' => $user->id])
            ->items()->create(['product_variant_id' => $this->shirt->variants()->first()->id, 'quantity' => 1]);
        $coupon = Coupon::query()->create(['code' => 'LOGIN', 'type' => 'percent', 'value' => 5]);

        $this->addShirts(1);
        $this->post('/carrito/cupon', ['code' => 'LOGIN']);
        $this->post('/login', ['email' => $user->email, 'password' => 'password']);

        $this->assertSame($coupon->id, Cart::query()->where('user_id', $user->id)->sole()->coupon_id);
    }

    public function test_staff_manages_coupons(): void
    {
        $admin = User::factory()->withRole(Permissions::ROLE_ADMIN)->create();
        $this->actingAs($admin);

        $this->get('/admin/cupones')->assertOk();
        $this->post('/admin/cupones', ['code' => 'mal codigo', 'type' => 'percent', 'value' => 10])->assertSessionHasErrors('code');
        $this->post('/admin/cupones', ['code' => 'MITAD', 'type' => 'percent', 'value' => 150])->assertSessionHasErrors('value');
        $this->post('/admin/cupones', ['code' => 'gratis', 'type' => 'free_shipping', 'active' => '1', 'ends_at' => '2027-01-31'])->assertSessionHasNoErrors();

        $coupon = Coupon::query()->sole();
        $this->assertSame('GRATIS', $coupon->code);
        $this->assertTrue($coupon->active);
        // Fin del día en Managua (UTC-6) = 06:00 UTC del día siguiente.
        $this->assertSame('2027-02-01 05:59:59', $coupon->ends_at->utc()->format('Y-m-d H:i:s'));

        $this->post('/admin/cupones', ['code' => 'Gratis', 'type' => 'percent', 'value' => 5])->assertSessionHasErrors('code');
        $this->get(route('admin.coupons.edit', $coupon))->assertOk()->assertSee('GRATIS');
        $this->delete('/admin/cupones/'.$coupon->id)->assertRedirect('/admin/cupones');
        $this->assertSame(0, Coupon::query()->count());

        $this->actingAs(User::factory()->withRole(Permissions::ROLE_EMPLOYEE)->create());
        $this->get('/admin/cupones')->assertForbidden();
    }

    public function test_used_coupon_is_deactivated_instead_of_deleted(): void
    {
        $coupon = Coupon::query()->create(['code' => 'USADO', 'type' => 'percent', 'value' => 10]);
        $this->addShirts(1);
        $this->post('/carrito/cupon', ['code' => 'USADO']);
        $this->checkout();

        $this->actingAs(User::factory()->withRole(Permissions::ROLE_ADMIN)->create());
        $this->delete('/admin/cupones/'.$coupon->id);
        $this->assertFalse($coupon->fresh()->active);
        $this->assertSame('USADO', Order::query()->sole()->coupon_code);
    }
}
