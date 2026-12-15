<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BlockedDate;
use App\Models\BusinessHour;
use App\Support\ActivityLogger;
use App\Support\Settings;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Horario de atención, días bloqueados y reglas de las reservas. */
class ScheduleController extends Controller
{
    public const MAX_RANGE_DAYS = 120;

    public function edit(Settings $settings): View
    {
        $hours = BusinessHour::query()->orderBy('opens_at')->get()->groupBy('weekday');

        return view('admin.schedule.edit', [
            'hours' => $hours,
            'weekdays' => BusinessHour::WEEKDAYS,
            'blocked' => self::groupDays(BlockedDate::query()->whereDate('date', '>=', now()->subDays(1))->orderBy('date')->get()),
            'rules' => [
                'timezone' => $settings->get('bookings.timezone'),
                'slot_minutes' => $settings->get('bookings.slot_minutes'),
                'capacity' => $settings->get('bookings.capacity'),
                'min_notice_hours' => $settings->get('bookings.min_notice_hours'),
                'max_days_ahead' => $settings->get('bookings.max_days_ahead'),
                'notifications_email' => $settings->get('notifications_email'),
                'closed_notice' => (bool) $settings->get('schedule.closed_notice', true),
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
            'schedule.closed_notice' => $request->boolean('closed_notice'),
        ];
        $changes = SettingsController::changes($settings, $values);
        $settings->setMany($values);

        $logger->log('schedule.updated', 'Horario de atención actualizado', properties: $changes);

        return to_route('admin.schedule.edit')->with('status', __('Horario guardado.'));
    }

    /** Bloquea un día o un rango (vacaciones). Los días que ya estaban bloqueados se dejan como están. */
    public function block(Request $request, ActivityLogger $logger): RedirectResponse
    {
        $data = $request->validate([
            'date' => ['required', 'date_format:Y-m-d'],
            'until' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:date'],
            'reason' => ['nullable', 'string', 'max:120'],
        ], [], ['date' => __('desde'), 'until' => __('hasta')]);

        $from = CarbonImmutable::parse($data['date']);
        $to = CarbonImmutable::parse($data['until'] ?? $data['date']);
        if ($from->diffInDays($to) >= self::MAX_RANGE_DAYS) {
            throw ValidationException::withMessages(['until' => __('Puedes bloquear como máximo :days días de una vez.', ['days' => self::MAX_RANGE_DAYS])]);
        }

        $existing = BlockedDate::query()->whereBetween('date', [$from->format('Y-m-d'), $to->format('Y-m-d')])
            ->get()->map(fn (BlockedDate $day) => $day->date->format('Y-m-d'))->all();
        $added = 0;
        for ($day = $from; $day->lte($to); $day = $day->addDay()) {
            if (! in_array($day->format('Y-m-d'), $existing, true)) {
                BlockedDate::query()->create(['date' => $day->format('Y-m-d'), 'reason' => $data['reason'] ?? null]);
                $added++;
            }
        }

        if ($added === 0) {
            return back()->withErrors(['date' => __('Esos días ya estaban bloqueados.')])->withInput();
        }
        $logger->log('schedule.blocked', "Días sin atención: {$from->format('d/m/Y')} a {$to->format('d/m/Y')}", properties: ['reason' => $data['reason'] ?? null]);

        return to_route('admin.schedule.edit')->with('status', trans_choice(':count día bloqueado.|:count días bloqueados.', $added, ['count' => $added]));
    }

    public function unblock(BlockedDate $blockedDate): RedirectResponse
    {
        $blockedDate->delete();

        return to_route('admin.schedule.edit')->with('status', __('Día desbloqueado.'));
    }

    /** Quita un rango completo (p. ej. unas vacaciones). */
    public function unblockRange(Request $request, ActivityLogger $logger): RedirectResponse
    {
        $data = $request->validate([
            'from' => ['required', 'date_format:Y-m-d'],
            'to' => ['required', 'date_format:Y-m-d', 'after_or_equal:from'],
        ]);
        $deleted = BlockedDate::query()->whereBetween('date', [$data['from'], $data['to']])->delete();
        $logger->log('schedule.unblocked', "Días sin atención quitados: {$data['from']} a {$data['to']}");

        return to_route('admin.schedule.edit')->with('status', trans_choice(':count día desbloqueado.|:count días desbloqueados.', $deleted, ['count' => $deleted]));
    }

    /**
     * Junta días seguidos con el mismo motivo para mostrarlos como un rango.
     *
     * @return list<array{from: BlockedDate, to: BlockedDate, days: int, reason: ?string}>
     */
    public static function groupDays(Collection $days): array
    {
        $groups = [];
        foreach ($days as $day) {
            $last = $groups === [] ? null : $groups[count($groups) - 1];
            if ($last && $last['reason'] === $day->reason && $last['to']->date->copy()->addDay()->isSameDay($day->date)) {
                $groups[count($groups) - 1]['to'] = $day;
                $groups[count($groups) - 1]['days']++;
            } else {
                $groups[] = ['from' => $day, 'to' => $day, 'days' => 1, 'reason' => $day->reason];
            }
        }

        return $groups;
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
