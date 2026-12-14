<?php

namespace App\Services\Currency;

use App\Models\Currency;
use App\Support\Settings;

class ExchangeRateUpdater
{
    public function __construct(
        private readonly ExchangeRateProvider $provider,
        private readonly Settings $settings,
    ) {}

    /**
     * Actualiza las monedas con actualización automática activada.
     * Las monedas con tipo de cambio manual no se tocan.
     *
     * @return array{updated: array<string, float>, missing: list<string>}
     */
    public function update(): array
    {
        $base = strtoupper((string) $this->settings->get('base_currency', 'USD'));

        $currencies = Currency::query()
            ->where('auto_update', true)
            ->where('code', '!=', $base)
            ->get();

        if ($currencies->isEmpty()) {
            return ['updated' => [], 'missing' => []];
        }

        $rates = $this->provider->latest($base, $currencies->pluck('code')->all());

        $updated = [];
        $missing = [];

        foreach ($currencies as $currency) {
            if (! isset($rates[$currency->code])) {
                $missing[] = $currency->code;

                continue;
            }

            $currency->forceFill([
                'rate' => $rates[$currency->code],
                'rate_source' => $this->provider->name(),
                'rate_updated_at' => now(),
            ])->save();

            $updated[$currency->code] = $rates[$currency->code];
        }

        return ['updated' => $updated, 'missing' => $missing];
    }
}
