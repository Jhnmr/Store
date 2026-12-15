<?php

namespace App\Services\Catalog;

use App\Models\InventoryMovement;
use App\Models\ProductVariant;
use App\Models\User;
use App\Services\Marketing\StockAlertService;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Única puerta para cambiar el stock: cada cambio queda como un movimiento con
 * su motivo, quién lo hizo y el stock resultante.
 */
class InventoryService
{
    /**
     * @param  int  $quantity  Positivo entra, negativo sale.
     *
     * @throws InsufficientStockException si el stock quedaría negativo
     */
    public function adjust(ProductVariant $variant, int $quantity, string $reason, ?string $note = null, ?User $user = null): InventoryMovement
    {
        if ($quantity === 0) {
            throw new InvalidArgumentException('La cantidad no puede ser 0.');
        }

        if (! array_key_exists($reason, InventoryMovement::REASONS)) {
            throw new InvalidArgumentException("Motivo de inventario desconocido: {$reason}");
        }

        $stockBefore = null;
        $movement = DB::transaction(function () use ($variant, $quantity, $reason, $note, $user, &$stockBefore) {
            // Bloquea la fila para que dos ventas simultáneas no descuenten el mismo stock.
            $locked = ProductVariant::query()->lockForUpdate()->findOrFail($variant->id);
            $stockBefore = (int) $locked->stock;
            $newStock = $locked->stock + $quantity;

            if ($newStock < 0) {
                throw new InsufficientStockException($locked, $quantity);
            }

            $locked->forceFill(['stock' => $newStock])->save();
            $variant->setRawAttributes($locked->getAttributes(), true);

            return InventoryMovement::query()->create([
                'product_variant_id' => $locked->id,
                'quantity' => $quantity,
                'stock_after' => $newStock,
                'reason' => $reason,
                'note' => $note,
                'user_id' => $user?->id,
            ]);
        });

        // Fuera de la transacción: si una variante agotada vuelve a tener stock, se avisa a quien lo pidió.
        // Si el ajuste ocurre dentro de otra transacción (p. ej. al cancelar un pedido), espera a que se confirme.
        DB::afterCommit(fn () => app(StockAlertService::class)->notifyIfBackInStock($variant, $stockBefore, $movement->stock_after));

        return $movement;
    }

    /** Fija el stock a un número exacto (por ejemplo tras un conteo físico). */
    public function setTo(ProductVariant $variant, int $stock, string $reason = 'adjustment', ?string $note = null, ?User $user = null): ?InventoryMovement
    {
        if ($stock < 0) {
            throw new InvalidArgumentException('El stock no puede ser negativo.');
        }

        $difference = $stock - $variant->fresh()->stock;

        return $difference === 0 ? null : $this->adjust($variant, $difference, $reason, $note, $user);
    }
}
