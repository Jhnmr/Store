<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Notifications\OrderStatusChanged;
use App\Services\Shop\OrderStatusService;
use App\Support\ActivityLogger;
use App\Support\Notifier;
use App\Support\Permissions;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * "Mis entregas": la pantalla del transportista, pensada para el celular.
 * Ve solo los pedidos que le asignaron y puede marcarlos en camino o entregados.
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
                fn ($query) => $query->where('status', 'delivered')->where('updated_at', '>=', now()->subDays(30))->latest('updated_at'),
                fn ($query) => $query->whereIn('status', ['paid', 'preparing', 'shipped'])->orderByRaw("case when status = 'shipped' then 0 else 1 end")->oldest('courier_assigned_at'))
            ->limit(100)
            ->get();

        return view('admin.deliveries.index', [
            'orders' => $orders,
            'done' => $done,
            'pendingCount' => Order::query()->where('courier_id', $request->user()->id)->whereIn('status', ['paid', 'preparing', 'shipped'])->count(),
        ]);
    }

    public function show(Request $request, Order $order): View
    {
        $this->authorizeCourier($request, $order);

        return view('admin.deliveries.show', ['order' => $order->load('items')]);
    }

    public function update(Request $request, Order $order, OrderStatusService $statuses, Notifier $notifier, ActivityLogger $logger): RedirectResponse
    {
        $this->authorizeCourier($request, $order);
        $data = $request->validate([
            'status' => ['required', 'in:shipped,delivered'],
            'note' => ['nullable', 'string', 'max:500'],
            'collected' => ['nullable', 'boolean'],
        ]);

        if (! in_array($data['status'], $order->allowedTransitions(), true)) {
            return back()->withErrors(['status' => __('Este pedido ya no se puede marcar así.')]);
        }

        DB::transaction(function () use ($request, $order, $data, $statuses) {
            $statuses->change($order, $data['status'], $data['note'] ?? null, $request->user());
            // Pago contra entrega: el transportista confirma que cobró.
            if ($data['status'] === 'delivered' && $request->boolean('collected') && $order->payment_status !== 'paid') {
                $order->update(['payment_status' => 'paid', 'paid_at' => now()]);
            }
        });

        $logger->log('order.delivery_updated', "Pedido {$order->reference}: {$order->status} (transportista)", $order);
        $notifier->customer($order->email, $order->locale, new OrderStatusChanged($order->fresh(), $data['note'] ?? null));

        return to_route($data['status'] === 'delivered' ? 'admin.deliveries.index' : 'admin.deliveries.show', $data['status'] === 'delivered' ? [] : $order)
            ->with('status', $data['status'] === 'delivered' ? __('¡Entrega registrada! Avisamos al cliente.') : __('Marcado en camino. Avisamos al cliente.'));
    }

    /** El transportista solo ve sus pedidos; quien gestiona pedidos puede ver cualquiera asignado. */
    private function authorizeCourier(Request $request, Order $order): void
    {
        abort_unless($order->courier_id !== null
            && ($order->courier_id === $request->user()->id || $request->user()->can(Permissions::ORDERS_MANAGE)), 404);
    }
}
