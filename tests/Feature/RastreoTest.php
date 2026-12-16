<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\User;
use App\Services\Shop\OrderStatusService;
use App\Support\Permissions;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/** Conexión con Rastreo: mandar pedidos a domicilio y recibir sus cambios de estado. */
class RastreoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->withoutVite();
        Notification::fake();
        config(['services.rastreo' => ['url' => 'https://rastreo.test/api/v1', 'token' => 'rst_prueba', 'webhook_secret' => 'secreto-de-prueba']]);
        Http::fake([
            'rastreo.test/api/v1/shipments' => Http::response(['tracking_code' => 'TRK-ABCDEFGH', 'tracking_url' => 'https://rastreo.test/seguimiento/TRK-ABCDEFGH', 'status' => 'received'], 201),
            'rastreo.test/api/v1/shipments/*/cancel' => Http::response(['status' => 'cancelled']),
        ]);
    }

    private function order(array $attributes = []): Order
    {
        static $n = 0;
        $n++;
        $order = Order::query()->create($attributes + [
            'reference' => 'PED-RAS'.$n, 'status' => 'pending', 'payment_status' => 'unpaid', 'payment_method' => 'cash_on_delivery', 'payment_label' => 'Contra entrega',
            'name' => 'Ana Cliente', 'email' => "r{$n}@example.com", 'phone' => '+506 8888 1234', 'locale' => 'es', 'country_code' => 'CR',
            'currency_code' => 'USD', 'exchange_rate' => 1, 'shipping_method' => 'zone-1', 'shipping_label' => 'Envío GAM',
            'region_name' => 'San José', 'city' => 'Escazú', 'address' => 'Del parque 200 m norte',
            'subtotal' => 40, 'discount_amount' => 0, 'shipping_cost' => 5, 'tax_rate' => 0, 'tax_amount' => 0, 'tax_included' => false,
            'total' => 45, 'weight_grams' => 0,
        ]);
        $order->items()->create(['name' => 'Camisa', 'variant_label' => 'M', 'sku' => 'CAM-1', 'unit_price' => 40, 'quantity' => 1, 'line_total' => 40, 'weight_grams' => 0]);

        return $order;
    }

    private function webhook(array $payload, ?string $secret = 'secreto-de-prueba')
    {
        $body = json_encode($payload);

        return $this->call('POST', '/webhooks/rastreo', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_RASTREO_SIGNATURE' => 'sha256='.hash_hmac('sha256', $body, (string) $secret),
        ], $body);
    }

    public function test_home_delivery_orders_are_sent_when_ready_and_cancelled_there_too(): void
    {
        $order = $this->order();
        Http::assertNothingSent();

        app(OrderStatusService::class)->change($order, 'preparing');
        $order->refresh();
        $this->assertSame('TRK-ABCDEFGH', $order->rastreo_code);
        $this->assertSame('https://rastreo.test/seguimiento/TRK-ABCDEFGH', $order->rastreo_url);
        Http::assertSent(fn (Request $request) => $request->url() === 'https://rastreo.test/api/v1/shipments'
            && $request->hasHeader('Authorization', 'Bearer rst_prueba')
            && $request['external_reference'] === $order->reference
            && $request['address']['line'] === 'Del parque 200 m norte'
            && $request['items'][0]['name'] === 'Camisa (M)'
            && $request['cash_on_delivery'] == ['amount' => 45, 'currency' => 'USD']);

        // Se manda una sola vez.
        app(OrderStatusService::class)->change($order, 'shipped');
        Http::assertSentCount(1);

        app(OrderStatusService::class)->change($order, 'cancelled', 'Sin stock');
        Http::assertSent(fn (Request $request) => $request->url() === 'https://rastreo.test/api/v1/shipments/TRK-ABCDEFGH/cancel');
        $this->assertSame('cancelled', $order->fresh()->rastreo_status);
    }

    public function test_pickup_paid_orders_and_disabled_connection_send_nothing(): void
    {
        app(OrderStatusService::class)->change($this->order(['shipping_method' => 'pickup']), 'preparing');
        $paid = $this->order(['payment_status' => 'paid', 'payment_method' => 'bank_transfer']);
        app(OrderStatusService::class)->change($paid, 'paid');
        Http::assertSent(fn (Request $request) => ! isset($request['cash_on_delivery']));
        Http::assertSentCount(1);

        config(['services.rastreo.token' => null]);
        app(OrderStatusService::class)->change($this->order(), 'preparing');
        Http::assertSentCount(1);
    }

    public function test_webhook_updates_the_order_only_with_a_valid_signature(): void
    {
        $order = $this->order();
        app(OrderStatusService::class)->change($order, 'preparing');

        $payload = ['tracking_code' => 'TRK-ABCDEFGH', 'external_reference' => $order->reference, 'status' => 'on_the_way', 'courier' => 'Carlos'];
        $this->webhook($payload, 'otro-secreto')->assertUnauthorized();
        $this->assertSame('preparing', $order->fresh()->status);

        $this->webhook($payload)->assertOk();
        $order->refresh();
        $this->assertSame('shipped', $order->status);
        $this->assertSame('on_the_way', $order->rastreo_status);

        $this->webhook(['status' => 'failed'] + $payload)->assertOk();
        $this->assertSame('shipped', $order->fresh()->status);

        $this->webhook(['status' => 'delivered', 'recipient_name' => 'Ana', 'cod_collected' => true] + $payload)->assertOk();
        $order->refresh();
        $this->assertSame('delivered', $order->status);
        $this->assertSame('paid', $order->payment_status);
        $this->assertStringContainsString('Recibió: Ana', $order->statusChanges->last()->note);

        $this->webhook(['tracking_code' => 'TRK-NOEXISTE', 'external_reference' => 'X', 'status' => 'delivered'])->assertNotFound();
    }

    public function test_admin_and_customer_see_the_tracking_link(): void
    {
        $order = $this->order(['status' => 'preparing']);
        $admin = User::factory()->withRole(Permissions::ROLE_ADMIN)->create();

        $this->actingAs($admin)->get(route('admin.orders.show', $order))->assertSee('Mandar a Rastreo ahora');
        $this->post(route('admin.orders.rastreo', $order))->assertRedirect(route('admin.orders.show', $order));
        $this->get(route('admin.orders.show', $order))->assertSee('TRK-ABCDEFGH')->assertSee('Recibido');

        $customer = User::factory()->withRole(Permissions::ROLE_CUSTOMER)->create();
        $order->update(['user_id' => $customer->id]);
        $this->actingAs($customer)->get(route('account.orders.show', $order))->assertSee('https://rastreo.test/seguimiento/TRK-ABCDEFGH', false);
    }
}
