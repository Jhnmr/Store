<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'code', 'name', 'currency_id', 'default_locale', 'timezone',
    'tax_rate', 'tax_name', 'prices_include_tax', 'active', 'is_default', 'sort',
])]
class Country extends Model
{
    protected function casts(): array
    {
        return [
            'name' => 'array',
            'tax_rate' => 'decimal:2',
            'prices_include_tax' => 'boolean',
            'active' => 'boolean',
            'is_default' => 'boolean',
            'sort' => 'integer',
        ];
    }

    /** @return BelongsTo<Currency, $this> */
    public function currency(): BelongsTo
    {
        return $this->belongsTo(Currency::class);
    }

    /** @param  Builder<self>  $query */
    public function scopeActive(Builder $query): void
    {
        $query->where('active', true)->orderBy('sort');
    }

    /** Nombre en el idioma actual, con respaldo al idioma de respaldo y luego al primero disponible. */
    public function localizedName(?string $locale = null): string
    {
        $names = $this->name ?? [];
        $locale ??= app()->getLocale();

        return $names[$locale]
            ?? $names[config('app.fallback_locale')]
            ?? (string) reset($names);
    }
}
