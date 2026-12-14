<?php

namespace App\Notifications;

use App\Models\Order;
use App\Support\Settings;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\URL;

class PaymentProofRejected extends Notification
{
    public function __construct(public readonly Order $order, public readonly string $reason) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(__('Revisa el pago de tu pedido :reference', ['reference' => $this->order->reference]))
            ->greeting(__('Hola, :name', ['name' => $this->order->name]))
            ->line(__('No pudimos confirmar el pago con el comprobante que enviaste.'))
            ->line(__('Motivo: :reason', ['reason' => $this->reason]))
            ->action(__('Subir otro comprobante'), URL::temporarySignedRoute('orders.access', now()->addDays(30), $this->order))
            ->salutation(__('Saludos, :store', ['store' => app(Settings::class)->get('name')]));
    }
}
