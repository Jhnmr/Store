<?php

namespace App\Support;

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
}
