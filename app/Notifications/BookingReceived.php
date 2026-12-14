<?php

namespace App\Notifications;

use App\Models\Booking;
use App\Support\Settings;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class BookingReceived extends Notification
{
    public function __construct(public readonly Booking $booking) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(__('Recibimos tu reserva :reference', ['reference' => $this->booking->reference]))
            ->greeting(__('Hola, :name', ['name' => $this->booking->name]))
            ->line(__('Recibimos tu reserva. Te avisaremos cuando la confirmemos.'))
            ->line(BookingStatusChanged::summary($this->booking))
            ->line(__('Código de seguimiento: :reference', ['reference' => $this->booking->reference]))
            ->salutation(__('Saludos, :store', ['store' => app(Settings::class)->get('name')]));
    }
}
