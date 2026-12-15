<?php

namespace Tests\Feature;

use App\Models\BlockedDate;
use App\Models\BusinessHour;
use App\Models\Location;
use App\Models\Order;
use App\Models\User;
use App\Notifications\OrderPlaced;
use App\Services\Schedule\WorkCalendar;
use App\Support\Permissions;
use App\Support\Settings;
use Carbon\CarbonImmutable;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Etapa 6: sucursales, días no laborables y vacaciones. */
class LocationsAndCalendarTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->withoutVite();
        Storage::fake('public');
        $this->admin = User::factory()->withRole(Permissions::ROLE_ADMIN)->create();

        // Sábado 19 de diciembre de 2026 al mediodía en Managua; se trabaja de lunes a viernes.
        $this->travelTo(CarbonImmutable::parse('2026-12-19 12:00', 'America/Managua'));
        foreach ([1, 2, 3, 4, 5] as $weekday) {
            BusinessHour::query()->create(['weekday' => $weekday, 'opens_at' => '08:00', 'closes_at' => '17:00']);
        }
    }

    private function fresh(): WorkCalendar
    {
        app()->forgetScopedInstances();

        return app(WorkCalendar::class);
    }

    public function test_store_says_when_orders_will_be_reviewed_on_a_day_off(): void
    {
        $this->get('/')->assertOk()->assertSee('Hoy no trabajamos. Puedes comprar igual: revisaremos tu pedido el lunes 21/12.');

        // Con vacaciones el lunes y martes, el aviso salta al miércoles y muestra el motivo de hoy.
        BlockedDate::query()->create(['date' => '2026-12-19', 'reason' => 'Vacaciones']);
        BlockedDate::query()->create(['date' => '2026-12-21', 'reason' => 'Vacaciones']);
        BlockedDate::query()->create(['date' => '2026-12-22', 'reason' => 'Vacaciones']);
        $this->assertSame('Hoy no trabajamos (Vacaciones). Puedes comprar igual: revisaremos tu pedido el miércoles 23/12.', $this->fresh()->closedMessage());

        // En inglés el día va con mayúscula.
        app()->setLocale('en');
        $this->assertSame("We're closed today; we'll review your order on Wednesday 23/12.", $this->fresh()->afterOrderMessage());
        app()->setLocale('es');

        // Un día de trabajo no hay aviso; y se puede apagar.
        $this->travelTo(CarbonImmutable::parse('2026-12-23 09:00', 'America/Managua'));
        $this->assertNull($this->fresh()->closedMessage());
        $this->travelTo(CarbonImmutable::parse('2026-12-20 09:00', 'America/Managua'));
        app(Settings::class)->set('schedule.closed_notice', false);
        $this->get('/')->assertOk()->assertDontSee('Hoy no trabajamos');
    }

    public function test_without_any_hours_every_day_is_a_working_day(): void
    {
        BusinessHour::query()->delete();
        $this->assertNull($this->fresh()->closedMessage());
    }

    public function test_order_email_mentions_the_review_day(): void
    {
        $order = Order::query()->create([
            'reference' => 'PED-CAL1', 'status' => 'pending', 'payment_status' => 'unpaid', 'name' => 'Ana', 'email' => 'ana@example.com',
            'phone' => '8888', 'locale' => 'es', 'country_code' => 'NI', 'currency_code' => 'USD', 'exchange_rate' => 1,
            'shipping_method' => 'pickup', 'shipping_label' => 'Retiro', 'subtotal' => 10, 'discount_amount' => 0, 'shipping_cost' => 0,
            'tax_rate' => 0, 'tax_amount' => 0, 'tax_included' => false, 'total' => 10, 'weight_grams' => 0,
        ]);
        $mail = (new OrderPlaced($order))->toMail(new AnonymousNotifiable);
        $this->assertContains('Hoy no trabajamos; revisaremos tu pedido el lunes 21/12.', $mail->introLines);
    }

    public function test_vacations_are_blocked_as_a_range_and_removed_together(): void
    {
        $this->actingAs($this->admin);
        BlockedDate::query()->create(['date' => '2026-12-26', 'reason' => 'Ya estaba']);

        $this->post(route('admin.schedule.block'), ['date' => '2026-12-24', 'until' => '2026-12-31', 'reason' => 'Vacaciones'])
            ->assertRedirect(route('admin.schedule.edit'))->assertSessionHas('status', '7 días bloqueados.');
        $this->assertSame(8, BlockedDate::query()->count());
        $this->assertSame('Ya estaba', BlockedDate::query()->whereDate('date', '2026-12-26')->value('reason'));

        $this->get(route('admin.schedule.edit'))->assertOk()->assertSee('24/12/2026 al 25/12/2026')->assertSee('27/12/2026 al 31/12/2026');

        $this->post(route('admin.schedule.block'), ['date' => '2026-12-24', 'until' => '2026-12-20'])->assertSessionHasErrors('until');
        $this->post(route('admin.schedule.block'), ['date' => '2027-01-01', 'until' => '2027-06-01'])->assertSessionHasErrors('until');
        $this->post(route('admin.schedule.block'), ['date' => '2026-12-24'])->assertSessionHasErrors('date');

        $this->delete(route('admin.schedule.unblock-range'), ['from' => '2026-12-27', 'to' => '2026-12-31'])->assertRedirect();
        $this->assertSame(3, BlockedDate::query()->count());
    }

    public function test_admin_manages_locations_with_photos_and_maps_link(): void
    {
        $this->actingAs($this->admin);
        $this->get(route('admin.locations.index'))->assertOk()->assertSee('Aún no hay sucursales');

        $this->post(route('admin.locations.store'), [
            'name' => 'Sucursal Centro', 'address' => 'Del parque 1c al sur', 'city' => 'Managua',
            'map_url' => 'https://evil.example.com/maps', 'active' => '1',
        ])->assertSessionHasErrors('map_url');

        $this->post(route('admin.locations.store'), [
            'name' => 'Sucursal Centro', 'address' => 'Del parque 1c al sur', 'city' => 'Managua', 'whatsapp' => '+505 8888 1234',
            'map_url' => 'https://maps.app.goo.gl/abc123', 'hours' => ['es' => 'Lunes a viernes 8:00-17:00'], 'active' => '1',
            'photos' => [UploadedFile::fake()->image('fachada.jpg', 2400, 1600), UploadedFile::fake()->image('dentro.png', 800, 600)],
        ])->assertRedirect(route('admin.locations.index'));

        $location = Location::query()->sole();
        $this->assertCount(2, $location->photos);
        Storage::disk('public')->assertExists($location->photos[0]);
        $this->assertStringEndsWith('.webp', $location->photos[0]);

        // Quitar una foto y no pasarse del máximo.
        $this->put(route('admin.locations.update', $location), [
            'name' => 'Sucursal Centro', 'address' => 'Del parque 1c al sur', 'active' => '1', 'remove_photos' => [$location->photos[0]],
        ])->assertRedirect();
        $removed = $location->photos[0];
        $location->refresh();
        $this->assertCount(1, $location->photos);
        Storage::disk('public')->assertMissing($removed);

        $this->put(route('admin.locations.update', $location), [
            'name' => 'Sucursal Centro', 'address' => 'Del parque 1c al sur', 'active' => '1',
            'photos' => array_map(fn ($i) => UploadedFile::fake()->image("f{$i}.jpg"), range(1, 6)),
        ])->assertSessionHasErrors('photos');

        // Sin permiso de ajustes no se entra.
        $this->actingAs(User::factory()->withRole(Permissions::ROLE_EMPLOYEE)->create())->get(route('admin.locations.index'))->assertForbidden();
    }

    public function test_public_page_lists_active_locations_with_directions_and_whatsapp(): void
    {
        $this->get('/sucursales')->assertNotFound();
        $this->get('/')->assertDontSee(route('locations.index'), false);

        Location::query()->create(['name' => 'Sucursal Centro', 'address' => 'Del parque 1c al sur', 'city' => 'Managua', 'whatsapp' => '+505 8888 1234',
            'hours' => ['es' => 'Lunes a viernes', 'en' => 'Monday to Friday'], 'active' => true]);
        Location::query()->create(['name' => 'Bodega', 'address' => 'Km 5', 'active' => false]);

        $this->get('/')->assertSee(route('locations.index'), false);
        $this->get('/sucursales')->assertOk()
            ->assertSee('Sucursal Centro')->assertDontSee('Bodega')
            ->assertSee('Lunes a viernes')
            ->assertSee('https://www.google.com/maps/search/?api=1&amp;query=Sucursal%20Centro%2C%20Del%20parque%201c%20al%20sur%2C%20Managua', false)
            ->assertSee('https://wa.me/50588881234?text=', false);
    }

    public function test_only_google_maps_links_are_accepted(): void
    {
        foreach (['https://maps.app.goo.gl/x', 'https://goo.gl/maps/x', 'https://www.google.com/maps/place/x', 'https://google.com.ni/maps/x', 'https://maps.google.com/?q=x'] as $url) {
            $this->assertTrue(Location::isMapUrl($url), $url);
        }
        foreach (['http://maps.app.goo.gl/x', 'https://www.google.com/search?q=x', 'https://google.com.evil.io/maps', 'javascript:alert(1)', 'https://goo.gl/abc'] as $url) {
            $this->assertFalse(Location::isMapUrl($url), $url);
        }
    }
}
