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

        $ropa = $this->category(['es' => 'Ropa', 'en' => 'Clothing'], null, 1, '#3d5a80', 'tshirt');
        $camisetas = $this->category(['es' => 'Camisetas', 'en' => 'T-shirts'], $ropa, 1);
        $pantalones = $this->category(['es' => 'Pantalones', 'en' => 'Pants'], $ropa, 2);
        $calzado = $this->category(['es' => 'Calzado', 'en' => 'Footwear'], null, 2, '#9c6644', 'sneaker');
        $tenis = $this->category(['es' => 'Tenis', 'en' => 'Sneakers'], $calzado, 1);
        $sandalias = $this->category(['es' => 'Sandalias', 'en' => 'Sandals'], $calzado, 2);
        $accesorios = $this->category(['es' => 'Accesorios', 'en' => 'Accessories'], null, 3, '#6a994e', 'backpack');

        $sizes = ['name' => ['es' => 'Talla', 'en' => 'Size'], 'values' => [['es' => 'S'], ['es' => 'M'], ['es' => 'L'], ['es' => 'XL']]];
        $shoeSizes = ['name' => ['es' => 'Talla', 'en' => 'Size'], 'values' => array_map(fn ($size) => ['es' => (string) $size], range(36, 43))];
        $colors = fn (array $names) => ['name' => ['es' => 'Color', 'en' => 'Color'], 'values' => array_map(fn ($pair) => ['es' => $pair[0], 'en' => $pair[1]], $names)];

        $catalog = [
            [$camisetas, ['es' => 'Camiseta básica de algodón', 'en' => 'Basic cotton T-shirt'], 12.99, null, 'Nativa', 180, true,
                [$colors([['Blanco', 'White'], ['Negro', 'Black'], ['Azul marino', 'Navy']]), $sizes], ['#f1f1f1', '#222222', '#1d3557'], 'tshirt'],
            [$camisetas, ['es' => 'Camiseta estampada', 'en' => 'Graphic T-shirt'], 16.50, 19.99, 'Nativa', 190, true,
                [$sizes], ['#e76f51'], 'tshirt'],
            [$camisetas, ['es' => 'Polo clásico', 'en' => 'Classic polo shirt'], 22.00, null, 'Costa', 230, false,
                [$colors([['Verde', 'Green'], ['Gris', 'Grey']]), $sizes], ['#2a9d8f', '#8d99ae'], 'polo'],
            [$pantalones, ['es' => 'Jeans corte recto', 'en' => 'Straight-fit jeans'], 34.90, null, 'Denim Co.', 650, true,
                [['name' => ['es' => 'Cintura', 'en' => 'Waist'], 'values' => array_map(fn ($size) => ['es' => (string) $size], [28, 30, 32, 34, 36])]], ['#457b9d'], 'pants'],
            [$pantalones, ['es' => 'Pantalón chino', 'en' => 'Chino pants'], 29.00, 35.00, 'Costa', 520, false,
                [$colors([['Beige', 'Beige'], ['Azul', 'Blue']]), $sizes], ['#d4a373', '#264653'], 'pants'],
            [$tenis, ['es' => 'Tenis urbanos', 'en' => 'Urban sneakers'], 49.99, null, 'Paso', 900, true,
                [$colors([['Blanco', 'White'], ['Negro', 'Black']]), $shoeSizes], ['#fafafa', '#1b1b1b'], 'sneaker'],
            [$tenis, ['es' => 'Tenis para correr', 'en' => 'Running shoes'], 64.00, 72.00, 'Paso', 780, false,
                [$shoeSizes], ['#ef476f'], 'sneaker'],
            [$sandalias, ['es' => 'Sandalias de playa', 'en' => 'Beach sandals'], 9.99, null, 'Costa', 300, false,
                [$colors([['Amarillo', 'Yellow'], ['Celeste', 'Light blue']]), $shoeSizes], ['#ffd166', '#90e0ef'], 'sandal'],
            [$accesorios, ['es' => 'Gorra bordada', 'en' => 'Embroidered cap'], 14.00, null, 'Nativa', 120, true,
                [], ['#9b2226'], 'cap'],
            [$accesorios, ['es' => 'Mochila de lona', 'en' => 'Canvas backpack'], 39.50, null, 'Denim Co.', 800, false,
                [], ['#606c38'], 'backpack'],
        ];

        foreach ($catalog as [$category, $name, $price, $compareAt, $brand, $grams, $featured, $options, $palette, $shape]) {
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
                $product->images()->create(['path' => self::image("products/demo-{$product->id}-{$index}.webp", $color, $shape), 'sort' => $index]);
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
    private function category(array $name, ?Category $parent, int $sort, ?string $color = null, string $shape = 'tshirt'): Category
    {
        $existing = Category::query()->where('name->es', $name['es'])->where('parent_id', $parent?->id)->first();
        if ($existing) {
            return $existing;
        }

        return Category::query()->create([
            'parent_id' => $parent?->id,
            'name' => $name,
            'slug' => Slugger::unique(Category::class, $name['es']),
            'image' => $color ? self::image('categories/demo-'.Str::slug($name['es']).'.webp', $color, $shape) : null,
            'active' => true,
            'sort' => $sort,
        ]);
    }

    /** Ilustración de la prenda o accesorio, del color indicado, sobre un fondo suave. */
    public static function image(string $path, string $hex, string $shape = 'tshirt'): string
    {
        $size = 800;
        [$r, $g, $b] = sscanf($hex, '#%02x%02x%02x');
        $canvas = imagecreatetruecolor($size, $size);
        imageantialias($canvas, true);

        // Fondo: degradado vertical muy suave con el tono de la prenda.
        for ($y = 0; $y < $size; $y++) {
            $t = $y / $size;
            $mix = fn (int $c) => (int) (238 + $c * 0.06 - $t * 14);
            imageline($canvas, 0, $y, $size, $y, imagecolorallocate($canvas, $mix($r), $mix($g), $mix($b)));
        }
        $bg = imagecolorat($canvas, 400, 170);

        $light = ($r * 299 + $g * 587 + $b * 114) / 1000 > 200;
        $shade = fn (float $f) => imagecolorallocate($canvas, (int) ($r * $f), (int) ($g * $f), (int) ($b * $f));
        $main = imagecolorallocate($canvas, $r, $g, $b);
        $dark = $shade($light ? 0.78 : 0.7);
        $line = $light ? imagecolorallocate($canvas, 200, 200, 200) : $shade(0.55);
        $white = imagecolorallocate($canvas, 248, 248, 246);

        // Sombra en el piso.
        $floor = ['sneaker' => 600, 'cap' => 530][$shape] ?? 690;
        imagefilledellipse($canvas, 400, $floor, 520, 50, imagecolorallocatealpha($canvas, 0, 0, 0, 110));

        $poly = function (array $points, int $color) use ($canvas, $line) {
            imagefilledpolygon($canvas, $points, $color);
            imagesetthickness($canvas, 3);
            imagepolygon($canvas, $points, $line);
            imagesetthickness($canvas, 1);
        };

        switch ($shape) {
            case 'tshirt':
            case 'polo':
                $poly([300, 160, 230, 185, 110, 300, 180, 380, 255, 320, 255, 660, 545, 660, 545, 320, 620, 380, 690, 300, 570, 185, 500, 160], $main);
                if ($shape === 'polo') {
                    $poly([330, 150, 400, 235, 345, 255, 300, 165], $dark);
                    $poly([470, 150, 400, 235, 455, 255, 500, 165], $dark);
                    foreach ([270, 310] as $y) {
                        imagefilledellipse($canvas, 400, $y, 14, 14, $white);
                    }
                } else {
                    imagefilledellipse($canvas, 400, 158, 200, 90, $bg);
                    imagesetthickness($canvas, 8);
                    imagearc($canvas, 400, 158, 200, 90, 0, 180, $dark);
                    imagesetthickness($canvas, 1);
                }
                break;

            case 'pants':
                $poly([270, 150, 530, 150, 570, 670, 440, 670, 400, 310, 360, 670, 230, 670], $main);
                $poly([270, 150, 530, 150, 534, 200, 266, 200], $dark);
                imagesetthickness($canvas, 3);
                imageline($canvas, 400, 200, 400, 300, $line);
                imagesetthickness($canvas, 1);
                foreach ([300, 400, 500] as $x) {
                    imagefilledrectangle($canvas, $x - 6, 150, $x + 6, 200, $shade(0.55));
                }
                break;

            case 'sneaker':
                $poly([150, 520, 175, 400, 300, 360, 400, 270, 500, 280, 545, 380, 670, 430, 680, 520], $main);
                $poly([140, 520, 690, 520, 690, 575, 140, 575], $light ? imagecolorallocate($canvas, 60, 60, 60) : $white);
                $poly([400, 270, 500, 280, 470, 330, 390, 320], $dark);
                imagesetthickness($canvas, 6);
                foreach ([[330, 370, 390, 330], [345, 400, 415, 360], [365, 430, 440, 390]] as [$x1, $y1, $x2, $y2]) {
                    imageline($canvas, $x1, $y1, $x2, $y2, $light ? $line : $white);
                }
                imageline($canvas, 520, 460, 650, 470, $dark);
                imagesetthickness($canvas, 1);
                break;

            case 'sandal':
                foreach ([310, 490] as $x) {
                    imagefilledellipse($canvas, $x, 420, 170, 470, $shade(0.85));
                    imagefilledellipse($canvas, $x, 420, 150, 450, $main);
                    imagesetthickness($canvas, 22);
                    imagearc($canvas, $x, 330, 150, 140, 200, 340, $dark);
                    imagesetthickness($canvas, 1);
                }
                break;

            case 'cap':
                imagefilledarc($canvas, 400, 480, 460, 440, 180, 360, $main, IMG_ARC_PIE);
                imagefilledellipse($canvas, 560, 490, 380, 70, $dark);
                imagesetthickness($canvas, 4);
                imagearc($canvas, 400, 480, 200, 440, 180, 360, $dark);
                imagearc($canvas, 400, 480, 460, 440, 180, 360, $line);
                imagesetthickness($canvas, 1);
                imagefilledellipse($canvas, 400, 262, 30, 22, $dark);
                imagefilledellipse($canvas, 330, 390, 90, 60, $white);
                break;

            case 'house':
                $poly([400, 180, 640, 380, 160, 380], $dark);
                imagefilledrectangle($canvas, 210, 380, 590, 660, $main);
                imagefilledrectangle($canvas, 360, 500, 440, 660, $dark);
                foreach ([250, 470] as $x) {
                    imagefilledrectangle($canvas, $x, 430, $x + 80, 500, $white);
                }
                break;

            case 'backpack':
            default:
                imagesetthickness($canvas, 18);
                imagearc($canvas, 400, 220, 140, 120, 180, 360, $dark);
                imagesetthickness($canvas, 1);
                imagefilledrectangle($canvas, 250, 220, 550, 660, $main);
                imagefilledellipse($canvas, 400, 225, 300, 70, $main);
                imagefilledrectangle($canvas, 290, 440, 510, 620, $dark);
                imagesetthickness($canvas, 4);
                imageline($canvas, 290, 470, 510, 470, $line);
                imageline($canvas, 260, 300, 540, 300, $line);
                imagesetthickness($canvas, 1);
                imagefilledrectangle($canvas, 390, 455, 410, 490, $white);
                break;
        }

        ob_start();
        imagewebp($canvas, null, 82);
        $bytes = (string) ob_get_clean();

        Storage::disk('public')->put($path, $bytes);

        return $path;
    }
}
