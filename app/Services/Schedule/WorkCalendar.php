<?php

namespace App\Services\Schedule;

use App\Models\BlockedDate;
use App\Models\Booking;
use App\Models\BusinessHour;
use App\Support\Settings;
use Carbon\CarbonImmutable;

/**
 * Días de trabajo de la tienda: los que tienen horario de atención y no están bloqueados
 * (feriados, vacaciones). Si la tienda no cargó ningún horario, se trabaja todos los días
 * que no estén bloqueados.
 */
class WorkCalendar
{
    /** @var list<int>|null */
    private ?array $weekdays = null;

    /** @var array<string, ?string> fecha => motivo */
    private array $blocked = [];

    private bool $blockedLoaded = false;

    public function __construct(private readonly Settings $settings) {}

    public function today(): CarbonImmutable
    {
        return CarbonImmutable::now(Booking::timezone())->startOfDay();
    }

    public function isWorkingDay(CarbonImmutable $day): bool
    {
        return in_array($day->dayOfWeek, $this->workingWeekdays(), true) && ! array_key_exists($day->format('Y-m-d'), $this->blockedDays());
    }

    /** Próximo día de trabajo después de $day (como máximo 120 días adelante). */
    public function nextWorkingDay(CarbonImmutable $day): ?CarbonImmutable
    {
        for ($i = 1; $i <= 120; $i++) {
            $candidate = $day->addDays($i);
            if ($this->isWorkingDay($candidate)) {
                return $candidate;
            }
        }

        return null;
    }

    /**
     * Aviso para mostrar hoy si la tienda no trabaja, o null.
     *
     * @return array{reason: ?string, next: ?CarbonImmutable}|null
     */
    public function closedToday(): ?array
    {
        if (! $this->settings->get('schedule.closed_notice', true)) {
            return null;
        }
        $today = $this->today();
        if ($this->isWorkingDay($today)) {
            return null;
        }

        return ['reason' => $this->blockedDays()[$today->format('Y-m-d')] ?? null, 'next' => $this->nextWorkingDay($today)];
    }

    /** Texto listo para el cliente: "Hoy no trabajamos (Feriado). Revisaremos tu pedido el lunes 21/12." */
    public function closedMessage(): ?string
    {
        $closed = $this->closedToday();
        if ($closed === null) {
            return null;
        }

        $first = $closed['reason']
            ? __('Hoy no trabajamos (:reason).', ['reason' => $closed['reason']])
            : __('Hoy no trabajamos.');
        $second = $closed['next']
            ? __('Puedes comprar igual: revisaremos tu pedido el :day.', ['day' => self::dayLabel($closed['next'])])
            : __('Puedes comprar igual: revisaremos tu pedido apenas volvamos.');

        return $first.' '.$second;
    }

    /** Para la confirmación del pedido y el correo: "Hoy no trabajamos; revisaremos tu pedido el lunes 21/12." */
    public function afterOrderMessage(): ?string
    {
        $closed = $this->closedToday();
        if ($closed === null) {
            return null;
        }

        return $closed['next']
            ? __('Hoy no trabajamos; revisaremos tu pedido el :day.', ['day' => self::dayLabel($closed['next'])])
            : __('Hoy no trabajamos; revisaremos tu pedido apenas volvamos.');
    }

    public static function dayLabel(CarbonImmutable $day): string
    {
        $name = __(BusinessHour::WEEKDAYS[$day->dayOfWeek]);
        // En español (y otros idiomas latinos) los días van en minúscula dentro de la frase; en inglés, no.
        if (in_array(substr(app()->getLocale(), 0, 2), ['es', 'pt', 'fr', 'it'], true)) {
            $name = mb_strtolower($name);
        }

        return $name.' '.$day->format('d/m');
    }

    /** @return list<int> */
    private function workingWeekdays(): array
    {
        if ($this->weekdays === null) {
            $days = BusinessHour::query()->distinct()->pluck('weekday')->map(fn ($day) => (int) $day)->all();
            $this->weekdays = $days === [] ? [0, 1, 2, 3, 4, 5, 6] : $days;
        }

        return $this->weekdays;
    }

    /** @return array<string, ?string> */
    private function blockedDays(): array
    {
        if (! $this->blockedLoaded) {
            $today = $this->today();
            $this->blocked = BlockedDate::query()
                ->whereBetween('date', [$today->subDay()->format('Y-m-d'), $today->addDays(125)->format('Y-m-d')])
                ->get()
                ->mapWithKeys(fn (BlockedDate $day) => [$day->date->format('Y-m-d') => $day->reason])
                ->all();
            $this->blockedLoaded = true;
        }

        return $this->blocked;
    }
}
