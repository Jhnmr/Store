<?php

namespace App\Models;

use App\Models\Concerns\HasRevisions;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['code', 'type', 'value', 'min_subtotal', 'starts_at', 'ends_at', 'max_uses', 'max_uses_per_customer', 'active', 'note'])]
class Coupon extends Model
{
    use HasRevisions;

    public const TYPES = [
        'percent' => 'Porcentaje del subtotal',
        'fixed' => 'Monto fijo',
        'free_shipping' => 'Envío gratis',
    ];

    protected function casts(): array
    {
        return [
            'value' => 'decimal:2',
            'min_subtotal' => 'decimal:2',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'active' => 'boolean',
        ];
    }

    public static function normalize(string $code): string
    {
        return mb_strtoupper(trim($code));
    }

    /** @return HasMany<CouponRedemption, $this> */
    public function redemptions(): HasMany
    {
        return $this->hasMany(CouponRedemption::class);
    }

    public function typeLabel(): string
    {
        return __(self::TYPES[$this->type] ?? $this->type);
    }

    /** Descuento sobre el subtotal (moneda base), sin pasar del subtotal. */
    public function discountFor(float $subtotal): float
    {
        $discount = match ($this->type) {
            'percent' => $subtotal * min(100, (float) $this->value) / 100,
            'fixed' => (float) $this->value,
            default => 0.0,
        };

        return round(min($subtotal, max(0, $discount)), 2);
    }

    public function freeShipping(): bool
    {
        return $this->type === 'free_shipping';
    }

    /** @return list<string> */
    public function revisionFields(): array
    {
        return ['code', 'type', 'value', 'min_subtotal', 'starts_at', 'ends_at', 'max_uses', 'max_uses_per_customer', 'active', 'note'];
    }
}
