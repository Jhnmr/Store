<?php

namespace Tests\Feature;

use App\Models\DeliveryAttempt;
use App\Models\Order;
use App\Models\User;
use App\Notifications\OrderStatusChanged;
use App\Support\Permissions;
use App\Support\Settings;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Etapa 11: código y página de seguimiento, prueba de entrega e intentos fallidos. */
class DeliveryTrackingTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $courier;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->withoutVite();
        Notification::fake();
        Storage::fake('local');
        app(Settings::class)->set('name', 'Tienda Prueba');
        $this->admin = User::factory()->withRole(Permissions::ROLE_ADMIN)->create();
        $this->courier = User::factory()->withRole(Permissions::ROLE_COURIER)->create(['name' => 'Carlos Ruiz']);
    }

    private function order(array $attributes = []): Order
    {
        static $n = 0;
        $n++;
        $order = Order::query()->create($attributes + [
            'reference' => 'PED-TRK'.$n, 'status' => 'preparing', 'payment_status' => 'paid', 'payment_method' => 'bank_transfer', 'payment_label' => 'Transferencia',
            'name' => 'Ana Cliente', 'email' => "t{$n}@example.com", 'phone' => '+506 8888 1234', 'locale' => 'es', 'country_code' => 'CR',
            'currency_code' => 'USD', 'exchange_rate' => 1, 'shipping_method' => 'zone-1', 'shipping_label' => 'Envío GAM',
            'region_name' => 'San José', 'city' => 'Escazú', 'address' => 'Calle Secreta 123',
            'subtotal' => 40, 'discount_amount' => 0, 'shipping_cost' => 0, 'tax_rate' => 0, 'tax_amount' => 0, 'tax_included' => false,
            'total' => 40, 'weight_grams' => 0,
            'courier_id' => $this->courier->id, 'courier_assigned_at' => now(),
        ]);
        $order->items()->create(['name' => 'Camisa', 'sku' => 'CAM-1', 'unit_price' => 40, 'quantity' => 1, 'line_total' => 40, 'weight_grams' => 0]);

        return $order;
    }

    private function signature(): string
    {
        $image = imagecreatetruecolor(300, 120);
        imagefill($image, 0, 0, imagecolorallocate($image, 255, 255, 255));
        imageline($image, 10, 60, 290, 70, imagecolorallocate($image, 0, 0, 0));
        ob_start();
        imagepng($image);

        return 'data:image/png;base64,'.base64_encode((string) ob_get_clean());
    }

    public function test_every_order_gets_a_tracking_code_and_a_public_timeline(): void
    {
        $order = $this->order();
        $this->assertMatchesRegularExpression('/^TRK-[2-9A-HJKMNP-Z]{8}$/', $order->tracking_code);

        $this->get('/seguimiento')->assertOk()->assertSee('Rastrear mi pedido');
        // El cliente puede escribirlo en minúsculas o sin guion.
        $this->get('/seguimiento?codigo='.strtolower(str_replace('-', ' ', $order->tracking_code)))
            ->assertRedirect(route('tracking.show', $order->tracking_code));
        $this->get('/seguimiento?codigo=TRK-NOEXISTE')->assertOk()->assertSee('No encontramos ese código');

        $this->get(route('tracking.show', $order->tracking_code))->assertOk()
            ->assertSee('Estamos preparando tu pedido')
            ->assertSeeInOrder(['Recibido', 'Preparando', 'Asignado', 'En camino', 'Entregado'])
            ->assertSee('Escazú')
            // Sin datos personales: ni dirección exacta, ni teléfono, ni correo, ni productos.
            ->assertDontSee('Calle Secreta')
            ->assertDontSee('8888 1234')
            ->assertDontSee($order->email)
            ->assertDontSee('Camisa');

        // El enlace está al pie de la tienda.
        $this->get('/')->assertSee(route('tracking.index'), false);
    }

    public function test_courier_delivers_with_photo_signature_and_recipient(): void
    {
        $order = $this->order(['payment_method' => 'cash_on_delivery', 'payment_status' => 'unpaid', 'status' => 'shipped']);
        $this->actingAs($this->courier);

        $this->get(route('admin.deliveries.show', $order))->assertOk()
            ->assertSee('Confirmar entrega')
            ->assertSee('No se pudo entregar')
            ->assertSee('Firma de quien recibe')
            // Mensajes de WhatsApp listos con el enlace de seguimiento.
            ->assertSee('Llego en 10 minutos')
            ->assertSee(rawurlencode($order->trackingUrl()), false);

        // Contra entrega: por defecto se piden foto y firma.
        $this->post(route('admin.deliveries.deliver', $order), ['recipient_name' => 'Ana'])
            ->assertSessionHasErrors(['photo', 'signature']);
        $this->assertSame('shipped', $order->fresh()->status);

        $this->post(route('admin.deliveries.deliver', $order), [
            'recipient_name' => 'Ana Cliente',
            'photo' => UploadedFile::fake()->image('paquete.jpg', 800, 600),
            'signature' => $this->signature(),
            'collected' => '1',
            'latitude' => '9.9180000',
            'longitude' => '-84.1400000',
        ])->assertRedirect(route('admin.deliveries.index'));

        $order->refresh();
        $this->assertSame('delivered', $order->status);
        $this->assertSame('paid', $order->payment_status);
        $this->assertSame(1, $order->delivery_attempts);
        $attempt = DeliveryAttempt::query()->sole();
        $this->assertTrue($attempt->delivered());
        $this->assertTrue($attempt->collected);
        $this->assertSame('Ana Cliente', $attempt->recipient_name);
        Storage::disk('local')->assertExists([$attempt->photo_path, $attempt->signature_path]);
        Notification::assertSentTo(new AnonymousNotifiable, OrderStatusChanged::class);

        // El cliente ve quién recibió; el personal ve la foto y la firma.
        $this->get(route('tracking.show', $order->tracking_code))->assertOk()->assertSee('¡Pedido entregado!')->assertSee('Recibió Ana Cliente');
        $this->actingAs($this->admin);
        $this->get(route('admin.orders.show', $order))->assertOk()->assertSee('Entregado a Ana Cliente')->assertSee('ver ubicación');
        $this->get(route('admin.orders.delivery-file', [$order, $attempt, 'foto']))->assertOk();
        $this->get(route('admin.orders.delivery-file', [$order, $attempt, 'firma']))->assertOk();

        // El transportista no ve los archivos desde el panel de pedidos.
        $this->actingAs($this->courier)->get(route('admin.orders.delivery-file', [$order, $attempt, 'foto']))->assertForbidden();
    }

    public function test_invalid_signature_is_ignored(): void
    {
        $order = $this->order(['payment_method' => 'cash_on_delivery', 'payment_status' => 'unpaid', 'status' => 'shipped']);
        $this->actingAs($this->courier)->post(route('admin.deliveries.deliver', $order), [
            'recipient_name' => 'Ana', 'photo' => UploadedFile::fake()->image('p.jpg'), 'signature' => 'data:image/png;base64,'.base64_encode('<script>no</script>'),
        ])->assertSessionHasErrors('signature');
    }

    public function test_failed_attempts_are_rescheduled_and_return_to_store_at_the_limit(): void
    {
        app(Settings::class)->set('delivery.max_attempts', 2);
        $order = $this->order(['status' => 'shipped']);
        $this->actingAs($this->courier);

        $this->post(route('admin.deliveries.fail', $order), ['reason' => 'other'])->assertSessionHasErrors('note');
        $this->post(route('admin.deliveries.fail', $order), ['reason' => 'not_home', 'retry_on' => now()->addDay()->toDateString()])
            ->assertRedirect(route('admin.deliveries.index'));

        $order->refresh();
        $this->assertSame('failed', $order->status);
        $this->assertSame(1, $order->delivery_attempts);
        $this->assertSame(now()->addDay()->toDateString(), $order->delivery_date->toDateString());
        $this->assertSame('not_home', DeliveryAttempt::query()->sole()->reason);

        $this->get(route('tracking.show', $order->tracking_code))->assertOk()
            ->assertSee('No pudimos entregar tu pedido')
            ->assertSee('Intento fallido')
            ->assertSee('Lo intentaremos de nuevo');

        // Sigue en "Mis entregas" para reintentar.
        $this->get('/admin/entregas')->assertSee($order->reference)->assertSee('1 intento');
        $this->get(route('admin.deliveries.show', $order))->assertSee('Reintentar: voy en camino');
        $this->put(route('admin.deliveries.update', $order), ['status' => 'shipped'])->assertRedirect(route('admin.deliveries.show', $order));
        $this->assertSame('shipped', $order->fresh()->status);

        // Segundo intento: se llega al máximo y el paquete regresa a la tienda.
        $this->post(route('admin.deliveries.fail', $order), ['reason' => 'refused'])->assertRedirect(route('admin.deliveries.index'));
        $order->refresh();
        $this->assertSame('returned', $order->status);
        $this->assertNull($order->delivery_date);
        $this->assertSame(2, $order->delivery_attempts);
        $this->get(route('tracking.show', $order->tracking_code))->assertSee('Devuelto a la tienda');
        $this->get('/admin/entregas')->assertDontSee($order->reference);

        // Desde la tienda se puede volver a enviar o cancelar.
        $this->assertSame(['shipped', 'cancelled'], $order->allowedTransitions());
    }

    public function test_admin_configures_delivery_proof_and_reschedules(): void
    {
        $this->actingAs($this->admin);
        $this->get('/admin/envios')->assertOk()->assertSee('Entregas a domicilio');
        $this->put(route('admin.shipping.delivery'), ['photo_required' => 'never', 'signature_required' => 'never', 'max_attempts' => 9])
            ->assertSessionHasErrors('max_attempts');
        $this->put(route('admin.shipping.delivery'), ['photo_required' => 'never', 'signature_required' => 'never', 'max_attempts' => 2])
            ->assertRedirect(route('admin.shipping.index'));
        $this->assertSame('never', app(Settings::class)->get('delivery.photo_required'));

        $order = $this->order();
        $this->put(route('admin.orders.update', $order), ['courier_id' => $this->courier->id, 'delivery_date' => '2027-01-05'])->assertRedirect();
        $this->assertSame('2027-01-05', $order->fresh()->delivery_date->toDateString());
        $this->get(route('admin.orders.show', $order))->assertSee($order->tracking_code)->assertSee('Enviar por WhatsApp');

        // Sin prueba obligatoria, basta con el nombre de quien recibe.
        $this->actingAs($this->courier)->post(route('admin.deliveries.deliver', $order), ['recipient_name' => 'Portero'])
            ->assertRedirect(route('admin.deliveries.index'));
        $this->assertSame('delivered', $order->fresh()->status);
        $this->assertNull($order->fresh()->delivery_date);
    }

    public function test_customer_emails_and_pages_include_the_tracking_link(): void
    {
        $order = $this->order(['status' => 'shipped']);
        $mail = (new OrderStatusChanged($order))->toMail(new AnonymousNotifiable);
        $this->assertStringContainsString($order->trackingUrl(), implode(' ', $mail->introLines));

        $order->update(['status' => 'failed', 'delivery_date' => now()->addDays(2)]);
        $mail = (new OrderStatusChanged($order->fresh()))->toMail(new AnonymousNotifiable);
        $this->assertStringContainsString('Lo intentaremos de nuevo', implode(' ', $mail->introLines));

        $this->withSession(['orders.access' => [$order->reference]])->get(route('checkout.done', $order))->assertOk()->assertSee($order->tracking_code);
    }

    public function test_cancelled_and_pickup_orders_show_a_short_timeline(): void
    {
        $pickup = $this->order(['shipping_method' => 'pickup', 'shipping_label' => 'Retiro en tienda', 'courier_id' => null, 'courier_assigned_at' => null]);
        $this->get(route('tracking.show', $pickup->tracking_code))->assertOk()->assertSee('Retirado')->assertDontSee('En camino');

        $cancelled = $this->order(['status' => 'pending']);
        $cancelled->statusChanges()->create(['from_status' => 'pending', 'to_status' => 'cancelled']);
        $cancelled->update(['status' => 'cancelled']);
        $this->get(route('tracking.show', $cancelled->tracking_code))->assertOk()->assertSee('Este pedido fue cancelado')->assertDontSee('En camino');
    }
}
