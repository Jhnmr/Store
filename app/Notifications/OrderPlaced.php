<?php

namespace App\Notifications;

use App\Models\Order;
use App\Support\Settings;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class OrderPlaced extends Notification
{
    public function __construct(public readonly Order $order) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $settings = app(Settings::class);
        $order = $this->order->loadMissing('items');

        $message = (new MailMessage)
            ->subject(__('Recibimos tu pedido :reference', ['reference' => $order->reference]))
            ->greeting(__('Hola, :name', ['name' => $order->name]))
            ->line(__('Gracias por tu compra. Este es el resumen de tu pedido:'));

        foreach ($order->items as $item) {
            $message->line('• '.$item->quantity.' × '.$item->name.($item->variant_label ? ' ('.$item->variant_label.')' : '').' — '.$order->money($item->line_total));
        }

        $message->line(__('Envío: :method — :cost', ['method' => $order->shipping_label, 'cost' => $order->money($order->shipping_cost)]))
            ->line('**'.__('Total: :total', ['total' => $order->money($order->total)]).'**')
            ->line(__('Te contactaremos para coordinar el pago. El pedido se prepara cuando el pago esté confirmado.'));

        if ($order->user_id) {
            $message->action(__('Ver mi pedido'), route('account.orders.show', $order));
        }

        return $message->salutation(__('Saludos, :store', ['store' => $settings->get('name')]));
    }
}
