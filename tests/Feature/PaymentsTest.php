<?php

namespace Tests\Feature;

use App\Models\Country;
use App\Models\Order;
use App\Models\PaymentProof;
use App\Models\Product;
use App\Models\User;
use App\Notifications\OrderPlaced;
use App\Notifications\OrderStatusChanged;
use App\Notifications\PaymentProofRejected;
use App\Notifications\StaffAlert;
use App\Services\Payments\PaymentRegistry;
use App\Support\Permissions;
use App\Support\Settings;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class PaymentsTest extends TestCase
{
    use RefreshDatabase;

    private Product $shirt;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->withoutVite();
        Notification::fake();
        Storage::fake('local');
        app(Settings::class)->set('contact.email', 'tienda@example.com');

        $this->shirt = Product::factory()->withStock(5)->create(['name' => ['es' => 'Camisa'], 'price' => 20]);
    }

    private function enableTransfer(): void
    {
        app(Settings::class)->setMany([
            'payments.bank_transfer.enabled' => true,
            'payments.bank_transfer.instructions' => ['es' => "Banco de prueba\nCuenta 000-111", 'en' => 'Test bank, account 000-111'],
        ]);
    }

    private function placeOrder(string $payment = 'bank_transfer'): Order
    {
        $this->post('/carrito', ['variant_id' => $this->shirt->variants()->first()->id, 'quantity' => 1]);
        $this->post('/checkout', [
            'name' => 'Ana Pérez', 'email' => 'ana@example.com', 'phone' => '8888 8888',
            'shipping' => 'pickup', 'payment' => $payment,
        ])->assertSessionHasNoErrors();

        return Order::query()->latest('id')->firstOrFail();
    }

    public function test_methods_are_offered_by_country_and_gateways_stay_off(): void
    {
        $registry = app(PaymentRegistry::class);
        $ni = Country::query()->where('code', 'NI')->firstOrFail();
        $cr = Country::query()->where('code', 'CR')->firstOrFail();

        // Por defecto solo el pago contra entrega está activo.
        $this->assertSame(['cash_on_delivery'], array_keys($registry->availableFor($ni)));

        app(Settings::class)->setMany([
            'payments.sinpe_movil.enabled' => true,
            'payments.sinpe_movil.instructions' => ['es' => 'SINPE 8888-0000'],
            'payments.paypal.enabled' => true, // aunque se guarde, una pasarela sin conectar no se ofrece
        ]);

        $this->assertNotContains('sinpe_movil', array_keys($registry->availableFor($ni)));
        $this->assertContains('sinpe_movil', array_keys($registry->availableFor($cr)));
        $this->assertNotContains('paypal', array_keys($registry->availableFor($cr)));
    }

    public function test_checkout_requires_an_available_method_and_stores_instructions(): void
    {
        $this->enableTransfer();
        $this->get('/checkout')->assertRedirect(); // carrito vacío
        $this->post('/carrito', ['variant_id' => $this->shirt->variants()->first()->id, 'quantity' => 1]);
        $this->get('/checkout')->assertOk()->assertSee('Transferencia o depósito bancario')->assertDontSee('PayPal');

        $base = ['name' => 'Ana', 'email' => 'ana@example.com', 'phone' => '8888', 'shipping' => 'pickup'];
        $this->post('/checkout', $base)->assertSessionHasErrors('payment');
        $this->post('/checkout', $base + ['payment' => 'paypal'])->assertSessionHasErrors('payment');
        $this->post('/checkout', $base + ['payment' => 'bank_transfer'])->assertSessionHasNoErrors();

        $order = Order::query()->sole();
        $this->assertSame('bank_transfer', $order->payment_method);
        $this->assertSame('unpaid', $order->payment_status);
        $this->assertStringContainsString('Cuenta 000-111', $order->payment_instructions);
        Notification::assertSentTo(new AnonymousNotifiable, OrderPlaced::class);

        $this->get('/pedido/'.$order->reference.'/gracias')->assertOk()->assertSee('Cuenta 000-111')->assertSee('Sube la foto o el PDF');
    }

    public function test_cash_on_delivery_does_not_ask_for_proof(): void
    {
        $order = $this->placeOrder('cash_on_delivery');

        $this->assertFalse($order->acceptsPaymentProof());
        $this->get('/pedido/'.$order->reference.'/gracias')->assertOk()->assertDontSee('Sube la foto o el PDF');
        $this->post('/pedido/'.$order->reference.'/comprobante', ['proof' => UploadedFile::fake()->image('pago.jpg')])
            ->assertSessionHasErrors('proof');
    }

    public function test_guest_uploads_proof_and_strangers_cannot(): void
    {
        $this->enableTransfer();
        $order = $this->placeOrder();

        $this->post('/pedido/'.$order->reference.'/comprobante', ['proof' => UploadedFile::fake()->create('virus.exe', 10)])
            ->assertSessionHasErrors('proof');
        $this->post('/pedido/'.$order->reference.'/comprobante', ['proof' => UploadedFile::fake()->image('pago.jpg', 800, 600)])
            ->assertSessionHasNoErrors();

        $proof = PaymentProof::query()->sole();
        $this->assertSame('pending', $proof->status);
        $this->assertStringEndsWith('.webp', $proof->path);
        Storage::disk('local')->assertExists($proof->path);
        $this->assertSame('under_review', $order->fresh()->payment_status);
        Notification::assertSentTo(new AnonymousNotifiable, StaffAlert::class);

        // Otro visitante no ve el pedido, no sube comprobantes ni descarga el PDF.
        $this->flushSession();
        $this->get('/pedido/'.$order->reference.'/gracias')->assertNotFound();
        $this->post('/pedido/'.$order->reference.'/comprobante', ['proof' => UploadedFile::fake()->image('x.jpg')])->assertNotFound();
        $this->get('/pedido/'.$order->reference.'/comprobante.pdf')->assertNotFound();
        $this->assertSame(1, PaymentProof::query()->count());
    }

    public function test_signed_link_gives_access_and_tampered_link_does_not(): void
    {
        $this->enableTransfer();
        $order = $this->placeOrder();
        $this->flushSession();

        $this->get('/pedido/'.$order->reference.'/pago?signature=falsa')->assertForbidden();

        $url = URL::temporarySignedRoute('orders.access', now()->addDay(), $order);
        $this->get($url)->assertRedirect(route('checkout.done', $order));
        $this->get('/pedido/'.$order->reference.'/gracias')->assertOk();

        $this->post('/pedido/'.$order->reference.'/comprobante', ['proof' => UploadedFile::fake()->create('pago.pdf', 100, 'application/pdf')])
            ->assertSessionHasNoErrors();
        $this->assertStringEndsWith('.pdf', PaymentProof::query()->sole()->path);
    }

    public function test_proofs_are_limited_per_order(): void
    {
        $this->enableTransfer();
        $order = $this->placeOrder();

        for ($i = 0; $i < 5; $i++) {
            $this->post('/pedido/'.$order->reference.'/comprobante', ['proof' => UploadedFile::fake()->image("p{$i}.png")])->assertSessionHasNoErrors();
        }
        $this->post('/pedido/'.$order->reference.'/comprobante', ['proof' => UploadedFile::fake()->image('p6.png')])->assertSessionHasErrors('proof');
        $this->assertSame(5, PaymentProof::query()->count());
    }

    public function test_staff_approves_proof_and_order_becomes_paid(): void
    {
        $this->enableTransfer();
        $order = $this->placeOrder();
        $this->post('/pedido/'.$order->reference.'/comprobante', ['proof' => UploadedFile::fake()->image('pago.jpg')]);
        $proof = PaymentProof::query()->sole();

        $this->actingAs(User::factory()->withRole(Permissions::ROLE_EMPLOYEE)->create());
        $this->get('/admin/pedidos?pago=under_review')->assertOk()->assertSee($order->reference);
        $this->get('/admin/pedidos/'.$order->reference)->assertOk()->assertSee('Confirmar pago');
        $this->get('/admin/pedidos/'.$order->reference.'/comprobantes/'.$proof->id)->assertOk();

        $this->post('/admin/pedidos/'.$order->reference.'/comprobantes/'.$proof->id.'/revisar', ['decision' => 'approve'])
            ->assertSessionHasNoErrors();

        $order->refresh();
        $this->assertSame('paid', $order->status);
        $this->assertSame('paid', $order->payment_status);
        $this->assertNotNull($order->paid_at);
        $this->assertSame('approved', $proof->fresh()->status);
        Notification::assertSentTo(new AnonymousNotifiable, OrderStatusChanged::class);

        // Ya revisado: no se puede revisar otra vez, y el pedido no acepta más comprobantes.
        $this->post('/admin/pedidos/'.$order->reference.'/comprobantes/'.$proof->id.'/revisar', ['decision' => 'reject', 'review_note' => 'x'])
            ->assertSessionHasErrors('decision');
        $this->assertFalse($order->acceptsPaymentProof());
    }

    public function test_staff_rejects_proof_with_a_reason_and_customer_can_retry(): void
    {
        $this->enableTransfer();
        $order = $this->placeOrder();
        $this->post('/pedido/'.$order->reference.'/comprobante', ['proof' => UploadedFile::fake()->image('pago.jpg')]);
        $proof = PaymentProof::query()->sole();

        $this->actingAs(User::factory()->withRole(Permissions::ROLE_EMPLOYEE)->create());
        $url = '/admin/pedidos/'.$order->reference.'/comprobantes/'.$proof->id.'/revisar';
        $this->post($url, ['decision' => 'reject'])->assertSessionHasErrors('review_note');
        $this->post($url, ['decision' => 'reject', 'review_note' => 'El monto no coincide'])->assertSessionHasNoErrors();

        $order->refresh();
        $this->assertSame('rejected', $order->payment_status);
        $this->assertSame('pending', $order->status);
        $this->assertTrue($order->acceptsPaymentProof());
        Notification::assertSentTo(new AnonymousNotifiable, PaymentProofRejected::class,
            fn ($notification) => str_contains(implode(' ', $notification->toMail(new AnonymousNotifiable)->introLines), 'El monto no coincide'));
    }

    public function test_proof_of_another_order_is_not_reachable(): void
    {
        $this->enableTransfer();
        $first = $this->placeOrder();
        $this->post('/pedido/'.$first->reference.'/comprobante', ['proof' => UploadedFile::fake()->image('pago.jpg')]);
        $second = $this->placeOrder();
        $proof = PaymentProof::query()->sole();

        $this->actingAs(User::factory()->withRole(Permissions::ROLE_EMPLOYEE)->create());
        $this->get('/admin/pedidos/'.$second->reference.'/comprobantes/'.$proof->id)->assertNotFound();
        $this->post('/admin/pedidos/'.$second->reference.'/comprobantes/'.$proof->id.'/revisar', ['decision' => 'approve'])->assertNotFound();
    }

    public function test_manual_paid_status_marks_payment_and_pdf_downloads(): void
    {
        $order = $this->placeOrder('cash_on_delivery');

        $response = $this->get('/pedido/'.$order->reference.'/comprobante.pdf');
        $response->assertOk();
        $this->assertSame('application/pdf', $response->headers->get('Content-Type'));

        $this->actingAs(User::factory()->withRole(Permissions::ROLE_EMPLOYEE)->create());
        $this->put('/admin/pedidos/'.$order->reference, ['status' => 'paid', 'notify' => '0'])->assertSessionHasNoErrors();
        $this->assertSame('paid', $order->fresh()->payment_status);
        $this->get('/admin/pedidos/'.$order->reference.'/pdf')->assertOk()->assertHeader('Content-Type', 'application/pdf');
    }

    public function test_admin_configures_methods_with_rules(): void
    {
        $owner = User::factory()->withRole(Permissions::ROLE_ADMIN)->create();
        $this->actingAs($owner);
        $this->get('/admin/pagos')->assertOk()->assertSee('SINPE Móvil')->assertSee('Sin conectar');

        // Sin instrucciones no se activa la transferencia.
        $this->put('/admin/pagos', ['methods' => ['bank_transfer' => ['enabled' => '1']]])
            ->assertSessionHasErrors('methods.bank_transfer.instructions');

        // Una pasarela sin conectar no se activa.
        $this->put('/admin/pagos', ['methods' => ['paypal' => ['enabled' => '1']]])
            ->assertSessionHasErrors('methods.paypal.enabled');

        $this->put('/admin/pagos', ['methods' => [
            'bank_transfer' => ['enabled' => '1', 'countries' => ['NI'], 'instructions' => ['es' => 'BAC 123', 'en' => '']],
            'cash_on_delivery' => ['enabled' => '0'],
        ]])->assertSessionHasNoErrors();

        $settings = app(Settings::class);
        $this->assertTrue($settings->get('payments.bank_transfer.enabled'));
        $this->assertSame(['NI'], $settings->get('payments.bank_transfer.countries'));
        $this->assertSame(['es' => 'BAC 123'], $settings->get('payments.bank_transfer.instructions'));
        $this->assertFalse($settings->get('payments.cash_on_delivery.enabled'));

        // Los datos de la cuenta no quedan en el registro de actividad.
        $this->assertDatabaseMissing('activity_logs', ['properties' => json_encode(['es' => 'BAC 123'])]);
        $this->get('/admin/actividad')->assertDontSee('BAC 123');
    }

    public function test_editor_cannot_configure_payments_or_review_proofs(): void
    {
        $this->actingAs(User::factory()->withRole(Permissions::ROLE_EDITOR)->create());
        $this->get('/admin/pagos')->assertForbidden();
        $this->put('/admin/pagos', [])->assertForbidden();
    }
}
