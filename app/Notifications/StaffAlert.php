<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Aviso corto para el personal con un enlace al panel. */
class StaffAlert extends Notification
{
    /** @param  list<string>  $lines */
    public function __construct(private readonly string $subject, private readonly array $lines, private readonly string $url) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $message = (new MailMessage)->subject($this->subject);
        foreach ($this->lines as $line) {
            $message->line($line);
        }

        return $message->action(__('Abrir en el panel'), $this->url);
    }
}
