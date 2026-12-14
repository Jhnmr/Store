<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'reference', 'product_id', 'user_id', 'name', 'email', 'phone', 'locale', 'country_code', 'location',
    'details', 'preferred_date', 'photos', 'status', 'quoted_amount', 'quote_message', 'quoted_at',
])]
class QuoteRequest extends Model
{
    /** Estados con su nombre para mostrar. */
    public const STATUSES = [
        'new' => 'Nueva',
        'reviewing' => 'En revisión',
        'quoted' => 'Cotizada',
        'accepted' => 'Aceptada',
        'rejected' => 'Rechazada',
        'cancelled' => 'Cancelada',
    ];

    public const MAX_PHOTOS = 3;

    protected function casts(): array
    {
        return [
            'preferred_date' => 'date',
            'photos' => 'array',
            'quoted_amount' => 'decimal:2',
            'quoted_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Product, $this> */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class)->withTrashed();
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function statusLabel(): string
    {
        return __(self::STATUSES[$this->status] ?? $this->status);
    }
}
