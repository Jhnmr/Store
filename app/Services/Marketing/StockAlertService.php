<?php

namespace App\Services\Marketing;

use App\Models\ProductVariant;
use App\Models\StockAlert;
use App\Notifications\BackInStock;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Throwable;

/** Envía los avisos de "ya hay stock" cuando una variante agotada vuelve a tener unidades. */
class StockAlertService
{
    public function notifyIfBackInStock(ProductVariant $variant, int $stockBefore, int $stockAfter): int
    {
        if ($stockBefore > 0 || $stockAfter <= 0) {
            return 0;
        }

        $sent = 0;
        StockAlert::query()->pending()->where('product_variant_id', $variant->id)->with('variant.product')
            ->orderBy('id')->limit(500)->get()
            ->each(function (StockAlert $alert) use (&$sent) {
                try {
                    Notification::route('mail', $alert->email)->notify((new BackInStock($alert))->locale($alert->locale));
                    $alert->forceFill(['notified_at' => now()])->save();
                    $sent++;
                } catch (Throwable $exception) {
                    // Un correo que falla no debe impedir el ajuste de inventario; se reintenta en el próximo reabastecimiento.
                    Log::warning('No se pudo enviar el aviso de stock', ['alert' => $alert->id, 'error' => $exception->getMessage()]);
                }
            });

        return $sent;
    }
}
