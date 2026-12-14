<?php

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['country_id', 'name', 'free_over', 'active', 'sort'])]
class ShippingZone extends Model
{
    use HasTranslations;

    protected function casts(): array
    {
        return [
            'name' => 'array',
            'free_over' => 'decimal:2',
            'active' => 'boolean',
        ];
    }

    /** @return BelongsTo<Country, $this> */
    public function country(): BelongsTo
    {
        return $this->belongsTo(Country::class);
    }

    /** @return HasMany<Region, $this> */
    public function regions(): HasMany
    {
        return $this->hasMany(Region::class)->orderBy('sort')->orderBy('name');
    }

    /** @return HasMany<ShippingRate, $this> */
    public function rates(): HasMany
    {
        // Primero los límites más bajos; "sin límite" al final.
        return $this->hasMany(ShippingRate::class)->orderByRaw('max_weight_grams is null')->orderBy('max_weight_grams');
    }

    /** Tarifa que corresponde a un peso: la de menor límite que lo alcance. */
    public function rateFor(int $grams): ?ShippingRate
    {
        $rates = $this->relationLoaded('rates') ? $this->rates : $this->rates()->get();

        return $rates->first(fn (ShippingRate $rate) => $rate->max_weight_grams === null || $rate->max_weight_grams >= $grams);
    }
}
