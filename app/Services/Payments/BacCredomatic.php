<?php

namespace App\Services\Payments;

class BacCredomatic extends GatewayPlaceholder
{
    public function key(): string
    {
        return 'bac_credomatic';
    }

    public function name(): string
    {
        return 'BAC Credomatic';
    }
}
