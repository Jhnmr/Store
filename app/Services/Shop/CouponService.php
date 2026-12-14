<?php

namespace App\Services\Shop;

use App\Models\Coupon;
use App\Services\Currency\PriceFormatter;
use App\Support\StoreContext;

/** Reglas para usar un cupón. Devuelve el motivo del rechazo o null si se puede usar. */
class CouponService
{
    public function __construct(
        private readonly PriceFormatter $prices,
        private readonly StoreContext $context,
    ) {}

    public function find(string $code): ?Coupon
    {
        $code = Coupon::normalize($code);

        return $code === '' ? null : Coupon::query()->where('code', $code)->first();
    }

    public function problem(Coupon $coupon, float $subtotal, ?string $email = null): ?string
    {
        if (! $coupon->active
            || ($coupon->starts_at && $coupon->starts_at->isFuture())
            || ($coupon->ends_at && $coupon->ends_at->isPast())) {
            return __('Ese cupón no está vigente.');
        }
        if ($coupon->max_uses !== null && $coupon->used_count >= $coupon->max_uses) {
            return __('Ese cupón ya se agotó.');
        }
        if ($coupon->min_subtotal !== null && $subtotal < (float) $coupon->min_subtotal) {
            return __('Ese cupón pide una compra mínima de :amount.', ['amount' => $this->prices->display((float) $coupon->min_subtotal, $this->context->country())]);
        }
        if ($email !== null && $coupon->max_uses_per_customer !== null
            && $coupon->redemptions()->where('email', mb_strtolower($email))->count() >= $coupon->max_uses_per_customer) {
            return __('Ya usaste ese cupón.');
        }

        return null;
    }
}
