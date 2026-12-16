<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\PaymentProof;
use App\Models\User;
use App\Notifications\DeliveryAssigned;
use App\Notifications\OrderStatusChanged;
use App\Notifications\PaymentProofRejected;
use App\Services\Shipping\Rastreo;
use App\Services\Shop\OrderStatusService;
use App\Services\Shop\ReceiptPdf;
use App\Support\ActivityLogger;
use App\Support\Notifier;
use App\Support\Permissions;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class OrderController extends Controller
{
    public function index(Request $request): View
    {
        $status = array_key_exists((string) $request->query('estado'), Order::STATUSES) ? $request->query('estado') : null;
        $search = trim((string) $request->query('q'));
        $payment = array_key_exists((string) $request->query('pago'), Order::PAYMENT_STATUSES) ? $request->query('pago') : null;

        $orders = Order::query()
            ->withCount('items')
            ->when($status, fn ($query) => $query->where('status', $status))
            ->when($payment, fn ($query) => $query->where('payment_status', $payment))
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
            'payment' => $payment,
            'toReview' => Order::query()->where('payment_status', 'under_review')->where('status', '!=', 'cancelled')->count(),
            'search' => $search,
            'statuses' => Order::STATUSES,
            'counts' => Order::query()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status'),
        ]);
    }

    public function show(Order $order): View
    {
        return view('admin.orders.show', [
            'order' => $order->load(['items', 'statusChanges.user', 'user', 'courier', 'paymentProofs.reviewer']),
            'statuses' => Order::STATUSES,
            'couriers' => $order->shipping_method === 'pickup' ? collect() : $this->couriers(),
        ]);
    }

    /** Personas que pueden hacer entregas (rol transportista u otro con ese permiso). */
    private function couriers(): Collection
    {
        return User::query()
            ->whereHas('roles.permissions', fn ($query) => $query->where('name', Permissions::DELIVERIES_MANAGE))
            ->orderBy('name')
            ->get(['id', 'name']);
    }

    public function update(Request $request, Order $order, OrderStatusService $statuses, Notifier $notifier, ActivityLogger $logger): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['nullable', Rule::in($order->allowedTransitions())],
            'note' => ['nullable', 'string', 'max:500'],
            'tracking_number' => ['nullable', 'string', 'max:80'],
            'admin_note' => ['nullable', 'string', 'max:2000'],
            'courier_id' => ['nullable', 'integer', Rule::in($this->couriers()->modelKeys())],
        ]);

        $courierId = $request->has('courier_id') ? ($data['courier_id'] ?? null) : $order->courier_id;
        $courierChanged = (int) $courierId !== (int) $order->courier_id;

        $order->update([
            'tracking_number' => $data['tracking_number'] ?? null,
            'admin_note' => $data['admin_note'] ?? null,
            'courier_id' => $courierId,
            'courier_assigned_at' => $courierChanged ? ($courierId ? now() : null) : $order->courier_assigned_at,
        ]);

        if ($courierChanged) {
            $courier = $courierId ? User::query()->find($courierId) : null;
            $logger->log('order.courier_assigned', "Pedido {$order->reference}: ".($courier ? "entrega asignada a {$courier->name}" : 'entrega sin asignar'), $order);
            if ($courier && $courier->id !== $request->user()->id) {
                $notifier->customer($courier->email, $courier->locale ?: (string) config('app.locale'), new DeliveryAssigned($order));
            }
        }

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

    /** Muestra o descarga un comprobante de pago del disco privado. */
    public function proof(Order $order, PaymentProof $proof): StreamedResponse
    {
        abort_unless($proof->order_id === $order->id && Storage::disk('local')->exists($proof->path), 404);

        $isPdf = str_ends_with($proof->path, '.pdf');

        return $isPdf
            ? Storage::disk('local')->download($proof->path, $order->reference.'-'.$proof->id.'.pdf')
            : Storage::disk('local')->response($proof->path, headers: ['Cache-Control' => 'private, max-age=3600']);
    }

    /** Aprueba o rechaza un comprobante. Aprobar marca el pedido como pagado. */
    public function review(Request $request, Order $order, PaymentProof $proof, OrderStatusService $statuses, Notifier $notifier, ActivityLogger $logger): RedirectResponse
    {
        abort_unless($proof->order_id === $order->id, 404);
        $data = $request->validate([
            'decision' => ['required', 'in:approve,reject'],
            'review_note' => ['nullable', 'string', 'max:500', 'required_if:decision,reject'],
        ]);

        if ($proof->status !== 'pending') {
            return back()->withErrors(['decision' => __('Este comprobante ya fue revisado.')]);
        }

        $approve = $data['decision'] === 'approve';
        $proof->update([
            'status' => $approve ? 'approved' : 'rejected',
            'review_note' => $data['review_note'] ?? null,
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
        ]);

        if ($approve) {
            if (in_array('paid', $order->allowedTransitions(), true)) {
                $statuses->change($order, 'paid', __('Comprobante de pago aprobado.'), $request->user());
            } else {
                $order->update(['payment_status' => 'paid', 'paid_at' => $order->paid_at ?? now()]);
            }
            $notifier->customer($order->email, $order->locale, new OrderStatusChanged($order->fresh()));
        } else {
            $order->update(['payment_status' => 'rejected']);
            $notifier->customer($order->email, $order->locale, new PaymentProofRejected($order, $data['review_note']));
        }

        $logger->log('order.proof_reviewed', "Comprobante del pedido {$order->reference}: {$data['decision']}", $order);

        return to_route('admin.orders.show', $order)->with('status', $approve ? __('Pago confirmado.') : __('Comprobante rechazado; avisamos al cliente.'));
    }

    /** Manda (o vuelve a mandar) el pedido a Rastreo, por si no estaba conectado o no respondió. */
    public function sendToRastreo(Order $order, Rastreo $rastreo, ActivityLogger $logger): RedirectResponse
    {
        if (! $rastreo->enabled() || ! $order->isHomeDelivery() || in_array($order->status, ['pending', 'delivered', 'cancelled'], true)) {
            return back()->withErrors(['rastreo' => __('Este pedido no se puede mandar a Rastreo.')]);
        }
        if (! $rastreo->send($order)) {
            return back()->withErrors(['rastreo' => __('Rastreo no respondió. Inténtalo de nuevo en unos minutos.')]);
        }
        $logger->log('order.rastreo', "Pedido {$order->reference} mandado a Rastreo", $order);

        return to_route('admin.orders.show', $order)->with('status', __('Pedido mandado a Rastreo. Código: :code', ['code' => $order->rastreo_code]));
    }

    public function receipt(Order $order, ReceiptPdf $pdf): Response
    {
        return $pdf->download($order);
    }
}
