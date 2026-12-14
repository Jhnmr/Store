<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BlockedDate;
use App\Models\BusinessHour;
use App\Support\ActivityLogger;
use App\Support\Settings;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Horario de atención, días bloqueados y reglas de las reservas. */
class ScheduleController extends Controller
{
    public function edit(Settings $settings): View
    {
        $hours = BusinessHour::query()->orderBy('opens_at')->get()->groupBy('weekday');

        return view('admin.schedule.edit', [
            'hours' => $hours,
            'weekdays' => BusinessHour::WEEKDAYS,
            'blocked' => BlockedDate::query()->whereDate('date', '>=', now()->subDays(1))->orderBy('date')->get(),
            'rules' => [
                'timezone' => $settings->get('bookings.timezone'),
                'slot_minutes' => $settings->get('bookings.slot_minutes'),
                'capacity' => $settings->get('bookings.capacity'),
                'min_notice_hours' => $settings->get('bookings.min_notice_hours'),
                'max_days_ahead' => $settings->get('bookings.max_days_ahead'),
                'notifications_email' => $settings->get('notifications_email'),
            ],
            'timezones' => \DateTimeZone::listIdentifiers(\DateTimeZone::AMERICA),
        ]);
    }

    public function update(Request $request, Settings $settings, ActivityLogger $logger): RedirectResponse
    {
        $data = $request->validate([
            'hours' => ['nullable', 'array'],
            'hours.*' => ['nullable', 'string', 'max:100'],
            'timezone' => ['required', 'timezone:all'],
            'slot_minutes' => ['required', 'integer', 'in:15,30,60'],
            'capacity' => ['required', 'integer', 'min:1', 'max:50'],
            'min_notice_hours' => ['required', 'integer', 'min:0', 'max:720'],
            'max_days_ahead' => ['required', 'integer', 'min:1', 'max:365'],
            'notifications_email' => ['nullable', 'email', 'max:150'],
        ]);

        $ranges = [];
        foreach (array_keys(BusinessHour::WEEKDAYS) as $weekday) {
            $ranges[$weekday] = $this->parseRanges((string) ($data['hours'][$weekday] ?? ''), $weekday);
        }

        DB::transaction(function () use ($ranges) {
            BusinessHour::query()->delete();
            foreach ($ranges as $weekday => $dayRanges) {
                foreach ($dayRanges as [$opens, $closes]) {
                    BusinessHour::query()->create(['weekday' => $weekday, 'opens_at' => $opens, 'closes_at' => $closes]);
                }
            }
        });

        $values = [
            'bookings.timezone' => $data['timezone'],
            'bookings.slot_minutes' => (int) $data['slot_minutes'],
            'bookings.capacity' => (int) $data['capacity'],
            'bookings.min_notice_hours' => (int) $data['min_notice_hours'],
            'bookings.max_days_ahead' => (int) $data['max_days_ahead'],
            'notifications_email' => $data['notifications_email'] ?? null,
        ];
        $changes = SettingsController::changes($settings, $values);
        $settings->setMany($values);

        $logger->log('schedule.updated', 'Horario de atención actualizado', properties: $changes);

        return to_route('admin.schedule.edit')->with('status', __('Horario guardado.'));
    }

    public function block(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'date' => ['required', 'date_format:Y-m-d', 'unique:blocked_dates,date'],
            'reason' => ['nullable', 'string', 'max:120'],
        ]);

        BlockedDate::query()->create($data);

        return to_route('admin.schedule.edit')->with('status', __('Día bloqueado.'));
    }

    public function unblock(BlockedDate $blockedDate): RedirectResponse
    {
        $blockedDate->delete();

        return to_route('admin.schedule.edit')->with('status', __('Día desbloqueado.'));
    }

    /**
     * "08:00-12:00, 14:00-17:00" → [["08:00", "12:00"], ["14:00", "17:00"]].
     *
     * @return list<array{string, string}>
     */
    private function parseRanges(string $text, int $weekday): array
    {
        $ranges = [];
        foreach (array_filter(array_map('trim', explode(',', $text))) as $part) {
            if (! preg_match('/^([01]?\d|2[0-3]):([0-5]\d)\s*-\s*([01]?\d|2[0-3]):([0-5]\d)$/', $part, $m)) {
                throw ValidationException::withMessages(["hours.{$weekday}" => __('Escribe el horario como 08:00-12:00, separando los tramos con comas.')]);
            }
            $opens = sprintf('%02d:%s', $m[1], $m[2]);
            $closes = sprintf('%02d:%s', $m[3], $m[4]);
            if ($opens >= $closes) {
                throw ValidationException::withMessages(["hours.{$weekday}" => __('La hora de cierre debe ser después de la de apertura.')]);
            }
            $ranges[] = [$opens, $closes];
        }

        usort($ranges, fn ($a, $b) => strcmp($a[0], $b[0]));
        for ($i = 1; $i < count($ranges); $i++) {
            if ($ranges[$i][0] < $ranges[$i - 1][1]) {
                throw ValidationException::withMessages(["hours.{$weekday}" => __('Los tramos del mismo día no pueden cruzarse.')]);
            }
        }

        return $ranges;
    }
}
