<?php

namespace App\Services\Shipping;

/** Una forma de entrega disponible, con su costo en la moneda base. */
final class ShippingOption
{
    public function __construct(
        public readonly string $key,
        public readonly string $label,
        public readonly float $cost,
        public readonly ?string $deliveryTime = null,
        public readonly bool $needsAddress = true,
    ) {}
}
