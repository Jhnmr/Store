<?php

namespace App\Notifications;

use App\Models\Order;
use App\Support\Settings;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\URL;

class OrderStatusChanged extends Notification
{
    public function __construct(public readonly Order $order, public readonly ?string $note = null) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $order = $this->order;
        $line = match ($order->status) {
            'paid' => __('Confirmamos el pago de tu pedido. Pronto lo prepararemos.'),
            'preparing' => __('Estamos preparando tu pedido.'),
            'shipped' => __('Tu pedido va en camino.'),
            'delivered' => __('Tu pedido fue entregado. ¡Gracias por tu compra!'),
            'cancelled' => __('Tu pedido fue cancelado. Si tienes dudas, contáctanos.'),
            default => __('Tu pedido cambió de estado: :status', ['status' => $order->statusLabel()]),
        };

        $message = (new MailMessage)
            ->subject(__('Pedido :reference: :status', ['reference' => $order->reference, 'status' => $order->statusLabel()]))
            ->greeting(__('Hola, :name', ['name' => $order->name]))
            ->line($line);

        if ($order->status === 'shipped' && $order->tracking_number) {
            $message->line(__('Número de guía: :number', ['number' => $order->tracking_number]));
        }
        if ($this->note) {
            $message->line($this->note);
        }
        if ($order->rastreo_url) {
            $message->line(__('Sigue tu entrega en: :link', ['link' => $order->rastreo_url]));
        }
        $message->action(__('Ver mi pedido'), URL::temporarySignedRoute('orders.access', now()->addDays(30), $order));

        return $message->salutation(__('Saludos, :store', ['store' => app(Settings::class)->get('name')]));
    }
}
