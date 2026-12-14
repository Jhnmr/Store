<?php

namespace App\Services\Shipping;

use App\Models\Country;
use App\Models\Region;

/** Lo que un proveedor necesita para cotizar un envío. Los montos van en la moneda base. */
final class ShippingRequest
{
    public function __construct(
        public readonly Country $country,
        public readonly ?Region $region,
        public readonly int $weightGrams,
        public readonly float $subtotal,
    ) {}
}
