<?php

namespace App\Notifications;

use App\Models\CartItem;
use App\Models\Coupon;
use App\Services\Currency\PriceFormatter;
use App\Support\Settings;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\URL;

/** "Dejaste productos en tu carrito": primer y segundo recordatorio (el segundo puede traer un cupón). */
class CartReminder extends Notification
{
    /** @param  Collection<int, CartItem>  $items */
    public function __construct(
        public readonly Collection $items,
        public readonly int $stage,
        public readonly ?Coupon $coupon = null,
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $settings = app(Settings::class);
        $mail = (new MailMessage)
            ->subject($this->stage === 1 ? __('Dejaste productos en tu carrito') : __('Tu carrito te sigue esperando'))
            ->greeting(__('Hola, :name', ['name' => $notifiable->name]))
            ->line(__('Guardamos lo que elegiste en :store:', ['store' => $settings->get('name')]));

        foreach ($this->items->take(5) as $item) {
            $label = $item->variant->label();
            $mail->line('• '.$item->quantity.' × '.$item->variant->product->translate('name').($label !== '' ? ' ('.$label.')' : ''));
        }
        if ($this->items->count() > 5) {
            $mail->line(trans_choice('…y :count producto más.|…y :count productos más.', $this->items->count() - 5, ['count' => $this->items->count() - 5]));
        }

        if ($this->coupon !== null) {
            $discount = match ($this->coupon->type) {
                'percent' => __(':value % de descuento', ['value' => rtrim(rtrim(number_format((float) $this->coupon->value, 2, '.', ''), '0'), '.')]),
                'fixed' => __(':amount de descuento', ['amount' => app(PriceFormatter::class)->display((float) $this->coupon->value, null)]),
                default => __('envío gratis'),
            };
            $mail->line(__('Usa el cupón :code al pagar y obtén :discount.', ['code' => $this->coupon->code, 'discount' => $discount]));
        }

        return $mail
            ->line(__('Las unidades no están apartadas, así que pueden agotarse.'))
            ->action(__('Ver mi carrito'), route('cart.show'))
            ->line(__('¿No quieres recibir estos recordatorios? [Dejar de recibirlos](:url).', [
                'url' => URL::signedRoute('cart-reminders.unsubscribe', ['user' => $notifiable->id]),
            ]))
            ->salutation(__('Saludos, :store', ['store' => $settings->get('name')]));
    }
}
