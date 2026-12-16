<?php

namespace App\Support;

use App\Models\Order;
use Illuminate\Support\Str;

/**
 * Enlaces "Escríbenos por WhatsApp" con el mensaje ya escrito.
 * Usan wa.me, que abre la app en el celular o WhatsApp Web en la computadora, sin costo ni API.
 */
class WhatsApp
{
    public function __construct(private readonly Settings $settings) {}

    /** Número de la tienda solo con dígitos (con código de país), o null si no está configurado. */
    public function number(): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $this->settings->get('contact.whatsapp'));

        return strlen($digits) >= 6 ? $digits : null;
    }

    public function enabled(): bool
    {
        return $this->number() !== null;
    }

    public function link(string $message): ?string
    {
        $number = $this->number();

        return $number === null ? null : 'https://wa.me/'.$number.'?text='.rawurlencode($message);
    }

    /**
     * Enlace para escribirle a otra persona (p. ej. el transportista al cliente).
     * Usa el número tal como lo escribió el cliente: si no trae código de país, WhatsApp puede no encontrarlo.
     */
    public static function chat(?string $phone, string $message = ''): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $phone);
        if (strlen($digits) < 6) {
            return null;
        }

        return 'https://wa.me/'.ltrim($digits, '0').($message !== '' ? '?text='.rawurlencode($message) : '');
    }

    /**
     * Mensajes listos para que el transportista avise al cliente, cada uno con el enlace de seguimiento.
     * Se abren en WhatsApp para enviarlos con un toque (sin API ni costo).
     *
     * @return array<string, string> texto del botón => enlace de WhatsApp
     */
    public static function deliveryMessages(Order $order, string $courierName, string $store): array
    {
        $replace = [
            'name' => Str::of($order->name)->before(' ')->toString(),
            'courier' => Str::of($courierName)->before(' ')->toString(),
            'store' => $store,
            'reference' => $order->reference,
            'link' => (string) $order->trackingUrl(),
        ];
        $messages = [
            __('Voy en camino') => __('Hola :name, soy :courier de :store. Ya voy en camino con tu pedido :reference. Puedes seguirlo aquí: :link', $replace),
            __('Llego en 10 minutos') => __('Hola :name, soy :courier de :store. Llego en unos 10 minutos con tu pedido :reference.', $replace),
            __('Estoy afuera') => __('Hola :name, soy :courier de :store. Ya estoy afuera con tu pedido :reference.', $replace),
            __('No te encontré') => __('Hola :name, soy :courier de :store. Pasé a entregar tu pedido :reference y no te encontré. ¿Cuándo te queda bien que vuelva? Seguimiento: :link', $replace),
        ];

        return array_filter(array_map(fn (string $message) => self::chat($order->phone, $message), $messages));
    }
}
