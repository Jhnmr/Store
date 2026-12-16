<?php

namespace App\Services\Shipping;

use App\Models\Order;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Conexión con Rastreo, la app de entregas y transportistas (repositorio Jhnmr/rastreo).
 * Cuando un pedido a domicilio queda listo para preparar, se manda a Rastreo; Rastreo lo asigna,
 * lo entrega y avisa cada cambio al webhook de la tienda. Si Rastreo no responde, el pedido sigue
 * normal y se puede volver a mandar desde el panel.
 */
class Rastreo
{
    /** Estados de la tienda en los que el pedido ya se puede mandar a Rastreo. */
    public const SEND_ON = ['paid', 'preparing'];

    public function enabled(): bool
    {
        return filled(config('services.rastreo.url')) && filled(config('services.rastreo.token'));
    }

    public function shouldSend(Order $order): bool
    {
        return $this->enabled()
            && $order->isHomeDelivery()
            && $order->rastreo_code === null
            && in_array($order->status, self::SEND_ON, true);
    }

    /** Manda el pedido. Devuelve true si Rastreo lo recibió (también si ya lo tenía). */
    public function send(Order $order): bool
    {
        if (! $this->enabled() || ! $order->isHomeDelivery()) {
            return false;
        }

        $order->loadMissing('items');
        $amount = $order->amountToCollect();

        try {
            $response = $this->client()->post('shipments', array_filter([
                'external_reference' => $order->reference,
                'customer' => array_filter(['name' => $order->name, 'phone' => $order->phone, 'email' => $order->email]),
                'locale' => $order->locale,
                'address' => array_filter([
                    'line' => $order->address,
                    'city' => $order->city,
                    'region' => $order->region_name,
                    'reference' => $order->address_reference,
                ]),
                'notes' => $order->customer_note,
                'items' => $order->items->map(fn ($item) => [
                    'name' => mb_substr($item->name.($item->variant_label ? " ({$item->variant_label})" : ''), 0, 120),
                    'quantity' => $item->quantity,
                ])->take(50)->values()->all(),
                'cash_on_delivery' => $amount ? ['amount' => $amount, 'currency' => $order->currency_code] : null,
            ], fn ($value) => $value !== null && $value !== []))->throw();
        } catch (Throwable $exception) {
            Log::warning("Rastreo no recibió el pedido {$order->reference}: {$exception->getMessage()}");
            report($exception);

            return false;
        }

        $order->update([
            'rastreo_code' => $response->json('tracking_code'),
            'rastreo_url' => $response->json('tracking_url'),
            'rastreo_status' => $response->json('status'),
        ]);

        return true;
    }

    public function cancel(Order $order, ?string $reason = null): void
    {
        if (! $this->enabled() || $order->rastreo_code === null) {
            return;
        }

        try {
            $response = $this->client()->post("shipments/{$order->rastreo_code}/cancel", array_filter(['reason' => $reason]));
            if ($response->successful()) {
                $order->update(['rastreo_status' => 'cancelled']);
            }
        } catch (Throwable $exception) {
            report($exception);
        }
    }

    /** ¿La firma del webhook es de Rastreo? (HMAC-SHA256 del cuerpo con el secreto de la tienda) */
    public function validSignature(string $body, ?string $signature): bool
    {
        $secret = (string) config('services.rastreo.webhook_secret');

        return $secret !== '' && $signature !== null
            && hash_equals('sha256='.hash_hmac('sha256', $body, $secret), $signature);
    }

    private function client(): PendingRequest
    {
        return Http::baseUrl(rtrim((string) config('services.rastreo.url'), '/').'/')
            ->withToken((string) config('services.rastreo.token'))
            ->acceptJson()
            ->asJson()
            ->timeout(8);
    }
}
