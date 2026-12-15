<?php

namespace App\Notifications;

use App\Models\Order;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Aviso para el transportista: le asignaron un pedido para entregar. */
class DeliveryAssigned extends Notification
{
    public function __construct(public readonly Order $order) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(__('Nueva entrega asignada').' '.$this->order->reference)
            ->line(__('Te asignaron el pedido :reference para entregar a :name.', ['reference' => $this->order->reference, 'name' => $this->order->name]))
            ->line(trim($this->order->address.', '.$this->order->city, ' ,'))
            ->action(__('Ver mis entregas'), route('admin.deliveries.show', $this->order));
    }
}
