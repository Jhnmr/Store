<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use App\Services\Catalog\InventoryService;
use App\Services\Catalog\VariantSynchronizer;
use App\Support\Slugger;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Catálogo de ejemplo (ropa y calzado) para probar la tienda.
 * No se ejecuta con db:seed; se carga a propósito con:
 *   php artisan db:seed --class=DemoCatalogSeeder
 * Las imágenes son ilustraciones de colores generadas aquí mismo.
 */
class DemoCatalogSeeder extends Seeder
{
    public function run(VariantSynchronizer $variants, InventoryService $inventory): void
    {
        $this->call(DemoShippingSeeder::class);

        $ropa = $this->category(['es' => 'Ropa', 'en' => 'Clothing'], null, 1, '#3d5a80');
        $camisetas = $this->category(['es' => 'Camisetas', 'en' => 'T-shirts'], $ropa, 1);
        $pantalones = $this->category(['es' => 'Pantalones', 'en' => 'Pants'], $ropa, 2);
        $calzado = $this->category(['es' => 'Calzado', 'en' => 'Footwear'], null, 2, '#9c6644');
        $tenis = $this->category(['es' => 'Tenis', 'en' => 'Sneakers'], $calzado, 1);
        $sandalias = $this->category(['es' => 'Sandalias', 'en' => 'Sandals'], $calzado, 2);
        $accesorios = $this->category(['es' => 'Accesorios', 'en' => 'Accessories'], null, 3, '#6a994e');

        $sizes = ['name' => ['es' => 'Talla', 'en' => 'Size'], 'values' => [['es' => 'S'], ['es' => 'M'], ['es' => 'L'], ['es' => 'XL']]];
        $shoeSizes = ['name' => ['es' => 'Talla', 'en' => 'Size'], 'values' => array_map(fn ($size) => ['es' => (string) $size], range(36, 43))];
        $colors = fn (array $names) => ['name' => ['es' => 'Color', 'en' => 'Color'], 'values' => array_map(fn ($pair) => ['es' => $pair[0], 'en' => $pair[1]], $names)];

        $catalog = [
            [$camisetas, ['es' => 'Camiseta básica de algodón', 'en' => 'Basic cotton T-shirt'], 12.99, null, 'Nativa', 180, true,
                [$colors([['Blanco', 'White'], ['Negro', 'Black'], ['Azul marino', 'Navy']]), $sizes], ['#f1f1f1', '#222222', '#1d3557']],
            [$camisetas, ['es' => 'Camiseta estampada', 'en' => 'Graphic T-shirt'], 16.50, 19.99, 'Nativa', 190, true,
                [$sizes], ['#e76f51']],
            [$camisetas, ['es' => 'Polo clásico', 'en' => 'Classic polo shirt'], 22.00, null, 'Costa', 230, false,
                [$colors([['Verde', 'Green'], ['Gris', 'Grey']]), $sizes], ['#2a9d8f', '#8d99ae']],
            [$pantalones, ['es' => 'Jeans corte recto', 'en' => 'Straight-fit jeans'], 34.90, null, 'Denim Co.', 650, true,
                [['name' => ['es' => 'Cintura', 'en' => 'Waist'], 'values' => array_map(fn ($size) => ['es' => (string) $size], [28, 30, 32, 34, 36])]], ['#457b9d']],
            [$pantalones, ['es' => 'Pantalón chino', 'en' => 'Chino pants'], 29.00, 35.00, 'Costa', 520, false,
                [$colors([['Beige', 'Beige'], ['Azul', 'Blue']]), $sizes], ['#d4a373', '#264653']],
            [$tenis, ['es' => 'Tenis urbanos', 'en' => 'Urban sneakers'], 49.99, null, 'Paso', 900, true,
                [$colors([['Blanco', 'White'], ['Negro', 'Black']]), $shoeSizes], ['#fafafa', '#1b1b1b']],
            [$tenis, ['es' => 'Tenis para correr', 'en' => 'Running shoes'], 64.00, 72.00, 'Paso', 780, false,
                [$shoeSizes], ['#ef476f']],
            [$sandalias, ['es' => 'Sandalias de playa', 'en' => 'Beach sandals'], 9.99, null, 'Costa', 300, false,
                [$colors([['Amarillo', 'Yellow'], ['Celeste', 'Light blue']]), $shoeSizes], ['#ffd166', '#90e0ef']],
            [$accesorios, ['es' => 'Gorra bordada', 'en' => 'Embroidered cap'], 14.00, null, 'Nativa', 120, true,
                [], ['#9b2226']],
            [$accesorios, ['es' => 'Mochila de lona', 'en' => 'Canvas backpack'], 39.50, null, 'Denim Co.', 800, false,
                [], ['#606c38']],
        ];

        foreach ($catalog as [$category, $name, $price, $compareAt, $brand, $grams, $featured, $options, $palette]) {
            if (Product::withTrashed()->where('name->es', $name['es'])->exists()) {
                continue;
            }

            $product = Product::query()->create([
                'type' => Product::TYPE_PHYSICAL,
                'category_id' => $category->id,
                'name' => $name,
                'slug' => Slugger::unique(Product::class, $name['es']),
                'short_description' => [
                    'es' => 'Producto de ejemplo para probar la tienda.',
                    'en' => 'Sample product to try out the store.',
                ],
                'description' => [
                    'es' => "Este es un producto de demostración.\nCámbialo o elimínalo desde el panel.",
                    'en' => "This is a demo product.\nChange or delete it from the admin panel.",
                ],
                'price' => $price,
                'compare_at_price' => $compareAt,
                'brand' => $brand,
                'weight_grams' => $grams,
                'track_inventory' => true,
                'active' => true,
                'featured' => $featured,
            ]);

            $variants->sync($product, $options);

            foreach ($palette as $index => $color) {
                $product->images()->create(['path' => $this->image("products/demo-{$product->id}-{$index}.webp", $color), 'sort' => $index]);
            }

            foreach ($product->variants()->get() as $variant) {
                $stock = random_int(0, 12);
                if ($stock > 0) {
                    $inventory->adjust($variant, $stock, 'initial', 'Datos de ejemplo');
                }
            }
        }
    }

    /** @param  array<string, string>  $name */
    private function category(array $name, ?Category $parent, int $sort, ?string $color = null): Category
    {
        $existing = Category::query()->where('name->es', $name['es'])->where('parent_id', $parent?->id)->first();
        if ($existing) {
            return $existing;
        }

        return Category::query()->create([
            'parent_id' => $parent?->id,
            'name' => $name,
            'slug' => Slugger::unique(Category::class, $name['es']),
            'image' => $color ? $this->image('categories/demo-'.Str::slug($name['es']).'.webp', $color) : null,
            'active' => true,
            'sort' => $sort,
        ]);
    }

    /** Ilustración simple: fondo suave y una figura del color indicado. */
    private function image(string $path, string $hex): string
    {
        [$r, $g, $b] = sscanf($hex, '#%02x%02x%02x');
        $size = 800;
        $canvas = imagecreatetruecolor($size, $size);
        imagefill($canvas, 0, 0, imagecolorallocate($canvas, (int) (230 + $r * 0.1), (int) (230 + $g * 0.1), (int) (230 + $b * 0.1)));
        imagefilledellipse($canvas, $size / 2, $size / 2 + 40, 560, 80, imagecolorallocatealpha($canvas, 0, 0, 0, 100));
        imagefilledrectangle($canvas, 230, 220, 570, 600, imagecolorallocate($canvas, $r, $g, $b));
        imagefilledellipse($canvas, 400, 220, 340, 120, imagecolorallocate($canvas, $r, $g, $b));

        ob_start();
        imagewebp($canvas, null, 80);
        $bytes = (string) ob_get_clean();

        Storage::disk('public')->put($path, $bytes);

        return $path;
    }
}
