<?php

namespace App\Notifications;

use App\Models\Order;
use App\Services\Schedule\WorkCalendar;
use App\Support\Settings;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\URL;

class OrderPlaced extends Notification
{
    public function __construct(public readonly Order $order) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $settings = app(Settings::class);
        $order = $this->order->loadMissing('items');

        $message = (new MailMessage)
            ->subject(__('Recibimos tu pedido :reference', ['reference' => $order->reference]))
            ->greeting(__('Hola, :name', ['name' => $order->name]))
            ->line(__('Gracias por tu compra. Este es el resumen de tu pedido:'));

        foreach ($order->items as $item) {
            $message->line('• '.$item->quantity.' × '.$item->name.($item->variant_label ? ' ('.$item->variant_label.')' : '').' — '.$order->money($item->line_total));
        }

        if ((float) $order->discount_amount > 0) {
            $message->line(__('Descuento (:code): -:amount', ['code' => $order->coupon_code, 'amount' => $order->money($order->discount_amount)]));
        }
        $message->line(__('Envío: :method — :cost', ['method' => $order->shipping_label, 'cost' => $order->money($order->shipping_cost)]))
            ->line('**'.__('Total: :total', ['total' => $order->money($order->total)]).'**');

        if ($order->payment_label) {
            $message->line(__('Forma de pago: :method', ['method' => $order->payment_label]));
        }
        foreach (array_filter(array_map('trim', preg_split('/\R/', (string) $order->payment_instructions))) as $line) {
            $message->line($line);
        }
        $message->line($order->acceptsPaymentProof()
            ? __('Cuando pagues, sube el comprobante desde el enlace de abajo. Preparamos el pedido al confirmar el pago.')
            : __('Te contactaremos para coordinar el pago y la entrega.'));

        if ($reviewNote = app(WorkCalendar::class)->afterOrderMessage()) {
            $message->line($reviewNote);
        }

        if ($order->trackingUrl()) {
            $message->line(__('Tu código de seguimiento es :code. Síguelo en :link', ['code' => $order->tracking_code, 'link' => $order->trackingUrl()]));
        }

        // Enlace firmado: sirve también a quien compró sin cuenta.
        $message->action(__('Ver mi pedido'), URL::temporarySignedRoute('orders.access', now()->addDays(30), $order));

        return $message->salutation(__('Saludos, :store', ['store' => $settings->get('name')]));
    }
}
