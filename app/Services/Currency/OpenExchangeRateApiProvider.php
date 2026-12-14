<?php

namespace App\Services\Currency;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

/**
 * Proveedor gratuito open.er-api.com (sin clave de API, se actualiza una vez al día).
 */
class OpenExchangeRateApiProvider implements ExchangeRateProvider
{
    public function __construct(
        private readonly string $baseUrl,
        private readonly int $timeout = 10,
    ) {}

    public function latest(string $base, array $codes): array
    {
        try {
            $response = Http::timeout($this->timeout)->acceptJson()->get($this->baseUrl.strtoupper($base));
        } catch (ConnectionException $e) {
            throw new ExchangeRateException('No se pudo conectar con el proveedor de tipos de cambio.', previous: $e);
        }

        if (! $response->successful() || $response->json('result') !== 'success') {
            throw new ExchangeRateException('El proveedor de tipos de cambio respondió con un error.');
        }

        $rates = (array) $response->json('rates', []);
        $result = [];

        foreach ($codes as $code) {
            $code = strtoupper($code);
            if (isset($rates[$code]) && is_numeric($rates[$code]) && $rates[$code] > 0) {
                $result[$code] = (float) $rates[$code];
            }
        }

        return $result;
    }

    public function name(): string
    {
        return 'open.er-api.com';
    }
}
