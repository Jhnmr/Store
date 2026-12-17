<?php

namespace Database\Seeders;

use App\Models\BusinessHour;
use App\Models\Category;
use App\Models\Product;
use App\Services\Catalog\VariantSynchronizer;
use App\Support\Slugger;
use Illuminate\Database\Seeder;

/**
 * Servicios de ejemplo (cotización y reserva) y un horario de atención inicial.
 * No se ejecuta con db:seed; se carga a propósito con:
 *   php artisan db:seed --class=DemoServicesSeeder
 */
class DemoServicesSeeder extends Seeder
{
    public function run(VariantSynchronizer $variants): void
    {
        if (! BusinessHour::query()->exists()) {
            foreach ([1, 2, 3, 4, 5] as $weekday) {
                BusinessHour::query()->create(['weekday' => $weekday, 'opens_at' => '08:00', 'closes_at' => '12:00']);
                BusinessHour::query()->create(['weekday' => $weekday, 'opens_at' => '13:00', 'closes_at' => '17:00']);
            }
            BusinessHour::query()->create(['weekday' => 6, 'opens_at' => '08:00', 'closes_at' => '12:00']);
        }

        $category = Category::query()->where('name->es', 'Servicios')->whereNull('parent_id')->first()
            ?? Category::query()->create([
                'name' => ['es' => 'Servicios', 'en' => 'Services'],
                'slug' => Slugger::unique(Category::class, 'Servicios'),
                'image' => DemoCatalogSeeder::image('categories/demo-servicios.webp', '#bc6c25', 'house'),
                'active' => true,
                'sort' => 10,
            ]);

        $services = [
            [['es' => 'Repello y afinado de paredes', 'en' => 'Wall plastering and finishing'], 'quote', null, 8.00,
                ['es' => 'Precio por metro cuadrado. Envíanos medidas y fotos para cotizar.', 'en' => 'Price per square meter. Send us measurements and photos for a quote.']],
            [['es' => 'Instalación de cerámica', 'en' => 'Tile installation'], 'both', 240, 60.00,
                ['es' => 'Reserva una visita de medio día o pide una cotización para trabajos grandes.', 'en' => 'Book a half-day visit or ask for a quote for larger jobs.']],
            [['es' => 'Visita de evaluación', 'en' => 'Assessment visit'], 'booking', 60, 15.00,
                ['es' => 'Revisamos el lugar y te damos un presupuesto en sitio.', 'en' => 'We inspect the place and give you an on-site estimate.']],
        ];

        foreach ($services as [$name, $mode, $duration, $price, $summary]) {
            if (Product::withTrashed()->where('name->es', $name['es'])->exists()) {
                continue;
            }

            $product = Product::query()->create([
                'type' => Product::TYPE_SERVICE,
                'service_mode' => $mode,
                'duration_minutes' => $duration,
                'category_id' => $category->id,
                'name' => $name,
                'slug' => Slugger::unique(Product::class, $name['es']),
                'short_description' => $summary,
                'price' => $price,
                'track_inventory' => false,
                'active' => true,
                'featured' => $mode !== 'quote',
            ]);
            $variants->sync($product, []);
            $palette = ['#bc6c25', '#577590', '#6a994e', '#9d4edd'];
            $product->images()->create(['path' => DemoCatalogSeeder::image("products/demo-{$product->id}-0.webp", $palette[$product->id % 4], 'house'), 'sort' => 0]);
        }
    }
}
