<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Notifications\OrderStatusChanged;
use App\Services\Shop\OrderStatusService;
use App\Support\ActivityLogger;
use App\Support\Notifier;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class OrderController extends Controller
{
    public function index(Request $request): View
    {
        $status = array_key_exists((string) $request->query('estado'), Order::STATUSES) ? $request->query('estado') : null;
        $search = trim((string) $request->query('q'));

        $orders = Order::query()
            ->withCount('items')
            ->when($status, fn ($query) => $query->where('status', $status))
            ->when($search !== '', fn ($query) => $query->where(fn ($query) => $query
                ->where('reference', $search)
                ->orWhere('email', $search)
                ->orWhere('phone', $search)
                ->orWhere('name', 'like', '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search).'%')))
            ->latest('id')
            ->paginate(25)
            ->withQueryString();

        return view('admin.orders.index', [
            'orders' => $orders,
            'status' => $status,
            'search' => $search,
            'statuses' => Order::STATUSES,
            'counts' => Order::query()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status'),
        ]);
    }

    public function show(Order $order): View
    {
        return view('admin.orders.show', [
            'order' => $order->load(['items', 'statusChanges.user', 'user']),
            'statuses' => Order::STATUSES,
        ]);
    }

    public function update(Request $request, Order $order, OrderStatusService $statuses, Notifier $notifier, ActivityLogger $logger): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['nullable', Rule::in($order->allowedTransitions())],
            'note' => ['nullable', 'string', 'max:500'],
            'tracking_number' => ['nullable', 'string', 'max:80'],
            'admin_note' => ['nullable', 'string', 'max:2000'],
        ]);

        $order->update([
            'tracking_number' => $data['tracking_number'] ?? null,
            'admin_note' => $data['admin_note'] ?? null,
        ]);

        if (! empty($data['status'])) {
            $from = $order->status;
            $statuses->change($order, $data['status'], $data['note'] ?? null, $request->user());
            $logger->log('order.status_changed', "Pedido {$order->reference}: {$from} → {$order->status}", $order);

            if ($request->boolean('notify', true)) {
                $notifier->customer($order->email, $order->locale, new OrderStatusChanged($order, $data['note'] ?? null));
            }
        }

        return to_route('admin.orders.show', $order)->with('status', __('Pedido actualizado.'));
    }
}
