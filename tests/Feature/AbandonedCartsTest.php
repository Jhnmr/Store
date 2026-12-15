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
use App\Notifications\CartReminder;
use App\Services\Shop\CartReminders;
use App\Support\Permissions;
use App\Support\Settings;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Tests\TestCase;

/** Etapa 10: carritos abandonados y correos de recordatorio. */
class AbandonedCartsTest extends TestCase
{
    use RefreshDatabase;

    private Product $shirt;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->withoutVite();
        Notification::fake();
        $this->shirt = Product::factory()->withStock(10)->create(['name' => ['es' => 'Camisa'], 'price' => 20]);
    }

    private function cartFor(?User $user, int $quantity = 2): Cart
    {
        $cart = Cart::query()->create(['token' => Str::random(40), 'user_id' => $user?->id]);
        $cart->items()->create(['product_variant_id' => $this->shirt->variants()->first()->id, 'quantity' => $quantity]);

        return $cart->refresh();
    }

    private function enable(array $values = []): void
    {
        app(Settings::class)->setMany($values + ['cart_reminders.enabled' => true]);
    }

    public function test_nothing_is_sent_while_reminders_are_off(): void
    {
        $this->cartFor(User::factory()->create());
        $this->travel(5)->hours();

        $this->artisan('carts:remind')->assertSuccessful();
        Notification::assertNothingSent();
    }

    public function test_two_reminders_at_most_and_the_second_brings_the_coupon(): void
    {
        Coupon::query()->create(['code' => 'VUELVE10', 'type' => 'percent', 'value' => 10, 'active' => true]);
        $this->enable(['cart_reminders.coupon_code' => 'VUELVE10']);
        $ana = User::factory()->create(['name' => 'Ana']);
        $cart = $this->cartFor($ana);

        $this->travel(3)->hours();
        $this->artisan('carts:remind');
        Notification::assertNothingSent();

        $this->travel(2)->hours();
        $this->artisan('carts:remind');
        Notification::assertSentTo($ana, CartReminder::class, fn ($n) => $n->stage === 1 && $n->coupon === null);
        $this->assertSame(1, $cart->refresh()->reminders_sent);

        // Recordar no cuenta como actividad del cliente, y no se repite el mismo correo.
        $this->artisan('carts:remind');
        Notification::assertSentToTimes($ana, CartReminder::class, 1);

        $this->travel(20)->hours();
        $this->artisan('carts:remind');
        Notification::assertSentTo($ana, CartReminder::class, fn ($n) => $n->stage === 2 && $n->coupon?->code === 'VUELVE10');

        $this->travel(2)->days();
        $this->artisan('carts:remind');
        Notification::assertSentToTimes($ana, CartReminder::class, 2);

        $mail = (new CartReminder($cart->items()->with('variant.product')->get(), 2, Coupon::query()->first()))->toMail($ana);
        $html = (string) $mail->render();
        $this->assertStringContainsString('Camisa', $html);
        $this->assertStringContainsString('VUELVE10', $html);
        $this->assertStringContainsString('10 % de descuento', $html);
    }

    public function test_touching_the_cart_starts_the_reminders_over(): void
    {
        $this->enable();
        $ana = User::factory()->create();
        $cart = $this->cartFor($ana);
        $this->travel(5)->hours();
        $this->artisan('carts:remind');
        $this->assertSame(1, $cart->refresh()->reminders_sent);

        $cart->items()->first()->update(['quantity' => 3]);
        $this->assertSame(0, $cart->refresh()->reminders_sent);
    }

    public function test_guests_unverified_and_opted_out_customers_get_nothing(): void
    {
        $this->enable();
        $this->cartFor(null);
        $this->cartFor(User::factory()->unverified()->create());
        $this->cartFor(User::factory()->create(['active' => false]));
        $optedOut = User::factory()->create();
        $optedOut->forceFill(['cart_reminders' => false])->save();
        $this->cartFor($optedOut);
        Product::query()->update(['active' => false]);
        $this->cartFor(User::factory()->create());

        $this->travel(5)->hours();
        $this->artisan('carts:remind');
        Notification::assertNothingSent();
    }

    public function test_the_email_link_stops_the_reminders(): void
    {
        $ana = User::factory()->create();
        $this->get(route('cart-reminders.unsubscribe', ['user' => $ana->id]))->assertForbidden();

        $this->get(URL::signedRoute('cart-reminders.unsubscribe', ['user' => $ana->id]))
            ->assertRedirect(route('home'))->assertSessionHas('status');
        $this->assertFalse($ana->refresh()->cart_reminders);
    }

    public function test_an_order_after_a_reminder_counts_as_recovered(): void
    {
        $nicaragua = Country::query()->where('code', 'NI')->firstOrFail();
        $zone = ShippingZone::query()->create(['country_id' => $nicaragua->id, 'name' => ['es' => 'Managua'], 'active' => true]);
        $zone->rates()->create(['max_weight_grams' => null, 'price' => 3]);
        $managua = Region::query()->where('name', 'Managua')->firstOrFail();
        $managua->update(['shipping_zone_id' => $zone->id]);

        $this->enable();
        $ana = User::factory()->create();
        $this->actingAs($ana)->post('/carrito', ['variant_id' => $this->shirt->variants()->first()->id, 'quantity' => 2]);
        $this->travel(5)->hours();
        $this->artisan('carts:remind');
        Notification::assertSentTo($ana, CartReminder::class);

        $this->post('/checkout', [
            'name' => 'Ana', 'email' => $ana->email, 'phone' => '8888', 'shipping' => 'zone:'.$zone->id,
            'region_id' => $managua->id, 'city' => 'Managua', 'address' => 'Centro', 'payment' => 'cash_on_delivery',
        ])->assertRedirect();
        $order = Order::query()->latest('id')->firstOrFail();
        $this->assertTrue($order->recovered_cart);
        $this->assertSame(0, Cart::query()->where('user_id', $ana->id)->firstOrFail()->reminders_sent);

        $admin = User::factory()->withRole(Permissions::ROLE_ADMIN)->create();
        $this->actingAs($admin)->get(route('admin.carts.index'))->assertOk()
            ->assertSee('Compras después de un recordatorio')->assertDontSee($ana->email);
        $this->assertSame(1, app(CartReminders::class)->recovered()['orders']);
    }

    public function test_panel_permissions_settings_and_manual_reminder(): void
    {
        $ana = User::factory()->create();
        $cart = $this->cartFor($ana);
        $this->travel(2)->hours();

        $employee = User::factory()->withRole(Permissions::ROLE_EMPLOYEE)->create();
        $this->actingAs($employee)->get(route('admin.carts.index'))->assertOk()
            ->assertSee($ana->email)->assertDontSee(route('admin.carts.settings'), false);
        $this->put(route('admin.carts.settings'), ['first_hours' => 4, 'second_hours' => 24])->assertForbidden();

        $this->post(route('admin.carts.remind', $cart))->assertRedirect();
        Notification::assertSentTo($ana, CartReminder::class, fn ($n) => $n->stage === 1);

        $editor = User::factory()->withRole(Permissions::ROLE_EDITOR)->create();
        $this->actingAs($editor)->get(route('admin.carts.index'))->assertForbidden();

        $admin = User::factory()->withRole(Permissions::ROLE_ADMIN)->create();
        $this->actingAs($admin)->from(route('admin.carts.index'))
            ->put(route('admin.carts.settings'), ['enabled' => 1, 'first_hours' => 10, 'second_hours' => 5])
            ->assertSessionHasErrors('second_hours');
        $this->put(route('admin.carts.settings'), ['enabled' => 1, 'first_hours' => 2, 'second_hours' => 12, 'coupon_code' => 'NO-EXISTE'])
            ->assertSessionHasErrors('coupon_code');
        $this->put(route('admin.carts.settings'), ['enabled' => 1, 'first_hours' => 2, 'second_hours' => 12])
            ->assertRedirect(route('admin.carts.index'))->assertSessionHas('undo');
        $this->assertTrue(app(Settings::class)->get('cart_reminders.enabled'));
        $this->assertSame(12, app(Settings::class)->get('cart_reminders.second_hours'));
    }
}
