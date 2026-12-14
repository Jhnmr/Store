<?php

namespace App\Services\Payments;

class PayPal extends GatewayPlaceholder
{
    public function key(): string
    {
        return 'paypal';
    }

    public function name(): string
    {
        return 'PayPal';
    }
}
