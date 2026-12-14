<?php

namespace App\Console\Commands;

use App\Services\Currency\ExchangeRateException;
use App\Services\Currency\ExchangeRateUpdater;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('rates:update')]
#[Description('Actualiza los tipos de cambio de las monedas con actualización automática')]
class UpdateExchangeRates extends Command
{
    public function handle(ExchangeRateUpdater $updater): int
    {
        try {
            $result = $updater->update();
        } catch (ExchangeRateException $e) {
            $this->error($e->getMessage());
            report($e);

            return self::FAILURE;
        }

        foreach ($result['updated'] as $code => $rate) {
            $this->line("{$code}: {$rate}");
        }

        foreach ($result['missing'] as $code) {
            $this->warn("{$code}: el proveedor no devolvió tipo de cambio; se mantiene el anterior.");
        }

        if ($result['updated'] === [] && $result['missing'] === []) {
            $this->info('No hay monedas con actualización automática.');
        }

        return self::SUCCESS;
    }
}
