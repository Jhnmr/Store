<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['code', 'name', 'symbol', 'decimals', 'rate', 'auto_update', 'rate_source', 'rate_updated_at'])]
class Currency extends Model
{
    protected function casts(): array
    {
        return [
            'decimals' => 'integer',
            'rate' => 'decimal:6',
            'auto_update' => 'boolean',
            'rate_updated_at' => 'datetime',
        ];
    }

    /** @return HasMany<Country, $this> */
    public function countries(): HasMany
    {
        return $this->hasMany(Country::class);
    }

    /**
     * Fija el tipo de cambio a mano. Desactiva la actualización automática
     * para que el proceso diario no sobrescriba el valor del administrador.
     */
    public function setManualRate(string|float $rate): void
    {
        $this->forceFill([
            'rate' => $rate,
            'auto_update' => false,
            'rate_source' => 'manual',
            'rate_updated_at' => now(),
        ])->save();
    }
}
