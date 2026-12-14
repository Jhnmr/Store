<?php

namespace Database\Seeders;

use App\Models\Country;
use App\Models\Region;
use App\Models\ShippingZone;
use Illuminate\Database\Seeder;

/**
 * Zonas y tarifas de envío de ejemplo (precios inventados, en USD). Cámbialas en
 * el panel → Envíos. Se carga junto con DemoCatalogSeeder.
 */
class DemoShippingSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(RegionsSeeder::class);

        $zones = [
            ['NI', ['es' => 'Managua', 'en' => 'Managua'], ['Managua'], [[2000, 3, '1 día'], [null, 5, '1 día']], 80],
            ['NI', ['es' => 'Pacífico', 'en' => 'Pacific'], ['León', 'Chinandega', 'Masaya', 'Granada', 'Carazo', 'Rivas'], [[2000, 5, '2-3 días'], [null, 8, '2-3 días']], null],
            ['CR', ['es' => 'Gran Área Metropolitana', 'en' => 'Greater Metropolitan Area'], ['San José', 'Heredia', 'Alajuela', 'Cartago'], [[2000, 4, '1-2 días'], [null, 7, '1-2 días']], 100],
        ];

        foreach ($zones as $sort => [$code, $name, $regions, $rates, $freeOver]) {
            $country = Country::query()->where('code', $code)->first();
            if ($country === null || ShippingZone::query()->where('country_id', $country->id)->where('name->es', $name['es'])->exists()) {
                continue;
            }

            $zone = ShippingZone::query()->create(['country_id' => $country->id, 'name' => $name, 'free_over' => $freeOver, 'active' => true, 'sort' => $sort]);
            foreach ($rates as [$max, $price, $time]) {
                $zone->rates()->create(['max_weight_grams' => $max, 'price' => $price, 'delivery_time' => $time]);
            }
            Region::query()->where('country_id', $country->id)->whereIn('name', $regions)->whereNull('shipping_zone_id')->update(['shipping_zone_id' => $zone->id]);
        }
    }
}
