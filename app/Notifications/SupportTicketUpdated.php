<?php

namespace App\Notifications;

use App\Models\SupportTicket;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;

/** Aviso para la tienda: una solicitud de soporte nueva o una respuesta del cliente. */
class SupportTicketUpdated extends Notification
{
    public function __construct(public readonly SupportTicket $ticket, public readonly bool $isNew) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $last = $this->ticket->messages()->latest('id')->first();

        return (new MailMessage)
            ->subject(($this->isNew ? __('Nueva solicitud de soporte') : __('Respuesta del cliente')).' '.$this->ticket->reference)
            ->line(__(':name escribió sobre «:subject» (:category).', [
                'name' => $this->ticket->name, 'subject' => $this->ticket->subject, 'category' => $this->ticket->categoryLabel(),
            ]))
            ->line(Str::limit((string) $last?->body, 500))
            ->action(__('Responder en el panel'), route('admin.support.show', $this->ticket));
    }
}
