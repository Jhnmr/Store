<?php

namespace App\Services\Catalog;

use App\Models\ProductVariant;
use RuntimeException;

class InsufficientStockException extends RuntimeException
{
    public function __construct(public readonly ProductVariant $variant, public readonly int $requested)
    {
        parent::__construct("Stock insuficiente para la variante {$variant->id}: hay {$variant->stock}, se pidieron ".abs($requested).'.');
    }
}
