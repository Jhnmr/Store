<?php

namespace App\Services\Currency;

interface ExchangeRateProvider
{
    /**
     * Tipos de cambio respecto a la moneda base: unidades de cada moneda por 1 unidad de $base.
     *
     * @param  list<string>  $codes
     * @return array<string, float> p. ej. ['NIO' => 36.78, 'CRC' => 505.1]
     *
     * @throws ExchangeRateException si el proveedor no responde o la respuesta no es válida
     */
    public function latest(string $base, array $codes): array;

    /** Nombre corto que se guarda como origen del tipo de cambio. */
    public function name(): string;
}
