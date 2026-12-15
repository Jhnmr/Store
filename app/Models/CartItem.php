<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['cart_id', 'product_variant_id', 'quantity'])]
class CartItem extends Model
{
    protected static function booted(): void
    {
        // Agregar, cambiar o quitar productos cuenta como actividad: los recordatorios empiezan de nuevo.
        $activity = fn (CartItem $item) => Cart::query()->whereKey($item->cart_id)
            ->update(['updated_at' => now(), 'reminders_sent' => 0, 'reminded_at' => null]);
        static::saved($activity);
        static::deleted($activity);
    }

    protected function casts(): array
    {
        return ['quantity' => 'integer'];
    }

    /** @return BelongsTo<Cart, $this> */
    public function cart(): BelongsTo
    {
        return $this->belongsTo(Cart::class);
    }

    /** @return BelongsTo<ProductVariant, $this> */
    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'product_variant_id');
    }

    public function unitPrice(): string
    {
        return $this->variant->effectivePrice();
    }

    public function lineTotal(): string
    {
        return number_format((float) $this->unitPrice() * $this->quantity, 2, '.', '');
    }
}
