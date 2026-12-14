<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * Crea el producto con su variante única (todo producto tiene al menos una).
 *
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    public function definition(): array
    {
        $name = ucfirst($this->faker->unique()->words(2, true));

        return [
            'type' => Product::TYPE_PHYSICAL,
            'category_id' => Category::factory(),
            'name' => ['es' => $name, 'en' => $name],
            'slug' => Str::slug($name).'-'.Str::lower(Str::random(4)),
            'price' => 19.99,
            'track_inventory' => true,
            'active' => true,
            'featured' => false,
        ];
    }

    public function configure(): static
    {
        return $this->afterCreating(function (Product $product) {
            if (! $product->variants()->exists()) {
                ProductVariant::query()->create(['product_id' => $product->id, 'option_key' => '', 'active' => true]);
            }
        });
    }

    /** Stock de la variante única, puesto directamente (sin movimiento) solo para pruebas. */
    public function withStock(int $stock): static
    {
        return $this->afterCreating(fn (Product $product) => $product->variants()->update(['stock' => $stock]));
    }
}
