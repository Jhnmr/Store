<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Notifications\StaffAlert;
use App\Services\Catalog\ImageUploader;
use App\Services\Shop\ReceiptPdf;
use App\Support\ActivityLogger;
use App\Support\Notifier;
use App\Support\OrderAccess;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/** Lo que el cliente hace con su pedido después de comprar: ver, subir el comprobante y descargar el PDF. */
class OrderPaymentController extends Controller
{
    /** Enlace firmado del correo: da acceso al pedido en esta sesión (útil para invitados). */
    public function access(Order $order, OrderAccess $access): RedirectResponse
    {
        $access->grant($order);

        return $order->user_id !== null && $order->user_id === auth()->id()
            ? to_route('account.orders.show', $order)
            : to_route('checkout.done', $order);
    }

    public function uploadProof(Request $request, Order $order, OrderAccess $access, ImageUploader $images, Notifier $notifier, ActivityLogger $logger): RedirectResponse
    {
        abort_unless($access->allows($order), 404);

        if (! $order->acceptsPaymentProof()) {
            return back()->withErrors(['proof' => __('Este pedido ya no recibe comprobantes de pago.')]);
        }
        if ($order->paymentProofs()->count() >= 5) {
            return back()->withErrors(['proof' => __('Ya subiste varios comprobantes. Escríbenos si necesitas ayuda.')]);
        }

        $request->validate([
            'proof' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
        ]);

        $file = $request->file('proof');
        // Las imágenes se re-codifican; los PDF se guardan tal cual y solo el personal los descarga.
        $path = $file->getClientOriginalExtension() === 'pdf' || $file->getMimeType() === 'application/pdf'
            ? $file->storeAs('payment-proofs', Str::random(40).'.pdf', 'local')
            : $images->store($file, 'payment-proofs', 2000, 'local');

        $order->paymentProofs()->create([
            'path' => $path,
            'original_name' => Str::limit($file->getClientOriginalName(), 140, ''),
            'status' => 'pending',
        ]);
        $order->update(['payment_status' => 'under_review']);

        $logger->log('order.proof_uploaded', "Comprobante de pago del pedido {$order->reference}", $order);
        $notifier->staff(new StaffAlert(
            __('Comprobante de pago del pedido :reference', ['reference' => $order->reference]),
            [$order->name.' · '.$order->money($order->total), $order->payment_label ?? ''],
            route('admin.orders.show', $order),
        ));

        return back()->with('status', __('Recibimos tu comprobante. Te avisaremos cuando confirmemos el pago.'));
    }

    public function receipt(Order $order, OrderAccess $access, ReceiptPdf $pdf): Response
    {
        abort_unless($access->allows($order), 404);

        return $pdf->download($order);
    }
}
