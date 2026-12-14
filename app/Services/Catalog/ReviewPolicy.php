<?php

namespace App\Services\Catalog;

use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Support\Settings;

/** Quién puede dejar una reseña y si se marca como compra verificada. */
class ReviewPolicy
{
    /** Estados en los que el pedido ya se pagó. */
    public const PURCHASED_STATUSES = ['paid', 'preparing', 'shipped', 'delivered'];

    public function __construct(private readonly Settings $settings) {}

    public function enabled(): bool
    {
        return (bool) $this->settings->get('reviews.enabled', true);
    }

    public function hasBought(User $user, Product $product): bool
    {
        return Order::query()
            ->where('user_id', $user->id)
            ->whereIn('status', self::PURCHASED_STATUSES)
            ->whereHas('items', fn ($query) => $query->where('product_id', $product->id))
            ->exists();
    }

    public function canReview(?User $user, Product $product): bool
    {
        if (! $this->enabled() || $user === null || ! $user->hasVerifiedEmail() || $product->isService()) {
            return false;
        }

        return ! $this->settings->get('reviews.require_purchase', true) || $this->hasBought($user, $product);
    }
}
