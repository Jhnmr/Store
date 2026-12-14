<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['product_variant_id', 'quantity', 'stock_after', 'reason', 'note', 'user_id'])]
class InventoryMovement extends Model
{
    public const UPDATED_AT = null;

    /** Motivos de movimiento con su descripción. */
    public const REASONS = [
        'initial' => 'Inventario inicial',
        'purchase' => 'Compra o reposición',
        'adjustment' => 'Ajuste por conteo',
        'sale' => 'Venta',
        'return' => 'Devolución de cliente',
        'damage' => 'Dañado o perdido',
        'order_cancelled' => 'Pedido cancelado',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'stock_after' => 'integer',
            'created_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<ProductVariant, $this> */
    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'product_variant_id');
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
