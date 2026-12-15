<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['token', 'user_id', 'coupon_id'])]
class Cart extends Model
{
    protected static function booted(): void
    {
        // Si el cliente vuelve a tocar el carrito, los recordatorios empiezan de nuevo.
        static::updating(function (Cart $cart) {
            if (! $cart->isDirty('reminders_sent')) {
                $cart->reminders_sent = 0;
                $cart->reminded_at = null;
            }
        });
    }

    protected function casts(): array
    {
        return ['reminders_sent' => 'integer', 'reminded_at' => 'datetime'];
    }

    /** @return HasMany<CartItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(CartItem::class)->orderBy('id');
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Anota un recordatorio enviado sin contarlo como actividad del cliente. */
    public function markReminded(): void
    {
        $this->timestamps = false;
        $this->reminders_sent = $this->reminders_sent + 1;
        $this->reminded_at = now();
        $this->saveQuietly();
        $this->timestamps = true;
    }
}
