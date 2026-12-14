<?php

namespace App\Services\Payments;

class Pagadito extends GatewayPlaceholder
{
    public function key(): string
    {
        return 'pagadito';
    }

    public function name(): string
    {
        return 'Pagadito';
    }
}
