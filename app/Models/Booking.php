<?php

namespace App\Models;

use App\Support\Settings;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'reference', 'product_id', 'user_id', 'name', 'email', 'phone', 'locale', 'location',
    'starts_at', 'ends_at', 'price', 'status', 'customer_note', 'admin_note',
])]
class Booking extends Model
{
    public const STATUSES = [
        'pending' => 'Por confirmar',
        'confirmed' => 'Confirmada',
        'completed' => 'Realizada',
        'cancelled' => 'Cancelada',
    ];

    /** Estados que ocupan el horario. */
    public const BLOCKING_STATUSES = ['pending', 'confirmed'];

    protected function casts(): array
    {
        return [
            'starts_at' => 'immutable_datetime',
            'ends_at' => 'immutable_datetime',
            'price' => 'decimal:2',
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

    /** @param  Builder<self>  $query */
    public function scopeBlocking(Builder $query): void
    {
        $query->whereIn('status', self::BLOCKING_STATUSES);
    }

    /** @param  Builder<self>  $query */
    public function scopeOverlapping(Builder $query, CarbonImmutable $start, CarbonImmutable $end): void
    {
        $query->where('starts_at', '<', $end->utc())->where('ends_at', '>', $start->utc());
    }

    public function statusLabel(): string
    {
        return __(self::STATUSES[$this->status] ?? $this->status);
    }

    /** Inicio en la zona horaria de la tienda. */
    public function localStart(): CarbonImmutable
    {
        return $this->starts_at->setTimezone(self::timezone());
    }

    public function localEnd(): CarbonImmutable
    {
        return $this->ends_at->setTimezone(self::timezone());
    }

    public static function timezone(): string
    {
        return (string) app(Settings::class)->get('bookings.timezone', 'America/Managua');
    }
}
