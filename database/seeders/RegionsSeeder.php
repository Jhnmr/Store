<?php

namespace Database\Seeders;

use App\Models\Country;
use App\Models\Region;
use Illuminate\Database\Seeder;

/**
 * Departamentos de Nicaragua y provincias de Costa Rica para las direcciones de envío.
 * Para otro país, agrega su lista aquí (o desde el panel, en Zonas de envío).
 */
class RegionsSeeder extends Seeder
{
    public const REGIONS = [
        'NI' => [
            'Boaco', 'Carazo', 'Chinandega', 'Chontales', 'Estelí', 'Granada', 'Jinotega', 'León', 'Madriz',
            'Managua', 'Masaya', 'Matagalpa', 'Nueva Segovia', 'Río San Juan', 'Rivas',
            'Costa Caribe Norte', 'Costa Caribe Sur',
        ],
        'CR' => ['San José', 'Alajuela', 'Cartago', 'Heredia', 'Guanacaste', 'Puntarenas', 'Limón'],
    ];

    public function run(): void
    {
        foreach (self::REGIONS as $code => $names) {
            $country = Country::query()->where('code', $code)->first();
            if ($country === null) {
                continue;
            }

            foreach ($names as $sort => $name) {
                Region::query()->firstOrCreate(['country_id' => $country->id, 'name' => $name], ['sort' => $sort]);
            }
        }
    }
}
