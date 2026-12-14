<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Product;
use App\Models\QuoteRequest;
use App\Notifications\BookingReceived;
use App\Notifications\BookingStatusChanged;
use App\Notifications\QuoteRequestReceived;
use App\Notifications\StaffAlert;
use App\Services\Catalog\ImageUploader;
use App\Services\Services\BookingAvailability;
use App\Services\Services\BookingService;
use App\Services\Services\SlotUnavailableException;
use App\Support\ActivityLogger;
use App\Support\Notifier;
use App\Support\Reference;
use App\Support\Settings;
use App\Support\StoreContext;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** Solicitudes de cotización y reservas de servicios desde la tienda. */
class ServiceRequestController extends Controller
{
    public function quoteForm(Request $request, ?Product $product = null): View
    {
        abort_if($product !== null && ! $this->isPublic($product, 'quote'), 404);

        return view('services.quote', [
            'product' => $product,
            'services' => $product ? collect() : $this->quotableServices(),
            'user' => $request->user(),
            'maxPhotos' => QuoteRequest::MAX_PHOTOS,
        ]);
    }

    public function quoteStore(Request $request, StoreContext $context, ImageUploader $images, Notifier $notifier, ActivityLogger $logger): RedirectResponse
    {
        $this->rejectBots($request);

        $data = $request->validate([
            'product_id' => ['nullable', 'integer', Rule::in($this->quotableServices()->pluck('id')->all())],
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:150'],
            'phone' => ['nullable', 'string', 'max:30'],
            'location' => ['nullable', 'string', 'max:255'],
            'details' => ['required', 'string', 'min:10', 'max:5000'],
            'preferred_date' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:today'],
            'photos' => ['nullable', 'array', 'max:'.QuoteRequest::MAX_PHOTOS],
            'photos.*' => ['image', 'mimes:png,jpg,jpeg,webp', 'max:5120'],
        ]);

        // Las fotos se guardan en el disco privado: solo el personal las puede ver.
        $photos = [];
        foreach ($request->file('photos', []) as $file) {
            $photos[] = $images->store($file, 'quotes', 1600, 'local');
        }

        $quote = QuoteRequest::query()->create([
            ...collect($data)->except('photos')->all(),
            'reference' => Reference::unique('COT', QuoteRequest::class),
            'user_id' => $request->user()?->id,
            'locale' => app()->getLocale(),
            'country_code' => $context->country()?->code,
            'photos' => $photos ?: null,
            'status' => 'new',
        ]);

        $logger->log('quote.requested', "Solicitud de cotización {$quote->reference}", $quote);
        $notifier->customer($quote->email, $quote->locale, new QuoteRequestReceived($quote));
        $notifier->staff(new StaffAlert(
            __('Nueva solicitud de cotización :reference', ['reference' => $quote->reference]),
            [$quote->name.' · '.$quote->email, $quote->product?->translate('name') ?? __('Sin servicio específico')],
            route('admin.quotes.show', $quote),
        ));

        return to_route('services.thanks')->with('submitted', ['type' => 'quote', 'reference' => $quote->reference]);
    }

    public function bookingForm(Request $request, Product $product, BookingAvailability $availability): View
    {
        abort_unless($this->isPublic($product, 'booking'), 404);

        $days = $availability->openDays();
        $date = $request->query('fecha');
        if (! is_string($date) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            $date = null;
        }

        // Sin fecha elegida se muestra el primer día con turnos libres.
        if ($date === null) {
            foreach ($days as $day) {
                if ($availability->slots($product, $day->format('Y-m-d')) !== []) {
                    $date = $day->format('Y-m-d');
                    break;
                }
            }
        }

        return view('services.booking', [
            'product' => $product,
            'days' => $days,
            'date' => $date,
            'slots' => $date ? $availability->slots($product, $date) : [],
            'timezone' => $availability->timezone(),
            'user' => $request->user(),
        ]);
    }

    public function bookingStore(Request $request, Product $product, BookingAvailability $availability, BookingService $bookings, Notifier $notifier, ActivityLogger $logger): RedirectResponse
    {
        abort_unless($this->isPublic($product, 'booking'), 404);
        $this->rejectBots($request);

        $data = $request->validate([
            'date' => ['required', 'date_format:Y-m-d'],
            'time' => ['required', 'date_format:H:i'],
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:150'],
            'phone' => ['required', 'string', 'max:30'],
            'location' => ['nullable', 'string', 'max:255'],
            'customer_note' => ['nullable', 'string', 'max:2000'],
        ]);

        $start = CarbonImmutable::createFromFormat('!Y-m-d H:i', $data['date'].' '.$data['time'], $availability->timezone());

        try {
            $booking = $bookings->book($product, $start, [
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone'],
                'location' => $data['location'] ?? null,
                'customer_note' => $data['customer_note'] ?? null,
                'locale' => app()->getLocale(),
            ], $request->user());
        } catch (SlotUnavailableException) {
            return to_route('services.booking', ['product' => $product, 'fecha' => $data['date']])
                ->withErrors(['time' => __('Ese horario ya no está disponible. Elige otro.')])
                ->withInput();
        }

        $logger->log('booking.requested', "Reserva {$booking->reference}", $booking);
        $notifier->customer($booking->email, $booking->locale, new BookingReceived($booking));
        $notifier->staff(new StaffAlert(
            __('Nueva reserva :reference', ['reference' => $booking->reference]),
            [$booking->name.' · '.$booking->phone, BookingStatusChanged::summary($booking)],
            route('admin.bookings.show', $booking),
        ));

        return to_route('services.thanks')->with('submitted', ['type' => 'booking', 'reference' => $booking->reference]);
    }

    public function thanks(): View|RedirectResponse
    {
        $submitted = session('submitted');
        if (! is_array($submitted)) {
            return to_route('home');
        }

        return view('services.thanks', ['submitted' => $submitted]);
    }

    /** Los clientes que inician sesión pueden cancelar su propia reserva mientras falte tiempo. */
    public function cancelBooking(Request $request, Booking $booking, BookingAvailability $availability, Notifier $notifier, ActivityLogger $logger): RedirectResponse
    {
        abort_unless($booking->user_id !== null && $booking->user_id === $request->user()->id, 403);

        if (! $this->customerCanCancel($booking, $availability)) {
            return back()->withErrors(['booking' => __('Esta reserva ya no se puede cancelar en línea. Contáctanos.')]);
        }

        $booking->update(['status' => 'cancelled']);
        $logger->log('booking.cancelled_by_customer', "Reserva {$booking->reference} cancelada por el cliente", $booking);
        $notifier->staff(new StaffAlert(
            __('El cliente canceló la reserva :reference', ['reference' => $booking->reference]),
            [BookingStatusChanged::summary($booking)],
            route('admin.bookings.show', $booking),
        ));

        return back()->with('status', __('Reserva cancelada.'));
    }

    public static function customerCanCancel(Booking $booking, BookingAvailability $availability): bool
    {
        $notice = (int) app(Settings::class)->get('bookings.min_notice_hours', 24);

        return in_array($booking->status, Booking::BLOCKING_STATUSES, true)
            && $booking->starts_at->gt($availability->now()->addHours($notice));
    }

    private function isPublic(Product $product, string $mode): bool
    {
        if (! $product->active || ! $product->category?->active) {
            return false;
        }

        return $mode === 'quote' ? $product->acceptsQuotes() : $product->acceptsBookings();
    }

    /** @return Collection<int, Product> */
    private function quotableServices()
    {
        return Product::query()->visible()->where('type', Product::TYPE_SERVICE)->get()
            ->filter(fn (Product $product) => $product->acceptsQuotes())->values();
    }

    /** Campo oculto que las personas no ven: si viene lleno, es un robot. */
    private function rejectBots(Request $request): void
    {
        if (filled($request->input('website'))) {
            throw ValidationException::withMessages(['name' => __('No pudimos enviar el formulario. Inténtalo de nuevo.')]);
        }
    }
}
