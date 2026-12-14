<?php

namespace App\Services\Shop;

use App\Models\Booking;
use App\Models\Order;
use App\Support\Settings;
use Barryvdh\DomPDF\Facade\Pdf;
use Symfony\Component\HttpFoundation\Response;

/**
 * Comprobante del pedido en PDF. No es una factura: sirve como constancia de la
 * compra mientras el negocio no emita facturas legales.
 */
class ReceiptPdf
{
    public function __construct(private readonly Settings $settings) {}

    public function download(Order $order): Response
    {
        $previous = app()->getLocale();
        app()->setLocale($order->locale);

        try {
            $pdf = Pdf::loadView('pdf.receipt', [
                'order' => $order->load('items'),
                'store' => [
                    'name' => $this->settings->get('name'),
                    'email' => $this->settings->get('contact.email'),
                    'phone' => $this->settings->get('contact.phone'),
                    'address' => $this->settings->get('contact.address'),
                    'color' => $this->settings->get('theme.primary_color', '#0d6efd'),
                ],
                'date' => $order->created_at->setTimezone(Booking::timezone()),
            ])->setPaper('letter');

            return $pdf->download(__('comprobante').'-'.$order->reference.'.pdf');
        } finally {
            app()->setLocale($previous);
        }
    }
}
