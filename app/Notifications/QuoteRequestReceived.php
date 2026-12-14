<?php

namespace App\Notifications;

use App\Models\QuoteRequest;
use App\Support\Settings;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class QuoteRequestReceived extends Notification
{
    public function __construct(public readonly QuoteRequest $quote) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $store = app(Settings::class)->get('name');

        return (new MailMessage)
            ->subject(__('Recibimos tu solicitud de cotización :reference', ['reference' => $this->quote->reference]))
            ->greeting(__('Hola, :name', ['name' => $this->quote->name]))
            ->line(__('Recibimos tu solicitud de cotización. Te responderemos con el precio lo antes posible.'))
            ->line(__('Código de seguimiento: :reference', ['reference' => $this->quote->reference]))
            ->salutation(__('Saludos, :store', ['store' => $store]));
    }
}
