<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['shipping_zone_id', 'max_weight_grams', 'price', 'delivery_time'])]
class ShippingRate extends Model
{
    protected function casts(): array
    {
        return [
            'max_weight_grams' => 'integer',
            'price' => 'decimal:2',
        ];
    }
}
