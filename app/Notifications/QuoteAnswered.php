<?php

namespace App\Notifications;

use App\Models\Country;
use App\Models\QuoteRequest;
use App\Services\Currency\PriceFormatter;
use App\Support\Settings;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class QuoteAnswered extends Notification
{
    public function __construct(public readonly QuoteRequest $quote) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $settings = app(Settings::class);
        $country = $this->quote->country_code ? Country::query()->where('code', $this->quote->country_code)->first() : null;
        $amount = app(PriceFormatter::class)->display($this->quote->quoted_amount, $country);

        $message = (new MailMessage)
            ->subject(__('Tu cotización :reference', ['reference' => $this->quote->reference]))
            ->greeting(__('Hola, :name', ['name' => $this->quote->name]))
            ->line(__('Esta es nuestra cotización para tu solicitud:'))
            ->line('**'.$amount.'**');

        if ($this->quote->quote_message) {
            $message->line($this->quote->quote_message);
        }

        $contact = $settings->get('contact.whatsapp') ?: $settings->get('contact.phone') ?: $settings->get('contact.email');
        if ($contact) {
            $message->line(__('Para aceptarla o hacer preguntas, contáctanos: :contact', ['contact' => $contact]));
        }

        return $message->salutation(__('Saludos, :store', ['store' => $settings->get('name')]));
    }
}
