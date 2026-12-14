<?php

namespace Database\Seeders;

use App\Models\Country;
use App\Models\Currency;
use App\Models\Language;
use Illuminate\Database\Seeder;

/**
 * Idiomas, monedas y países iniciales. Se puede ejecutar varias veces sin duplicar datos.
 * Para agregar un país o idioma nuevo basta con añadirlo aquí o desde el panel (fase 2).
 */
class LocalizationSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([
            ['code' => 'es', 'name' => 'Español', 'native_name' => 'Español', 'is_default' => true, 'sort' => 1],
            ['code' => 'en', 'name' => 'Inglés', 'native_name' => 'English', 'is_default' => false, 'sort' => 2],
        ] as $language) {
            Language::query()->updateOrCreate(['code' => $language['code']], $language + ['active' => true]);
        }

        // Tipos de cambio aproximados de arranque; el comando rates:update los reemplaza por los del día.
        $currencies = [];
        foreach ([
            ['code' => 'USD', 'name' => 'Dólar estadounidense', 'symbol' => 'US$', 'decimals' => 2, 'rate' => 1, 'auto_update' => false],
            ['code' => 'NIO', 'name' => 'Córdoba nicaragüense', 'symbol' => 'C$', 'decimals' => 2, 'rate' => 36.6243, 'auto_update' => true],
            ['code' => 'CRC', 'name' => 'Colón costarricense', 'symbol' => '₡', 'decimals' => 0, 'rate' => 500, 'auto_update' => true],
        ] as $currency) {
            $existing = Currency::query()->where('code', $currency['code'])->first();

            // No pisar un tipo de cambio que ya se actualizó o que fijó el administrador.
            if ($existing !== null) {
                $existing->fill(collect($currency)->only(['name', 'symbol', 'decimals'])->all())->save();
                $currencies[$currency['code']] = $existing;

                continue;
            }

            $currencies[$currency['code']] = Currency::query()->create($currency + ['rate_source' => 'inicial']);
        }

        foreach ([
            [
                'code' => 'NI',
                'name' => ['es' => 'Nicaragua', 'en' => 'Nicaragua'],
                'currency_id' => $currencies['NIO']->id,
                'default_locale' => 'es',
                'timezone' => 'America/Managua',
                'tax_name' => 'IVA',
                'is_default' => true,
                'sort' => 1,
            ],
            [
                'code' => 'CR',
                'name' => ['es' => 'Costa Rica', 'en' => 'Costa Rica'],
                'currency_id' => $currencies['CRC']->id,
                'default_locale' => 'es',
                'timezone' => 'America/Costa_Rica',
                'tax_name' => 'IVA',
                'is_default' => false,
                'sort' => 2,
            ],
        ] as $country) {
            // tax_rate queda en 0 a propósito: sin registro fiscal no se cobra impuesto (ver docs/DECISIONES.md).
            Country::query()->firstOrCreate(['code' => $country['code']], $country + ['active' => true, 'tax_rate' => 0]);
        }
    }
}
