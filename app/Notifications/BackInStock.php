<?php

namespace App\Notifications;

use App\Models\StockAlert;
use App\Support\Settings;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** "Ya llegó": el producto que el cliente esperaba vuelve a tener stock. */
class BackInStock extends Notification
{
    public function __construct(public readonly StockAlert $alert) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $variant = $this->alert->variant;
        $product = $variant->product;
        $name = $product->translate('name').(($label = $variant->label()) ? ' ('.$label.')' : '');

        return (new MailMessage)
            ->subject(__('Ya hay stock: :product', ['product' => $product->translate('name')]))
            ->line(__('Buenas noticias: :product ya está disponible otra vez.', ['product' => $name]))
            ->line(__('Las unidades son limitadas, así que te recomendamos no esperar mucho.'))
            ->action(__('Ver el producto'), route('catalog.product', $product))
            ->line(__('Te avisamos una sola vez. Si ya no te interesa, no tienes que hacer nada.'))
            ->salutation(__('Saludos, :store', ['store' => app(Settings::class)->get('name')]));
    }
}
