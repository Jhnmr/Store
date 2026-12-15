<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\SupportTicket;
use App\Models\User;
use App\Notifications\SupportReplied;
use App\Notifications\SupportTicketUpdated;
use App\Services\Help\HelpCenter;
use App\Support\Permissions;
use App\Support\Settings;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/** Etapa 4: menús, salud de la cuenta, ayuda y soporte. */
class SellerPanelTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->withoutVite();
        Notification::fake();
        app(Settings::class)->set('contact.email', 'tienda@example.com');

        $this->admin = User::factory()->create();
        $this->admin->assignRole(Permissions::ROLE_ADMIN);
    }

    private function staff(string $role): User
    {
        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }

    public function test_store_menu_collapses_on_phones(): void
    {
        $this->get('/')->assertOk()
            ->assertSee('data-bs-target="#main-menu"', false)
            ->assertSee('id="main-menu"', false)
            ->assertSee(route('help.index'), false);
    }

    public function test_panel_menu_is_grouped_and_follows_permissions(): void
    {
        $this->actingAs($this->admin)->get('/admin')->assertOk()
            ->assertSeeInOrder(['Ventas', 'Pedidos', 'Catálogo', 'Productos', 'Clientes', 'Soporte', 'Mi tienda', 'Ajustes de la tienda', 'Ayuda'])
            ->assertSee('id="admin-menu"', false);

        // El editor no maneja pedidos ni soporte, así que no ve esas secciones.
        $this->actingAs($this->staff(Permissions::ROLE_EDITOR))->get('/admin')->assertOk()
            ->assertDontSee(route('admin.orders.index'), false)
            ->assertDontSee(route('admin.support.index'), false)
            ->assertSee(route('admin.help.index'), false);
    }

    public function test_account_health_flags_late_orders_and_shows_first_steps(): void
    {
        $page = $this->actingAs($this->admin)->get('/admin')->assertOk()
            ->assertSee('Salud de la cuenta')
            ->assertSee('Primeros pasos para dejar lista tu tienda')
            ->assertSee('Ponle nombre a tu tienda');
        $this->assertStringContainsString('Todo al día', $page->getContent());

        $order = Order::query()->create([
            'reference' => 'PED-LATE01', 'status' => 'paid', 'name' => 'Ana', 'email' => 'ana@example.com', 'phone' => '8888',
            'locale' => 'es', 'country_code' => 'NI', 'currency_code' => 'USD', 'exchange_rate' => 1, 'shipping_method' => 'pickup',
            'shipping_label' => 'Retiro', 'subtotal' => 20, 'shipping_cost' => 0, 'tax_rate' => 0, 'tax_amount' => 0,
            'tax_included' => false, 'total' => 20, 'weight_grams' => 0, 'payment_status' => 'paid',
        ]);
        Order::query()->whereKey($order->id)->update(['updated_at' => now()->subDays(3)]);

        $this->actingAs($this->admin)->get('/admin')->assertSee('1 pedido espera');

        app(Settings::class)->set('name', 'Zapatería Luna');
        $this->actingAs($this->admin)->get('/admin')->assertDontSee('<a href="'.route('admin.settings.edit').'">Ponle nombre', false);
    }

    public function test_help_button_and_guides(): void
    {
        $this->assertSame('pedidos', app(HelpCenter::class)->topicForRoute('admin.orders.show'));
        $this->assertNull(app(HelpCenter::class)->topicForRoute('home'));

        $this->actingAs($this->admin)->get('/admin/pedidos')->assertOk()
            ->assertSee('Ayuda sobre esta sección')->assertSee(route('admin.help.show', 'pedidos'), false);
        $this->actingAs($this->admin)->get('/admin/ayuda/pedidos')->assertOk()->assertSee('El camino de un pedido');
        $this->actingAs($this->admin)->get('/admin/ayuda/no-existe')->assertNotFound();
        $this->actingAs($this->admin)->get('/admin/ayuda/..%2F..%2Fenv')->assertNotFound();

        $this->get('/ayuda')->assertOk()->assertSee('Cómo comprar')->assertSee('Escribir a soporte');
        $this->get('/ayuda/como-comprar')->assertOk()->assertSee('Agregar al carrito');

        // En inglés se muestra la guía traducida.
        app()->setLocale('en');
        $this->assertSame('How to buy', app(HelpCenter::class)->guide('clientes', 'como-comprar')['title']);
    }

    public function test_guests_open_a_ticket_and_follow_it_with_their_private_link(): void
    {
        $this->post('/soporte', [
            'name' => 'Luis', 'email' => 'luis@example.com', 'category' => 'shipping',
            'subject' => 'No llegó mi pedido', 'body' => 'Hola, mi pedido no ha llegado todavía.',
        ])->assertRedirect();

        $ticket = SupportTicket::query()->sole();
        $this->assertSame('open', $ticket->status);
        $this->assertFalse($ticket->internal);
        Notification::assertSentTo(new AnonymousNotifiable, SupportTicketUpdated::class,
            fn ($notification, $channels, $notifiable) => $notifiable->routes['mail'] === 'tienda@example.com');

        // Sin la clave nadie más puede verla.
        $this->get('/soporte/'.$ticket->reference)->assertNotFound();
        $this->get('/soporte/'.$ticket->reference.'?clave=incorrecta')->assertNotFound();
        $this->get('/soporte/'.$ticket->reference.'?clave='.$ticket->access_token)->assertOk()->assertSee('No llegó mi pedido');

        // La tienda responde: el cliente recibe el correo y la solicitud queda "Respondida".
        $this->actingAs($this->admin)->post('/admin/soporte/'.$ticket->reference.'/responder', ['body' => 'Sale hoy en la tarde.'])
            ->assertRedirect('/admin/soporte/'.$ticket->reference);
        $this->assertSame('answered', $ticket->fresh()->status);
        Notification::assertSentTo(new AnonymousNotifiable, SupportReplied::class,
            fn ($notification, $channels, $notifiable) => $notifiable->routes['mail'] === 'luis@example.com');

        // El cliente contesta con su enlace y vuelve a esperar a la tienda.
        auth()->logout();
        $this->post('/soporte/'.$ticket->reference.'/responder?clave='.$ticket->access_token, ['body' => '¡Gracias!']);
        $this->assertSame('open', $ticket->fresh()->status);
        $this->assertSame(3, $ticket->messages()->count());
    }

    public function test_customers_see_their_tickets_and_staff_requests_are_internal(): void
    {
        $customer = User::factory()->create();
        $this->actingAs($customer)->post('/soporte', ['category' => 'account', 'subject' => 'Cambiar correo', 'body' => 'Quiero cambiar mi correo.']);
        $ticket = SupportTicket::query()->sole();
        $this->assertSame($customer->email, $ticket->email);

        $this->actingAs($customer)->get('/soporte/'.$ticket->reference)->assertOk();
        $this->actingAs($customer)->get('/cuenta')->assertSee('Cambiar correo');
        $this->actingAs(User::factory()->create())->get('/soporte/'.$ticket->reference)->assertNotFound();

        // El personal pide ayuda desde el panel: se marca como interna.
        $employee = $this->staff(Permissions::ROLE_EMPLOYEE);
        $this->actingAs($employee)->get('/admin/ayuda/pedir')->assertRedirect(route('support.create', ['tema' => 'panel']));
        $this->actingAs($employee)->post('/soporte', ['category' => 'panel', 'subject' => 'No sé crear cupones', 'body' => '¿Cómo creo un cupón?']);
        $this->assertTrue(SupportTicket::query()->where('subject', 'No sé crear cupones')->sole()->internal);

        // Los clientes no pueden elegir el tema del panel en el formulario.
        $this->actingAs($customer)->get('/soporte')->assertDontSee('value="panel"', false);
    }

    public function test_only_staff_with_permission_see_the_support_inbox(): void
    {
        $this->actingAs($this->staff(Permissions::ROLE_EDITOR))->get('/admin/soporte')->assertForbidden();
        $this->actingAs($this->staff(Permissions::ROLE_EMPLOYEE))->get('/admin/soporte')->assertOk()->assertSee('Por responder');
    }
}
