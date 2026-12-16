<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DeliveryAttempt;
use App\Models\Order;
use App\Notifications\OrderStatusChanged;
use App\Services\Shipping\DeliveryService;
use App\Services\Shop\OrderStatusService;
use App\Support\ActivityLogger;
use App\Support\Notifier;
use App\Support\Permissions;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

/**
 * "Mis entregas": la pantalla del transportista, pensada para el celular.
 * Ve solo los pedidos que le asignaron, sale en camino, entrega con prueba
 * (foto, firma, quién recibe) o registra un intento fallido.
 */
class DeliveryController extends Controller
{
    public function index(Request $request): View
    {
        $done = $request->query('ver') === 'entregadas';

        $orders = Order::query()
            ->withCount('items')
            ->where('courier_id', $request->user()->id)
            ->when($done,
                fn ($query) => $query->whereIn('status', ['delivered', 'returned'])->where('updated_at', '>=', now()->subDays(30))->latest('updated_at'),
                // Primero lo que va en camino, luego los reintentos (por fecha) y después lo nuevo.
                fn ($query) => $query->whereIn('status', Order::COURIER_OPEN_STATUSES)
                    ->orderByRaw("case status when 'shipped' then 0 when 'failed' then 1 else 2 end")
                    ->orderByRaw('delivery_date is null')
                    ->orderBy('delivery_date')
                    ->oldest('courier_assigned_at'))
            ->limit(100)
            ->get();

        return view('admin.deliveries.index', [
            'orders' => $orders,
            'done' => $done,
            'pendingCount' => Order::query()->where('courier_id', $request->user()->id)->whereIn('status', Order::COURIER_OPEN_STATUSES)->count(),
        ]);
    }

    public function show(Request $request, Order $order, DeliveryService $deliveries): View
    {
        $this->authorizeCourier($request, $order);

        return view('admin.deliveries.show', [
            'order' => $order->load(['items', 'deliveryAttempts']),
            'needsPhoto' => $deliveries->requires('photo', $order),
            'needsSignature' => $deliveries->requires('signature', $order),
            'maxAttempts' => $deliveries->maxAttempts(),
            'reasons' => DeliveryAttempt::REASONS,
        ]);
    }

    /** "Voy en camino" (también para reintentar después de un intento fallido). */
    public function update(Request $request, Order $order, OrderStatusService $statuses, Notifier $notifier, ActivityLogger $logger): RedirectResponse
    {
        $this->authorizeCourier($request, $order);
        $data = $request->validate([
            'status' => ['required', 'in:shipped'],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        if (! in_array('shipped', $order->allowedTransitions(), true)) {
            return back()->withErrors(['status' => __('Este pedido ya no se puede marcar así.')]);
        }

        $statuses->change($order, 'shipped', $data['note'] ?? null, $request->user());
        $logger->log('order.delivery_updated', "Pedido {$order->reference}: en camino (transportista)", $order);
        $notifier->customer($order->email, $order->locale, new OrderStatusChanged($order->fresh(), $data['note'] ?? null));

        return to_route('admin.deliveries.show', $order)->with('status', __('Marcado en camino. Avisamos al cliente.'));
    }

    public function deliver(Request $request, Order $order, DeliveryService $deliveries, Notifier $notifier, ActivityLogger $logger): RedirectResponse
    {
        $this->authorizeCourier($request, $order);
        $data = $request->validate([
            'recipient_name' => ['required', 'string', 'max:120'],
            'note' => ['nullable', 'string', 'max:500'],
            'collected' => ['nullable', 'boolean'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:8192'],
            'signature' => ['nullable', 'string', 'max:700000'],
            ...$this->locationRules(),
        ]);

        $deliveries->deliver($order, $request->user(), [
            'recipient_name' => $data['recipient_name'],
            'note' => $data['note'] ?? null,
            'collected' => $request->boolean('collected'),
            'latitude' => $data['latitude'] ?? null,
            'longitude' => $data['longitude'] ?? null,
        ], $request->file('photo'), $data['signature'] ?? null);

        $logger->log('order.delivered', "Pedido {$order->reference}: entregado a {$data['recipient_name']} (transportista)", $order);
        $notifier->customer($order->email, $order->locale, new OrderStatusChanged($order->fresh()));

        return to_route('admin.deliveries.index')->with('status', __('¡Entrega registrada! Avisamos al cliente.'));
    }

    public function fail(Request $request, Order $order, DeliveryService $deliveries, Notifier $notifier, ActivityLogger $logger): RedirectResponse
    {
        $this->authorizeCourier($request, $order);
        $data = $request->validate([
            'reason' => ['required', Rule::in(array_keys(DeliveryAttempt::REASONS))],
            'note' => ['nullable', 'string', 'max:500', 'required_if:reason,other'],
            'retry_on' => ['nullable', 'date', 'after_or_equal:today', 'before:'.now()->addDays(31)->toDateString()],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:8192'],
            ...$this->locationRules(),
        ]);

        $deliveries->fail($order, $request->user(), [
            'reason' => $data['reason'],
            'note' => $data['note'] ?? null,
            'latitude' => $data['latitude'] ?? null,
            'longitude' => $data['longitude'] ?? null,
        ], $request->file('photo'), isset($data['retry_on']) ? Carbon::parse($data['retry_on']) : null);

        $order->refresh();
        $logger->log('order.delivery_failed', "Pedido {$order->reference}: intento fallido ({$data['reason']}) (transportista)", $order);
        $notifier->customer($order->email, $order->locale, new OrderStatusChanged($order, $data['note'] ?? null));

        return to_route('admin.deliveries.index')->with('status', $order->status === 'returned'
            ? __('Intento registrado. Ya no quedan intentos: lleva el paquete de vuelta a la tienda.')
            : __('Intento fallido registrado. Avisamos al cliente.'));
    }

    /** Ubicación del celular en el momento de entregar (opcional; sirve para calcular kilómetros). */
    private function locationRules(): array
    {
        return [
            'latitude' => ['nullable', 'numeric', 'between:-90,90', 'required_with:longitude'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180', 'required_with:latitude'],
        ];
    }

    /** El transportista solo ve sus pedidos; quien gestiona pedidos puede ver cualquiera asignado. */
    private function authorizeCourier(Request $request, Order $order): void
    {
        abort_unless($order->courier_id !== null
            && ($order->courier_id === $request->user()->id || $request->user()->can(Permissions::ORDERS_MANAGE)), 404);
    }
}
