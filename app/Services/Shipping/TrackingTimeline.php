<?php

namespace App\Services\Shipping;

use App\Models\Order;
use App\Models\OrderStatusChange;
use Carbon\CarbonInterface;

/**
 * Línea de tiempo del seguimiento: Recibido → Preparando → Asignado → En camino → Entregado,
 * con los desvíos a la vista (intento fallido, reprogramado, devuelto o cancelado).
 * Cada paso tiene un estado: done, current, todo o bad (algo salió mal).
 */
class TrackingTimeline
{
    /**
     * @return list<array{key: string, label: string, state: string, at: ?CarbonInterface, detail: ?string}>
     */
    public function steps(Order $order): array
    {
        $changes = $order->relationLoaded('statusChanges') ? $order->statusChanges : $order->statusChanges()->get();
        $first = fn (array $statuses) => $changes->first(fn (OrderStatusChange $change) => in_array($change->to_status, $statuses, true))?->created_at;
        $last = fn (array $statuses) => $changes->last(fn (OrderStatusChange $change) => in_array($change->to_status, $statuses, true))?->created_at;

        $status = $order->status;
        // Si se canceló, la línea muestra hasta dónde llegó antes de cancelarse.
        $reached = $status === 'cancelled'
            ? ($changes->last(fn (OrderStatusChange $change) => $change->to_status !== 'cancelled')?->to_status ?? 'pending')
            : $status;

        $home = $order->isHomeDelivery();
        $steps = [
            ['key' => 'received', 'label' => __('Recibido'), 'at' => $order->created_at],
            ['key' => 'preparing', 'label' => __('Preparando'), 'at' => $first(['paid', 'preparing'])],
        ];
        if ($home) {
            $steps[] = ['key' => 'assigned', 'label' => __('Asignado'), 'at' => $order->courier_assigned_at];
            $steps[] = ['key' => 'shipped', 'label' => __('En camino'), 'at' => $last(['shipped'])];
        }
        $steps[] = ['key' => 'delivered', 'label' => $home ? __('Entregado') : __('Retirado'), 'at' => $first(['delivered'])];

        $progress = match ($reached) {
            'pending' => 0,
            'paid', 'preparing' => $home && $order->courier_id ? 2 : 1,
            'shipped', 'failed', 'returned' => 3,
            'delivered' => count($steps) - 1,
            default => 0,
        };
        if ($reached !== 'delivered') {
            // Sin entregar, el último paso nunca está marcado (p. ej. un retiro en tienda "enviado").
            $progress = min($progress, count($steps) - 2);
        }

        foreach ($steps as $index => &$step) {
            $step['state'] = match (true) {
                $index < $progress, $reached === 'delivered' => 'done',
                $index === $progress => 'current',
                default => 'todo',
            };
            $step['detail'] = null;
            if ($step['state'] === 'todo') {
                $step['at'] = null;
            }
        }
        unset($step);

        // Desvíos: se insertan antes del último paso para que se lean en orden.
        $final = array_pop($steps);
        if ($home && (in_array($reached, ['failed', 'returned'], true) || ($reached === 'shipped' && $order->delivery_attempts > 0))) {
            $failedAt = $last(['failed']);
            $steps[count($steps) - 1]['state'] = $reached === 'shipped' ? 'current' : 'done';
            $steps[] = [
                'key' => 'failed',
                'label' => trans_choice('Intento fallido|:count intentos fallidos', max(1, $order->delivery_attempts), ['count' => $order->delivery_attempts]),
                'state' => $reached === 'failed' ? 'bad' : 'done',
                'at' => $failedAt,
                'detail' => $reached === 'failed' && $order->delivery_date
                    ? __('Reprogramado para el :date', ['date' => $order->delivery_date->translatedFormat('l j \d\e F')])
                    : null,
            ];
        }
        if ($reached === 'returned') {
            $final = ['key' => 'returned', 'label' => __('Devuelto a la tienda'), 'state' => 'bad', 'at' => $last(['returned']), 'detail' => __('Escríbenos para coordinar una nueva entrega.')];
        }
        $steps[] = $final;

        if ($status === 'cancelled') {
            $steps = array_values(array_filter($steps, fn ($step) => $step['state'] !== 'todo' && $step['state'] !== 'current'));
            $steps[] = ['key' => 'cancelled', 'label' => __('Cancelado'), 'state' => 'bad', 'at' => $last(['cancelled']), 'detail' => null];
        }

        return $steps;
    }

    /**
     * Historial público, del más nuevo al más viejo.
     *
     * @return list<array{label: string, at: CarbonInterface, note: ?string}>
     */
    public function events(Order $order): array
    {
        $changes = $order->relationLoaded('statusChanges') ? $order->statusChanges : $order->statusChanges()->get();
        $events = $changes->map(fn (OrderStatusChange $change) => [
            'label' => __(Order::STATUSES[$change->to_status] ?? $change->to_status),
            'at' => $change->created_at,
            'note' => $change->note,
        ])->all();
        array_unshift($events, ['label' => __('Pedido recibido'), 'at' => $order->created_at, 'note' => null]);

        return array_reverse($events);
    }
}
