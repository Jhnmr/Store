<?php

namespace App\Notifications;

use App\Models\SupportTicket;
use App\Services\Support\SupportDesk;
use App\Support\Settings;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;

/** Aviso para el cliente: la tienda respondió su solicitud. */
class SupportReplied extends Notification
{
    public function __construct(public readonly SupportTicket $ticket) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $last = $this->ticket->messages()->where('from_staff', true)->latest('id')->first();

        return (new MailMessage)
            ->subject(__('Respondimos tu solicitud :reference', ['reference' => $this->ticket->reference]))
            ->greeting(__('Hola, :name', ['name' => $this->ticket->name]))
            ->line(__('Esta es nuestra respuesta sobre «:subject»:', ['subject' => $this->ticket->subject]))
            ->line(Str::limit((string) $last?->body, 1500))
            ->action(__('Ver la conversación'), SupportDesk::link($this->ticket))
            ->salutation(__('Saludos, :store', ['store' => app(Settings::class)->get('name')]));
    }
}
