<?php

namespace App\Support;

use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Notification as Notifications;
use Throwable;

/**
 * Envía avisos por correo sin que un fallo del servidor de correo rompa la
 * solicitud del cliente: el error queda en el log y la operación sigue.
 */
class Notifier
{
    public function __construct(private readonly Settings $settings) {}

    public function customer(string $email, string $locale, Notification $notification): void
    {
        $this->send($email, $notification->locale($locale));
    }

    /** Aviso para la tienda (correo de avisos o, si no hay, el de contacto). */
    public function staff(Notification $notification): void
    {
        $email = $this->settings->get('notifications_email') ?: $this->settings->get('contact.email');
        if ($email) {
            $this->send((string) $email, $notification->locale((string) config('app.locale')));
        }
    }

    private function send(string $email, Notification $notification): void
    {
        try {
            Notifications::route('mail', $email)->notify($notification);
        } catch (Throwable $exception) {
            report($exception);
        }
    }
}
