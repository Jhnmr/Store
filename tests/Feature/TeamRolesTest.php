<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\OvertimeEntry;
use App\Models\Product;
use App\Models\User;
use App\Notifications\DeliveryAssigned;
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

/** Etapa 5: contador, agente de inventario, transportista y horas extra. */
class TeamRolesTest extends TestCase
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
        $this->admin = User::factory()->withRole(Permissions::ROLE_ADMIN)->create();
    }

    private function order(array $attributes = []): Order
    {
        static $n = 0;
        $n++;
        $order = Order::query()->create($attributes + [
            'reference' => 'PED-ROL'.$n, 'status' => 'paid', 'payment_status' => 'paid', 'payment_label' => 'Transferencia',
            'name' => 'Ana Cliente', 'email' => "c{$n}@example.com", 'phone' => '+505 8888 1234', 'locale' => 'es', 'country_code' => 'NI',
            'currency_code' => 'USD', 'exchange_rate' => 1, 'shipping_method' => 'zone-1', 'shipping_label' => 'Envío Managua',
            'region_name' => 'Managua', 'city' => 'Managua', 'address' => 'Del parque 2c al sur',
            'subtotal' => 40, 'discount_amount' => 0, 'shipping_cost' => 0, 'tax_rate' => 0, 'tax_amount' => 0, 'tax_included' => false,
            'total' => 40, 'weight_grams' => 0,
        ]);
        $order->items()->create(['name' => 'Camisa', 'sku' => 'CAM-1', 'unit_price' => 40, 'quantity' => 1, 'line_total' => 40, 'weight_grams' => 0]);

        return $order;
    }

    public function test_new_roles_are_seeded_with_their_permissions(): void
    {
        $accountant = User::factory()->withRole(Permissions::ROLE_ACCOUNTANT)->create();
        $this->assertTrue($accountant->can(Permissions::FINANCE_VIEW));
        $this->assertTrue($accountant->can(Permissions::VIEW_ORDERS));
        $this->assertFalse($accountant->can(Permissions::ORDERS_MANAGE));

        $agent = User::factory()->withRole(Permissions::ROLE_STOCK_AGENT)->create();
        $this->assertTrue($agent->can(Permissions::MANAGE_INVENTORY));
        $this->assertFalse($agent->can(Permissions::CATALOG_MANAGE));

        $courier = User::factory()->withRole(Permissions::ROLE_COURIER)->create();
        $this->assertTrue($courier->can(Permissions::DELIVERIES_MANAGE));
        $this->assertTrue($courier->can(Permissions::OVERTIME_LOG));
        $this->assertFalse($courier->can(Permissions::VIEW_ORDERS));
    }

    public function test_accountant_sees_orders_and_reports_but_cannot_change_them(): void
    {
        $order = $this->order();
        $this->actingAs(User::factory()->withRole(Permissions::ROLE_ACCOUNTANT)->create());

        $this->get('/admin')->assertOk()->assertSee(route('admin.reports.index'), false)->assertDontSee(route('admin.products.index'), false);
        $this->get('/admin/reportes')->assertOk();
        $this->get('/admin/reportes/excel')->assertOk();
        $this->get('/admin/pedidos')->assertOk()->assertSee($order->reference);
        $this->get(route('admin.orders.show', $order))->assertOk()
            ->assertSee('Tu rol puede ver este pedido, pero no cambiarlo.')
            ->assertDontSee('action="'.route('admin.orders.update', $order).'"', false);
        $this->get(route('admin.orders.receipt', $order))->assertOk();

        $this->put(route('admin.orders.update', $order), ['status' => 'cancelled'])->assertForbidden();
        $this->get('/admin/inventario')->assertForbidden();
        $this->assertSame('paid', $order->fresh()->status);
    }

    public function test_inventory_agent_adjusts_stock_without_editing_products(): void
    {
        $variant = Product::factory()->create()->variants()->first();
        $before = $variant->stock;
        $this->actingAs(User::factory()->withRole(Permissions::ROLE_STOCK_AGENT)->create());

        $this->get('/admin/inventario')->assertOk();
        $this->get(route('admin.inventory.show', $variant))->assertOk()->assertDontSee(route('admin.products.edit', $variant->product), false);
        $this->post(route('admin.inventory.store', $variant), ['mode' => 'sumar', 'quantity' => 5, 'reason' => 'purchase'])->assertRedirect();
        $this->assertSame($before + 5, $variant->fresh()->stock);

        $this->get('/admin/productos')->assertForbidden();
        $this->get('/admin/pedidos')->assertForbidden();
    }

    public function test_admin_assigns_a_courier_who_gets_an_email(): void
    {
        $courier = User::factory()->withRole(Permissions::ROLE_COURIER)->create(['name' => 'Pedro Moto']);
        $order = $this->order();

        $this->actingAs($this->admin)->get(route('admin.orders.show', $order))->assertOk()->assertSee('Pedro Moto');
        $this->put(route('admin.orders.update', $order), ['courier_id' => $courier->id])->assertRedirect();

        $order->refresh();
        $this->assertSame($courier->id, $order->courier_id);
        $this->assertNotNull($order->courier_assigned_at);
        Notification::assertSentTo(new AnonymousNotifiable, DeliveryAssigned::class,
            fn ($notification, $channels, $notifiable) => $notifiable->routes['mail'] === $courier->email);

        // Una persona sin el permiso de entregas no se puede asignar.
        $customer = User::factory()->withRole(Permissions::ROLE_CUSTOMER)->create();
        $this->put(route('admin.orders.update', $order), ['courier_id' => $customer->id])->assertSessionHasErrors('courier_id');
        $this->assertSame($courier->id, $order->fresh()->courier_id);
    }

    public function test_courier_sees_only_their_deliveries_and_marks_them_delivered(): void
    {
        Storage::fake('local');
        $courier = User::factory()->withRole(Permissions::ROLE_COURIER)->create();
        $other = User::factory()->withRole(Permissions::ROLE_COURIER)->create();
        $mine = $this->order(['courier_id' => $courier->id, 'courier_assigned_at' => now(), 'payment_status' => 'unpaid', 'status' => 'preparing']);
        $theirs = $this->order(['courier_id' => $other->id, 'courier_assigned_at' => now()]);

        $this->actingAs($courier);
        $this->get('/admin')->assertOk()->assertSee(route('admin.deliveries.index'), false)->assertDontSee(route('admin.orders.index'), false);
        $this->get('/admin/entregas')->assertOk()->assertSee($mine->reference)->assertDontSee($theirs->reference);
        $this->get(route('admin.deliveries.show', $theirs))->assertNotFound();
        $this->get(route('admin.orders.show', $mine))->assertForbidden();

        $this->get(route('admin.deliveries.show', $mine))->assertOk()
            ->assertSee('https://www.google.com/maps/search/?api=1&amp;query=', false)
            ->assertSee('https://wa.me/50588881234', false)
            ->assertSee('Cobrar al entregar');

        $this->put(route('admin.deliveries.update', $mine), ['status' => 'shipped'])->assertRedirect(route('admin.deliveries.show', $mine));
        $this->assertSame('shipped', $mine->fresh()->status);

        $this->post(route('admin.deliveries.deliver', $mine), ['recipient_name' => 'Ana', 'collected' => '1', 'photo' => UploadedFile::fake()->image('paquete.jpg')])
            ->assertRedirect(route('admin.deliveries.index'));
        $mine->refresh();
        $this->assertSame('delivered', $mine->status);
        $this->assertSame('paid', $mine->payment_status);
        $this->assertSame($courier->id, $mine->statusChanges()->latest('id')->first()->user_id);
        Notification::assertSentTimes(OrderStatusChanged::class, 2);

        $this->put(route('admin.deliveries.update', $theirs), ['status' => 'shipped'])->assertNotFound();
        $this->put(route('admin.deliveries.update', $mine), ['status' => 'shipped'])->assertSessionHasErrors('status');
    }

    public function test_staff_log_overtime_and_a_manager_approves_it(): void
    {
        $this->travelTo(now()->setDate(2026, 12, 15)->setTime(12, 0));
        $employee = User::factory()->withRole(Permissions::ROLE_EMPLOYEE)->create(['name' => 'Luisa']);

        $this->actingAs($employee)->get('/admin/horas-extra')->assertOk()->assertSee('Registrar horas extra');
        $this->post('/admin/horas-extra', ['worked_on' => '2026-12-13', 'hours' => '2.5', 'reason' => 'Inventario de fin de mes'])->assertRedirect();
        $this->post('/admin/horas-extra', ['worked_on' => '2026-12-20', 'hours' => '1', 'reason' => 'Futuro'])->assertSessionHasErrors('worked_on');
        $this->post('/admin/horas-extra', ['worked_on' => '2026-12-14', 'hours' => '1.1', 'reason' => 'Raro'])->assertSessionHasErrors('hours');
        $entry = OvertimeEntry::query()->sole();
        $this->assertSame('pending', $entry->status);

        // El empleado no aprueba horas.
        $this->get('/admin/horas-extra-equipo')->assertForbidden();
        $this->put(route('admin.overtime-review.update', $entry), ['decision' => 'approved'])->assertForbidden();

        // Un encargado con permiso no puede aprobar las suyas, pero sí las de otros.
        $manager = User::factory()->withRole(Permissions::ROLE_EMPLOYEE)->create();
        $manager->givePermissionTo(Permissions::OVERTIME_APPROVE);
        $own = OvertimeEntry::query()->create(['user_id' => $manager->id, 'worked_on' => '2026-12-12', 'hours' => 1, 'reason' => 'Propias']);

        $this->actingAs($manager)->get('/admin/horas-extra-equipo?mes=2026-12')->assertOk()->assertSee('Luisa')->assertSee('Inventario de fin de mes');
        $this->put(route('admin.overtime-review.update', $own), ['decision' => 'approved'])->assertSessionHasErrors('decision');
        $this->put(route('admin.overtime-review.update', $entry), ['decision' => 'rejected'])->assertSessionHasErrors('review_note');
        $this->put(route('admin.overtime-review.update', $entry), ['decision' => 'approved'])->assertRedirect();
        $this->assertSame('approved', $entry->fresh()->status);
        $this->assertSame($manager->id, $entry->fresh()->reviewed_by);

        $this->get('/admin/horas-extra-equipo/excel?mes=2026-12')->assertOk()
            ->assertHeader('content-disposition', 'attachment; filename=horas-extra-2026-12.xlsx');

        // Ya revisadas no se pueden borrar.
        $this->actingAs($employee)->delete(route('admin.overtime.destroy', $entry))->assertSessionHasErrors('entry');
        $this->actingAs($manager)->delete(route('admin.overtime.destroy', $entry))->assertNotFound();
    }

    public function test_guides_cover_deliveries_and_overtime(): void
    {
        $this->actingAs($this->admin);
        $this->get('/admin/ayuda/entregas')->assertOk()->assertSee('Abrir en el mapa');
        $this->get('/admin/ayuda/horas-extra')->assertOk();
        $this->get('/admin/entregas')->assertOk()->assertSee(route('admin.help.show', 'entregas'), false);
    }
}
