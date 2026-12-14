<?php

namespace App\Services\Currency;

use App\Models\Country;
use App\Models\Currency;
use App\Support\Settings;

/**
 * Convierte y muestra precios. Todos los precios se guardan en la moneda base
 * (USD por defecto) y se muestran en la moneda del país elegido por el cliente.
 */
class PriceFormatter
{
    private ?Currency $baseCurrency = null;

    public function __construct(private readonly Settings $settings) {}

    public function baseCurrency(): ?Currency
    {
        return $this->baseCurrency ??= Currency::query()->where('code', $this->baseCurrencyCode())->first();
    }

    public function baseCurrencyCode(): string
    {
        return strtoupper((string) $this->settings->get('base_currency', 'USD'));
    }

    /** Convierte un monto en moneda base a la moneda indicada, redondeado a sus decimales. */
    public function convert(float|int|string $amountInBase, Currency $currency): float
    {
        if ($currency->code === $this->baseCurrencyCode()) {
            return round((float) $amountInBase, $currency->decimals);
        }

        return round((float) $amountInBase * (float) $currency->rate, $currency->decimals);
    }

    public function formatIn(float|int|string $amount, Currency $currency): string
    {
        return $currency->symbol.' '.number_format((float) $amount, $currency->decimals, '.', ',');
    }

    /**
     * Precio para mostrar al cliente: en la moneda de su país y, si está activado,
     * con el equivalente en moneda base, p. ej. "C$ 3,678.00 · US$ 100.00".
     */
    public function display(float|int|string $amountInBase, ?Country $country): string
    {
        $base = $this->baseCurrency();
        $currency = $country?->currency ?? $base;

        if ($currency === null) {
            return number_format((float) $amountInBase, 2, '.', ',');
        }

        $local = $this->formatIn($this->convert($amountInBase, $currency), $currency);

        if ($base === null || $currency->is($base) || ! $this->settings->get('show_base_equivalent', true)) {
            return $local;
        }

        return $local.' · '.$this->formatIn(round((float) $amountInBase, $base->decimals), $base);
    }
}
