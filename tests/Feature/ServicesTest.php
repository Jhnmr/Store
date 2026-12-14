<?php

namespace Tests\Feature;

use App\Models\BlockedDate;
use App\Models\Booking;
use App\Models\BusinessHour;
use App\Models\Product;
use App\Models\QuoteRequest;
use App\Models\User;
use App\Notifications\BookingReceived;
use App\Notifications\BookingStatusChanged;
use App\Notifications\QuoteAnswered;
use App\Notifications\QuoteRequestReceived;
use App\Notifications\StaffAlert;
use App\Services\Services\BookingAvailability;
use App\Support\Permissions;
use App\Support\Settings;
use Carbon\CarbonImmutable;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ServicesTest extends TestCase
{
    use RefreshDatabase;

    private Product $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->withoutVite();
        Notification::fake();
        Storage::fake('local');

        // Lunes 4 de enero de 2027, 10:00 en Managua (UTC-6).
        $this->travelTo(CarbonImmutable::parse('2027-01-04 10:00', 'America/Managua'));

        foreach ([1, 2, 3, 4, 5] as $weekday) {
            BusinessHour::query()->create(['weekday' => $weekday, 'opens_at' => '08:00', 'closes_at' => '12:00']);
        }

        app(Settings::class)->set('contact.email', 'tienda@example.com');

        $this->service = Product::factory()->create([
            'type' => Product::TYPE_SERVICE,
            'service_mode' => 'both',
            'duration_minutes' => 60,
            'track_inventory' => false,
            'price' => 25,
            'name' => ['es' => 'Repello de pared', 'en' => 'Wall plastering'],
        ]);
    }

    private function slots(string $date): array
    {
        return array_map(fn ($slot) => $slot->format('H:i'), app(BookingAvailability::class)->slots($this->service, $date));
    }

    public function test_slots_follow_business_hours_and_minimum_notice(): void
    {
        // Lunes: menos de 24 h de anticipación.
        $this->assertSame([], $this->slots('2027-01-04'));
        // Martes: desde las 10:00 (24 h después de ahora); el último turno termina a las 12:00.
        $this->assertSame(['10:00', '10:30', '11:00'], $this->slots('2027-01-05'));
        // Miércoles completo.
        $this->assertSame(['08:00', '08:30', '09:00', '09:30', '10:00', '10:30', '11:00'], $this->slots('2027-01-06'));
        // Sábado cerrado, fecha inválida y fuera del límite de días.
        $this->assertSame([], $this->slots('2027-01-09'));
        $this->assertSame([], $this->slots('2027-02-30'));
        $this->assertSame([], $this->slots('2027-06-01'));
    }

    public function test_blocked_dates_and_taken_slots_are_not_offered(): void
    {
        BlockedDate::query()->create(['date' => '2027-01-06', 'reason' => 'Feriado']);
        $this->assertSame([], $this->slots('2027-01-06'));

        Booking::query()->create([
            'reference' => 'RES-TEST01', 'product_id' => $this->service->id, 'name' => 'A', 'email' => 'a@example.com',
            'locale' => 'es', 'price' => 25, 'status' => 'confirmed',
            'starts_at' => CarbonImmutable::parse('2027-01-07 09:00', 'America/Managua')->utc(),
            'ends_at' => CarbonImmutable::parse('2027-01-07 10:00', 'America/Managua')->utc(),
        ]);
        // Con capacidad 1, se quitan los turnos que se cruzan con 9:00-10:00.
        $this->assertSame(['08:00', '10:00', '10:30', '11:00'], $this->slots('2027-01-07'));

        app(Settings::class)->set('bookings.capacity', 2);
        $this->assertContains('09:00', $this->slots('2027-01-07'));
    }

    public function test_guest_can_book_and_everyone_is_notified(): void
    {
        $this->post('/reservar/'.$this->service->slug, [
            'date' => '2027-01-06', 'time' => '09:00', 'name' => 'Ana Pérez', 'email' => 'ana@example.com', 'phone' => '8888 8888',
        ])->assertRedirect('/solicitud-enviada');

        $booking = Booking::query()->sole();
        $this->assertSame('pending', $booking->status);
        $this->assertSame('2027-01-06 15:00:00', $booking->starts_at->utc()->format('Y-m-d H:i:s'));
        $this->assertSame('10:00', $booking->localEnd()->format('H:i'));
        $this->assertSame('25.00', $booking->price);
        $this->assertMatchesRegularExpression('/^RES-[A-Z2-9]{6}$/', $booking->reference);

        Notification::assertSentTo(new AnonymousNotifiable, BookingReceived::class,
            fn ($notification, $channels, $notifiable) => $notifiable->routes['mail'] === 'ana@example.com');
        Notification::assertSentTo(new AnonymousNotifiable, StaffAlert::class,
            fn ($notification, $channels, $notifiable) => $notifiable->routes['mail'] === 'tienda@example.com');

        $this->get('/solicitud-enviada')->assertSee($booking->reference);

        // El mismo turno ya no está libre.
        $this->post('/reservar/'.$this->service->slug, [
            'date' => '2027-01-06', 'time' => '09:00', 'name' => 'Otro', 'email' => 'otro@example.com', 'phone' => '7777',
        ])->assertSessionHasErrors('time');
        $this->assertSame(1, Booking::query()->count());
    }

    public function test_booking_outside_offered_slots_is_rejected(): void
    {
        foreach (['13:00', '09:10', '07:30'] as $time) {
            $this->post('/reservar/'.$this->service->slug, [
                'date' => '2027-01-06', 'time' => $time, 'name' => 'Ana', 'email' => 'ana@example.com', 'phone' => '1',
            ])->assertSessionHasErrors('time');
        }
        $this->assertSame(0, Booking::query()->count());
    }

    public function test_booking_page_and_quote_only_services(): void
    {
        $this->get('/reservar/'.$this->service->slug)->assertOk()->assertSee('10:00');
        $this->get('/producto/'.$this->service->slug)->assertSee('Reservar fecha y hora')->assertSee('Solicitar cotización');

        $quoteOnly = Product::factory()->create(['type' => Product::TYPE_SERVICE, 'service_mode' => 'quote', 'track_inventory' => false]);
        $this->get('/reservar/'.$quoteOnly->slug)->assertNotFound();

        $physical = Product::factory()->create();
        $this->get('/reservar/'.$physical->slug)->assertNotFound();
        $this->get('/cotizar/'.$physical->slug)->assertNotFound();
    }

    public function test_guest_can_request_a_quote_with_private_photos(): void
    {
        $this->post('/cotizar', [
            'product_id' => $this->service->id,
            'name' => 'Luis', 'email' => 'luis@example.com',
            'details' => 'Repellar una pared de 4 x 3 metros en Managua.',
            'photos' => [UploadedFile::fake()->image('pared.jpg', 800, 600)],
        ])->assertRedirect('/solicitud-enviada');

        $quote = QuoteRequest::query()->sole();
        $this->assertSame('new', $quote->status);
        $this->assertSame('NI', $quote->country_code);
        $this->assertCount(1, $quote->photos);
        Storage::disk('local')->assertExists($quote->photos[0]);

        Notification::assertSentTo(new AnonymousNotifiable, QuoteRequestReceived::class);
        Notification::assertSentTo(new AnonymousNotifiable, StaffAlert::class);

        // Las fotos solo las ve el personal.
        $this->get('/admin/cotizaciones/'.$quote->id.'/fotos/0')->assertRedirect('/login');
        $customer = User::factory()->withRole(Permissions::ROLE_CUSTOMER)->create();
        $this->actingAs($customer)->get('/admin/cotizaciones/'.$quote->id.'/fotos/0')->assertForbidden();
        $employee = User::factory()->withRole(Permissions::ROLE_EMPLOYEE)->create();
        $this->actingAs($employee)->get('/admin/cotizaciones/'.$quote->id.'/fotos/0')->assertOk();
        $this->get('/admin/cotizaciones/'.$quote->id.'/fotos/5')->assertNotFound();
    }

    public function test_quote_form_rejects_bots_and_bad_files(): void
    {
        $this->post('/cotizar', ['name' => 'Bot', 'email' => 'bot@example.com', 'details' => 'Texto suficientemente largo', 'website' => 'http://spam'])
            ->assertSessionHasErrors('name');

        $this->post('/cotizar', ['name' => 'Ana', 'email' => 'ana@example.com', 'details' => 'Texto suficientemente largo',
            'photos' => [UploadedFile::fake()->create('virus.exe', 10)]])->assertSessionHasErrors('photos.0');

        $this->assertSame(0, QuoteRequest::query()->count());
    }

    public function test_staff_answers_a_quote_by_email(): void
    {
        $quote = QuoteRequest::query()->create([
            'reference' => 'COT-TEST01', 'name' => 'Luis', 'email' => 'luis@example.com', 'locale' => 'en',
            'country_code' => 'CR', 'details' => 'Pared', 'status' => 'new',
        ]);
        $employee = User::factory()->withRole(Permissions::ROLE_EMPLOYEE)->create();

        $this->actingAs($employee)->get('/admin/cotizaciones')->assertOk()->assertSee('COT-TEST01');
        $this->get('/admin/cotizaciones/'.$quote->id)->assertOk();

        $this->put('/admin/cotizaciones/'.$quote->id, ['status' => 'reviewing', 'send' => '1'])->assertSessionHasErrors('quoted_amount');

        $this->put('/admin/cotizaciones/'.$quote->id, ['status' => 'new', 'quoted_amount' => '150', 'quote_message' => 'Incluye materiales.', 'send' => '1'])
            ->assertRedirect();

        $quote->refresh();
        $this->assertSame('quoted', $quote->status);
        $this->assertNotNull($quote->quoted_at);

        Notification::assertSentTo(new AnonymousNotifiable, QuoteAnswered::class, function (QuoteAnswered $notification, $channels, $notifiable) {
            $mail = $notification->toMail($notifiable);

            // Se muestra en colones (país del cliente) con el equivalente en dólares, en su idioma.
            return $notification->locale === 'en' && str_contains(implode(' ', $mail->introLines), '₡ 75,000 · US$ 150.00');
        });
    }

    public function test_staff_confirms_a_booking_and_customer_is_told(): void
    {
        $booking = Booking::query()->create([
            'reference' => 'RES-TEST02', 'product_id' => $this->service->id, 'name' => 'Ana', 'email' => 'ana@example.com',
            'locale' => 'es', 'price' => 25, 'status' => 'pending',
            'starts_at' => CarbonImmutable::parse('2027-01-07 09:00', 'America/Managua')->utc(),
            'ends_at' => CarbonImmutable::parse('2027-01-07 10:00', 'America/Managua')->utc(),
        ]);
        $employee = User::factory()->withRole(Permissions::ROLE_EMPLOYEE)->create();

        $this->actingAs($employee)->get('/admin/reservas')->assertOk()->assertSee('07/01/2027 09:00');
        $this->put('/admin/reservas/'.$booking->id, ['status' => 'confirmed', 'notify' => '1'])->assertRedirect();

        $this->assertSame('confirmed', $booking->fresh()->status);
        Notification::assertSentTo(new AnonymousNotifiable, BookingStatusChanged::class);
    }

    public function test_schedule_can_be_edited_and_is_validated(): void
    {
        $employee = User::factory()->withRole(Permissions::ROLE_EMPLOYEE)->create();
        $this->actingAs($employee)->get('/admin/horario')->assertOk()->assertSee('08:00-12:00', false);

        $base = ['timezone' => 'America/Costa_Rica', 'slot_minutes' => 60, 'capacity' => 2, 'min_notice_hours' => 0, 'max_days_ahead' => 30];

        $this->put('/admin/horario', [...$base, 'hours' => [1 => '8-12']])->assertSessionHasErrors('hours.1');
        $this->put('/admin/horario', [...$base, 'hours' => [1 => '12:00-08:00']])->assertSessionHasErrors('hours.1');
        $this->put('/admin/horario', [...$base, 'hours' => [1 => '08:00-12:00, 11:00-13:00']])->assertSessionHasErrors('hours.1');

        $this->put('/admin/horario', [...$base, 'hours' => [1 => '13:00-17:00, 7:30-11:00', 6 => '08:00-12:00']])->assertSessionHasNoErrors();
        $this->assertSame(3, BusinessHour::query()->count());
        $this->assertSame('America/Costa_Rica', app(Settings::class)->get('bookings.timezone'));

        $this->post('/admin/horario/bloqueos', ['date' => '2027-01-20', 'reason' => 'Vacaciones'])->assertSessionHasNoErrors();
        $this->post('/admin/horario/bloqueos', ['date' => '2027-01-20'])->assertSessionHasErrors('date');
        $this->delete('/admin/horario/bloqueos/'.BlockedDate::query()->sole()->id)->assertRedirect();
        $this->assertSame(0, BlockedDate::query()->count());
    }

    public function test_editor_cannot_manage_services(): void
    {
        $editor = User::factory()->withRole(Permissions::ROLE_EDITOR)->create();
        $this->actingAs($editor)->get('/admin/cotizaciones')->assertForbidden();
        $this->actingAs($editor)->get('/admin/reservas')->assertForbidden();
        $this->actingAs($editor)->get('/admin/horario')->assertForbidden();
    }

    public function test_customer_sees_and_cancels_own_booking_only(): void
    {
        $customer = User::factory()->withRole(Permissions::ROLE_CUSTOMER)->create();
        $this->actingAs($customer)->post('/reservar/'.$this->service->slug, [
            'date' => '2027-01-08', 'time' => '08:00', 'name' => $customer->name, 'email' => $customer->email, 'phone' => '1234',
        ]);
        $booking = Booking::query()->sole();
        $this->assertSame($customer->id, $booking->user_id);

        $this->get('/cuenta')->assertSee($booking->reference)->assertSee('Cancelar');

        $other = User::factory()->withRole(Permissions::ROLE_CUSTOMER)->create();
        $this->actingAs($other)->post('/cuenta/reservas/'.$booking->id.'/cancelar')->assertForbidden();

        $this->actingAs($customer)->post('/cuenta/reservas/'.$booking->id.'/cancelar')->assertSessionHasNoErrors();
        $this->assertSame('cancelled', $booking->fresh()->status);
        // El turno vuelve a estar libre.
        $this->assertContains('08:00', $this->slots('2027-01-08'));
    }

    public function test_mail_failure_does_not_break_the_request(): void
    {
        Notification::shouldReceive('send')->andThrow(new \RuntimeException('SMTP caído'));

        $this->post('/cotizar', ['name' => 'Ana', 'email' => 'ana@example.com', 'details' => 'Texto suficientemente largo'])
            ->assertRedirect('/solicitud-enviada');
        $this->assertSame(1, QuoteRequest::query()->count());
    }
}
