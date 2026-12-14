<?php

namespace App\Services\Services;

use App\Models\BlockedDate;
use App\Models\Booking;
use App\Models\BusinessHour;
use App\Models\Product;
use App\Support\Settings;
use Carbon\CarbonImmutable;

/**
 * Calcula los turnos libres de un servicio según el horario de atención, los días
 * bloqueados, la anticipación mínima y cuántas reservas se atienden a la vez.
 * Todo se calcula en la zona horaria de la tienda.
 */
class BookingAvailability
{
    public function __construct(private readonly Settings $settings) {}

    public function timezone(): string
    {
        return Booking::timezone();
    }

    public function now(): CarbonImmutable
    {
        return CarbonImmutable::now($this->timezone());
    }

    /** Primer día y último día en que se puede reservar. */
    public function window(): array
    {
        $today = $this->now()->startOfDay();

        return [$today, $today->addDays(max(1, (int) $this->settings->get('bookings.max_days_ahead', 60)))];
    }

    /**
     * Turnos libres de un día (horas de inicio en la zona de la tienda).
     *
     * @return list<CarbonImmutable>
     */
    public function slots(Product $product, string $date): array
    {
        if (! $product->acceptsBookings()) {
            return [];
        }

        try {
            $day = CarbonImmutable::createFromFormat('!Y-m-d', $date, $this->timezone());
        } catch (\Throwable) {
            return [];
        }
        if ($day === null || $day->format('Y-m-d') !== $date) {
            return [];
        }

        [$first, $last] = $this->window();
        if ($day->lt($first) || $day->gt($last) || BlockedDate::query()->whereDate('date', $date)->exists()) {
            return [];
        }

        $ranges = BusinessHour::query()->where('weekday', $day->dayOfWeek)->orderBy('opens_at')->get();
        if ($ranges->isEmpty()) {
            return [];
        }

        $duration = (int) $product->duration_minutes;
        $step = max(5, (int) $this->settings->get('bookings.slot_minutes', 30));
        $capacity = max(1, (int) $this->settings->get('bookings.capacity', 1));
        $earliest = $this->now()->addHours(max(0, (int) $this->settings->get('bookings.min_notice_hours', 24)));

        $taken = Booking::query()->blocking()
            ->overlapping($day, $day->addDay())
            ->get(['starts_at', 'ends_at']);

        $slots = [];
        foreach ($ranges as $range) {
            $start = $day->setTimeFromTimeString($range->opens_at);
            $close = $day->setTimeFromTimeString($range->closes_at);

            for ($slot = $start; $slot->addMinutes($duration)->lte($close); $slot = $slot->addMinutes($step)) {
                if ($slot->lt($earliest)) {
                    continue;
                }
                $end = $slot->addMinutes($duration);
                $overlaps = $taken->filter(fn (Booking $booking) => $booking->starts_at->lt($end) && $booking->ends_at->gt($slot))->count();
                if ($overlaps < $capacity) {
                    $slots[$slot->format('H:i')] = $slot;
                }
            }
        }

        ksort($slots);

        return array_values($slots);
    }

    /** ¿Se puede reservar exactamente a esta hora? */
    public function isAvailable(Product $product, CarbonImmutable $start): bool
    {
        $local = $start->setTimezone($this->timezone());

        foreach ($this->slots($product, $local->format('Y-m-d')) as $slot) {
            if ($slot->equalTo($local)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Días de la ventana de reserva en que la tienda atiende (sin mirar si quedan turnos).
     *
     * @return list<CarbonImmutable>
     */
    public function openDays(): array
    {
        [$first, $last] = $this->window();
        $weekdays = BusinessHour::query()->distinct()->pluck('weekday')->map(fn ($day) => (int) $day)->all();
        $blocked = BlockedDate::query()->whereBetween('date', [$first->format('Y-m-d'), $last->format('Y-m-d')])
            ->get()->map(fn (BlockedDate $blocked) => $blocked->date->format('Y-m-d'))->all();

        $days = [];
        for ($day = $first; $day->lte($last); $day = $day->addDay()) {
            if (in_array($day->dayOfWeek, $weekdays, true) && ! in_array($day->format('Y-m-d'), $blocked, true)) {
                $days[] = $day;
            }
        }

        return $days;
    }
}
