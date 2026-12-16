<?php

namespace App\Http\Controllers\Webhooks;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\Shipping\Rastreo;
use App\Services\Shop\OrderStatusService;
use App\Support\ActivityLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Rastreo avisa cada cambio de estado del envío. Solo se acepta con la firma correcta.
 * Al cliente le escribe Rastreo, así que aquí no se mandan correos: solo se pone al día el pedido.
 */
class RastreoWebhookController extends Controller
{
    /** Estado de Rastreo → estado del pedido en la tienda. */
    private const ORDER_STATUS = ['on_the_way' => 'shipped', 'delivered' => 'delivered'];

    public function __invoke(Request $request, Rastreo $rastreo, OrderStatusService $statuses, ActivityLogger $logger): JsonResponse
    {
        if (! $rastreo->validSignature($request->getContent(), $request->header('X-Rastreo-Signature'))) {
            return response()->json(['message' => 'Firma inválida.'], 401);
        }

        $code = (string) $request->json('tracking_code');
        $order = Order::query()
            ->where('rastreo_code', $code)
            ->orWhere(fn ($query) => $query->whereNull('rastreo_code')->where('reference', (string) $request->json('external_reference')))
            ->first();
        if ($order === null) {
            return response()->json(['message' => 'Pedido no encontrado.'], 404);
        }

        $status = (string) $request->json('status');
        $order->update([
            'rastreo_code' => $order->rastreo_code ?? $code,
            'rastreo_url' => $order->rastreo_url ?? $request->json('tracking_url'),
            'rastreo_status' => mb_substr($status, 0, 20),
        ]);

        $target = self::ORDER_STATUS[$status] ?? null;
        if ($target && in_array($target, $order->allowedTransitions(), true)) {
            $note = $status === 'delivered'
                ? trim(__('Entregado por Rastreo.').' '.($request->json('recipient_name') ? __('Recibió: :name', ['name' => $request->json('recipient_name')]) : ''))
                : __('En camino con :courier (Rastreo).', ['courier' => (string) ($request->json('courier') ?: __('el transportista'))]);
            $statuses->change($order, $target, $note);
        }
        if ($status === 'delivered' && $request->json('cod_collected') === true && $order->payment_status !== 'paid') {
            $order->update(['payment_status' => 'paid', 'paid_at' => now()]);
        }

        $logger->log('order.rastreo', "Pedido {$order->reference}: Rastreo avisó «{$status}»", $order);

        return response()->json(['ok' => true]);
    }
}
