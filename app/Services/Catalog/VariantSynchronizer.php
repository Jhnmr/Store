<?php

namespace App\Services\Catalog;

use App\Models\Product;
use App\Models\ProductOption;
use App\Models\ProductVariant;
use Illuminate\Support\Facades\DB;

/**
 * Guarda las opciones de un producto (Talla, Color...) y crea una variante por
 * cada combinación. Las variantes que ya existían conservan su stock y SKU; las
 * que dejan de existir se desactivan si tienen historial, o se borran si no.
 */
class VariantSynchronizer
{
    /**
     * @param  list<array{name: array<string, string>, values: list<array<string, string>>}>  $options
     *                                                                                                  Cada valor es un texto por idioma; se identifica por su texto en el idioma de respaldo.
     */
    public function sync(Product $product, array $options): void
    {
        DB::transaction(function () use ($product, $options) {
            $fallback = config('app.fallback_locale');
            $keptOptionIds = [];
            $valueGroups = [];

            foreach (array_values($options) as $position => $optionData) {
                $optionKey = mb_strtolower($optionData['name'][$fallback] ?? '');
                $option = $product->options()->get()
                    ->first(fn (ProductOption $existing) => mb_strtolower($existing->name[$fallback] ?? '') === $optionKey)
                    ?? new ProductOption(['product_id' => $product->id]);

                $option->fill(['name' => $optionData['name'], 'sort' => $position])->save();
                $keptOptionIds[] = $option->id;

                $existingValues = $option->values()->get();
                $keptValueIds = [];

                foreach (array_values($optionData['values']) as $valuePosition => $valueData) {
                    $valueKey = mb_strtolower($valueData[$fallback] ?? '');
                    $value = $existingValues->first(fn ($existing) => mb_strtolower($existing->value[$fallback] ?? '') === $valueKey)
                        ?? $option->values()->make();
                    $value->fill(['value' => $valueData, 'sort' => $valuePosition])->save();
                    $keptValueIds[] = $value->id;
                }

                $option->values()->whereNotIn('id', $keptValueIds)->get()->each->delete();
                $valueGroups[] = $keptValueIds;
            }

            $product->options()->whereNotIn('id', $keptOptionIds)->get()->each->delete();

            $this->syncVariants($product, $valueGroups);
        });
    }

    /** @param  list<list<int>>  $valueGroups */
    private function syncVariants(Product $product, array $valueGroups): void
    {
        $combinations = [[]];
        foreach ($valueGroups as $group) {
            $next = [];
            foreach ($combinations as $combination) {
                foreach ($group as $valueId) {
                    $next[] = [...$combination, $valueId];
                }
            }
            $combinations = $next;
        }

        $existing = $product->variants()->get()->keyBy('option_key');
        $keptKeys = [];

        foreach ($combinations as $position => $valueIds) {
            $sorted = $valueIds;
            sort($sorted);
            $key = implode('-', $sorted);
            $keptKeys[] = $key;

            $variant = $existing->get($key) ?? new ProductVariant(['product_id' => $product->id, 'option_key' => $key]);
            $variant->fill(['sort' => $position]);
            if (! $variant->exists) {
                $variant->active = true;
            }
            $variant->save();
            $variant->optionValues()->sync($valueIds);
        }

        // Ojo: except() de una colección Eloquent filtra por id, no por clave; por eso se usa reject().
        $obsolete = $existing->reject(fn (ProductVariant $variant) => in_array((string) $variant->option_key, $keptKeys, true));

        foreach ($obsolete as $variant) {
            if ($variant->movements()->exists()) {
                // Tiene historial: se conserva desactivada para no perder los movimientos.
                $variant->forceFill(['active' => false, 'option_key' => 'retired-'.$variant->id])->save();
                $variant->optionValues()->detach();
            } else {
                $variant->delete();
            }
        }
    }
}
