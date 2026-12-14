<?php

namespace App\Notifications;

use App\Models\Booking;
use App\Support\Settings;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class BookingStatusChanged extends Notification
{
    public function __construct(public readonly Booking $booking) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $line = match ($this->booking->status) {
            'confirmed' => __('Tu reserva está confirmada. Te esperamos.'),
            'cancelled' => __('Tu reserva fue cancelada. Si fue un error, contáctanos para buscar otra fecha.'),
            'completed' => __('Gracias por confiar en nosotros. Tu servicio quedó registrado como realizado.'),
            default => __('Tu reserva cambió de estado: :status', ['status' => $this->booking->statusLabel()]),
        };

        $message = (new MailMessage)
            ->subject(__('Reserva :reference: :status', ['reference' => $this->booking->reference, 'status' => $this->booking->statusLabel()]))
            ->greeting(__('Hola, :name', ['name' => $this->booking->name]))
            ->line($line)
            ->line(self::summary($this->booking));

        if ($this->booking->admin_note) {
            $message->line($this->booking->admin_note);
        }

        return $message->salutation(__('Saludos, :store', ['store' => app(Settings::class)->get('name')]));
    }

    /** "Servicio: Repello · 20/12/2026 09:00 (America/Managua)" */
    public static function summary(Booking $booking): string
    {
        return __(':service · :date (:timezone)', [
            'service' => $booking->product?->translate('name'),
            'date' => $booking->localStart()->format('d/m/Y H:i'),
            'timezone' => Booking::timezone(),
        ]);
    }
}
