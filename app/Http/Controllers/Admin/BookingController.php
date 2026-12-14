<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Notifications\BookingStatusChanged;
use App\Services\Services\BookingAvailability;
use App\Support\ActivityLogger;
use App\Support\Notifier;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class BookingController extends Controller
{
    public function index(Request $request, BookingAvailability $availability): View
    {
        $status = array_key_exists((string) $request->query('estado'), Booking::STATUSES) ? $request->query('estado') : null;
        $timezone = $availability->timezone();
        $view = $request->query('ver') === 'todas' ? 'todas' : 'proximas';

        $bookings = Booking::query()
            ->with('product')
            ->when($status, fn ($query) => $query->where('status', $status))
            ->when($view === 'proximas', fn ($query) => $query
                ->where('starts_at', '>=', CarbonImmutable::now($timezone)->startOfDay()->utc())
                ->orderBy('starts_at'))
            ->when($view === 'todas', fn ($query) => $query->orderByDesc('starts_at'))
            ->paginate(30)
            ->withQueryString();

        return view('admin.bookings.index', [
            'bookings' => $bookings,
            'status' => $status,
            'view' => $view,
            'statuses' => Booking::STATUSES,
            'timezone' => $timezone,
        ]);
    }

    public function show(Booking $booking): View
    {
        return view('admin.bookings.show', [
            'booking' => $booking->load(['product', 'user']),
            'statuses' => Booking::STATUSES,
        ]);
    }

    public function update(Request $request, Booking $booking, Notifier $notifier, ActivityLogger $logger): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(array_keys(Booking::STATUSES))],
            'admin_note' => ['nullable', 'string', 'max:2000'],
        ]);

        $oldStatus = $booking->status;
        $booking->update($data);

        $logger->log('booking.updated', "Reserva {$booking->reference} actualizada", $booking, [
            'status' => ['old' => $oldStatus, 'new' => $booking->status],
        ]);

        if ($oldStatus !== $booking->status && $request->boolean('notify', true)) {
            $notifier->customer($booking->email, $booking->locale, new BookingStatusChanged($booking));
        }

        return to_route('admin.bookings.show', $booking)->with('status', __('Cambios guardados.'));
    }
}
