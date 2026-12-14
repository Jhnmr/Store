<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Language;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductOption;
use App\Models\ProductVariant;
use App\Services\Catalog\ImageUploader;
use App\Services\Catalog\InventoryService;
use App\Services\Catalog\VariantSynchronizer;
use App\Support\ActivityLogger;
use App\Support\Slugger;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ProductController extends Controller
{
    public const MAX_IMAGES = 8;

    public const MAX_OPTIONS = 3;

    public const MAX_VALUES = 30;

    public const MAX_VARIANTS = 100;

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q'));
        $categoryId = $request->integer('categoria') ?: null;
        $type = in_array($request->query('tipo'), [Product::TYPE_PHYSICAL, Product::TYPE_SERVICE], true) ? $request->query('tipo') : null;

        $products = Product::query()
            ->with(['category', 'images', 'variants'])
            ->when($search !== '', function (Builder $query) use ($search) {
                $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search).'%';
                $query->where(fn (Builder $query) => $query
                    ->whereJsonLike('name', $like)
                    ->orWhere('brand', 'like', $like)
                    ->orWhereHas('variants', fn (Builder $query) => $query->where('sku', 'like', $like)));
            })
            ->when($categoryId, fn (Builder $query) => $query->whereIn('category_id', Category::query()->find($categoryId)?->selfAndDescendantIds() ?? [0]))
            ->when($type, fn (Builder $query) => $query->where('type', $type))
            ->latest('id')
            ->paginate(25)
            ->withQueryString();

        return view('admin.products.index', [
            'products' => $products,
            'tree' => Category::tree(),
            'search' => $search,
            'categoryId' => $categoryId,
            'type' => $type,
        ]);
    }

    public function create(): View|RedirectResponse
    {
        if (! Category::query()->exists()) {
            return to_route('admin.categories.create')->with('status', __('Primero crea al menos una categoría.'));
        }

        return $this->form(new Product(['type' => Product::TYPE_PHYSICAL, 'active' => true, 'track_inventory' => true]));
    }

    public function store(Request $request, ImageUploader $images, VariantSynchronizer $variants, InventoryService $inventory, ActivityLogger $logger): RedirectResponse
    {
        $product = new Product;
        $data = $this->validated($request, $product);

        DB::transaction(function () use ($request, $product, $data, $images, $variants, $inventory) {
            $this->fillAndSave($request, $product, $data);
            $variants->sync($product, $data['parsed_options']);
            $this->saveImages($request, $product, $images);

            $initial = (int) ($data['initial_stock'] ?? 0);
            if ($initial > 0 && $product->track_inventory) {
                foreach ($product->variants()->get() as $variant) {
                    $inventory->adjust($variant, $initial, 'initial', null, $request->user());
                }
            }
        });

        $logger->log('product.created', "Producto {$product->slug} creado", $product);

        return to_route('admin.products.edit', $product)->with('status', __('Producto guardado. Revisa sus variantes abajo.'));
    }

    public function edit(Product $product): View
    {
        return $this->form($product);
    }

    public function update(Request $request, Product $product, ImageUploader $images, VariantSynchronizer $variants, ActivityLogger $logger): RedirectResponse
    {
        $data = $this->validated($request, $product);

        DB::transaction(function () use ($request, $product, $data, $images, $variants) {
            $this->fillAndSave($request, $product, $data);
            $variants->sync($product, $data['parsed_options']);
            $this->saveImages($request, $product, $images);
        });

        $logger->log('product.updated', "Producto {$product->slug} actualizado", $product);

        return to_route('admin.products.edit', $product)->with('status', __('Producto guardado.'));
    }

    /** Guarda SKU, precio propio y estado de cada variante. El stock se cambia en Inventario. */
    public function updateVariants(Request $request, Product $product, ActivityLogger $logger): RedirectResponse
    {
        $ids = $product->variants()->pluck('id')->all();

        $data = $request->validate([
            'variants' => ['required', 'array'],
            'variants.*.sku' => ['nullable', 'string', 'max:64', 'distinct:ignore_case', 'regex:/^[A-Za-z0-9._\-\/]+$/'],
            'variants.*.price' => ['nullable', 'numeric', 'min:0', 'max:9999999'],
        ], [
            'variants.*.sku.regex' => __('El SKU solo puede tener letras, números, puntos, guiones y barras.'),
            'variants.*.sku.distinct' => __('Hay SKU repetidos.'),
        ]);

        $rows = array_intersect_key($data['variants'], array_flip($ids));

        foreach ($rows as $id => $row) {
            $sku = isset($row['sku']) && $row['sku'] !== '' ? $row['sku'] : null;
            if ($sku !== null && ProductVariant::query()->where('sku', $sku)->whereKeyNot($id)->exists()) {
                throw ValidationException::withMessages(["variants.{$id}.sku" => __('El SKU :sku ya lo usa otro producto.', ['sku' => $sku])]);
            }
        }

        DB::transaction(function () use ($request, $product, $rows) {
            foreach ($product->variants()->get() as $variant) {
                if (! array_key_exists($variant->id, $rows)) {
                    continue;
                }
                $row = $rows[$variant->id];
                $variant->fill([
                    'sku' => isset($row['sku']) && $row['sku'] !== '' ? $row['sku'] : null,
                    'price' => isset($row['price']) && $row['price'] !== '' ? $row['price'] : null,
                ]);
                // Una variante retirada (de opciones que ya no existen) no se puede reactivar.
                if (! str_starts_with($variant->option_key, 'retired-')) {
                    $variant->active = $request->boolean("variants.{$variant->id}.active");
                }
                $variant->save();
            }
        });

        $logger->log('product.variants_updated', "Variantes de {$product->slug} actualizadas", $product);

        return to_route('admin.products.edit', $product)->with('status', __('Variantes guardadas.'));
    }

    public function destroy(Product $product, ActivityLogger $logger): RedirectResponse
    {
        // Se archiva (borrado lógico): los pedidos e inventario que lo mencionan siguen teniendo a qué apuntar.
        $product->forceFill(['active' => false])->save();
        $product->delete();
        $logger->log('product.deleted', "Producto {$product->slug} archivado", $product);

        return to_route('admin.products.index')->with('status', __('Producto eliminado.'));
    }

    private function form(Product $product): View
    {
        $languages = Language::query()->orderBy('sort')->get();

        if ($product->exists) {
            $product->load(['images', 'options.values', 'variants.optionValues']);
        }

        return view('admin.products.form', [
            'product' => $product,
            'languages' => $languages,
            'tree' => Category::tree(),
            'optionRows' => $this->optionRows($product->exists ? $product->options : new Collection, $languages),
            'maxImages' => self::MAX_IMAGES,
            'maxOptions' => self::MAX_OPTIONS,
        ]);
    }

    /**
     * Opciones del producto en el formato del formulario: "Talla | Size" y un valor por línea.
     *
     * @param  Collection<int, ProductOption>  $options
     * @param  Collection<int, Language>  $languages
     * @return list<array{name: string, values: string}>
     */
    private function optionRows(Collection $options, Collection $languages): array
    {
        $codes = $languages->pluck('code')->all();
        $join = fn (array $texts) => preg_replace('/( \| )+$/', '', collect($codes)->map(fn ($code) => $texts[$code] ?? '')->implode(' | '));

        $rows = $options->map(fn (ProductOption $option) => [
            'name' => $join($option->name ?? []),
            'values' => $option->values->map(fn ($value) => $join($value->value ?? []))->implode("\n"),
        ])->values()->all();

        while (count($rows) < self::MAX_OPTIONS) {
            $rows[] = ['name' => '', 'values' => ''];
        }

        return $rows;
    }

    /** @return array<string, mixed> */
    private function validated(Request $request, Product $product): array
    {
        $fallback = config('app.fallback_locale');

        $data = $request->validate([
            'type' => ['required', Rule::in([Product::TYPE_PHYSICAL, Product::TYPE_SERVICE])],
            'service_mode' => ['exclude_unless:type,service', 'required', Rule::in(array_keys(Product::SERVICE_MODES))],
            'duration_minutes' => ['exclude_unless:type,service', 'nullable', 'integer', 'min:15', 'max:1440', 'required_if:service_mode,booking,both'],
            'category_id' => ['required', 'integer', Rule::exists('categories', 'id')],
            'name' => ['required', 'array'],
            'name.'.$fallback => ['required', 'string', 'max:150'],
            'name.*' => ['nullable', 'string', 'max:150'],
            'short_description' => ['nullable', 'array'],
            'short_description.*' => ['nullable', 'string', 'max:300'],
            'description' => ['nullable', 'array'],
            'description.*' => ['nullable', 'string', 'max:10000'],
            'price' => ['required', 'numeric', 'min:0', 'max:9999999'],
            'compare_at_price' => ['nullable', 'numeric', 'min:0', 'max:9999999'],
            'brand' => ['nullable', 'string', 'max:80'],
            'weight_grams' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'initial_stock' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'options' => ['nullable', 'array', 'max:'.self::MAX_OPTIONS],
            'options.*.name' => ['nullable', 'string', 'max:120'],
            'options.*.values' => ['nullable', 'string', 'max:3000'],
            'images' => ['nullable', 'array'],
            'images.*' => ['image', 'mimes:png,jpg,jpeg,webp', 'max:5120'],
            'remove_images' => ['nullable', 'array'],
            'remove_images.*' => ['integer'],
            'cover_image' => ['nullable', 'integer'],
        ]);

        $remaining = $product->exists
            ? $product->images()->whereNotIn('id', $data['remove_images'] ?? [])->count()
            : 0;
        if ($remaining + count($request->file('images', [])) > self::MAX_IMAGES) {
            throw ValidationException::withMessages(['images' => __('Un producto puede tener como máximo :max imágenes.', ['max' => self::MAX_IMAGES])]);
        }

        $data['parsed_options'] = $this->parseOptions($data['options'] ?? []);

        return $data;
    }

    /**
     * Convierte las filas del formulario en la estructura que espera VariantSynchronizer.
     * Cada texto se escribe "Español | English" siguiendo el orden de los idiomas.
     *
     * @param  array<int, array{name?: string|null, values?: string|null}>  $rows
     * @return list<array{name: array<string, string>, values: list<array<string, string>>}>
     */
    private function parseOptions(array $rows): array
    {
        $codes = Language::query()->orderBy('sort')->pluck('code')->all();
        $fallback = config('app.fallback_locale');
        if (! in_array($fallback, $codes, true)) {
            array_unshift($codes, $fallback);
        }

        $split = function (string $text) use ($codes, $fallback): array {
            $parts = array_map('trim', explode('|', $text));
            $texts = [];
            foreach ($codes as $index => $code) {
                if (($parts[$index] ?? '') !== '') {
                    $texts[$code] = mb_substr($parts[$index], 0, 60);
                }
            }
            // El idioma de respaldo identifica la opción; si falta se copia el primer texto.
            $texts[$fallback] ??= $parts[0];

            return $texts;
        };

        $options = [];
        $seenNames = [];
        $combinations = 1;

        foreach (array_values($rows) as $index => $row) {
            $name = trim((string) ($row['name'] ?? ''));
            $lines = collect(preg_split('/\R/', (string) ($row['values'] ?? '')))
                ->map(fn ($line) => trim($line))->filter()->values();

            if ($name === '' && $lines->isEmpty()) {
                continue;
            }
            if ($name === '' || $lines->isEmpty()) {
                throw ValidationException::withMessages(["options.{$index}.name" => __('Cada opción necesita un nombre y al menos un valor.')]);
            }

            $nameTexts = $split($name);
            $nameKey = mb_strtolower($nameTexts[$fallback]);
            if (isset($seenNames[$nameKey])) {
                throw ValidationException::withMessages(["options.{$index}.name" => __('La opción :name está repetida.', ['name' => $nameTexts[$fallback]])]);
            }
            $seenNames[$nameKey] = true;

            $values = [];
            $seenValues = [];
            foreach ($lines as $line) {
                $texts = $split($line);
                $key = mb_strtolower($texts[$fallback]);
                if (! isset($seenValues[$key])) {
                    $seenValues[$key] = true;
                    $values[] = $texts;
                }
            }

            if (count($values) > self::MAX_VALUES) {
                throw ValidationException::withMessages(["options.{$index}.values" => __('Una opción puede tener como máximo :max valores.', ['max' => self::MAX_VALUES])]);
            }

            $combinations *= count($values);
            $options[] = ['name' => $nameTexts, 'values' => $values];
        }

        if ($combinations > self::MAX_VARIANTS) {
            throw ValidationException::withMessages(['options' => __('Esas opciones generan :count combinaciones; el máximo es :max.', ['count' => $combinations, 'max' => self::MAX_VARIANTS])]);
        }

        return $options;
    }

    /** @param  array<string, mixed>  $data */
    private function fillAndSave(Request $request, Product $product, array $data): void
    {
        $fallback = config('app.fallback_locale');
        $isService = $data['type'] === Product::TYPE_SERVICE;
        $clean = fn (?array $texts) => array_filter($texts ?? [], fn ($text) => $text !== null && $text !== '') ?: null;

        $product->fill([
            'type' => $data['type'],
            'service_mode' => $isService ? $data['service_mode'] : null,
            'duration_minutes' => $isService && in_array($data['service_mode'], ['booking', 'both'], true) ? $data['duration_minutes'] : null,
            'category_id' => $data['category_id'],
            'name' => $clean($data['name']),
            'short_description' => $clean($data['short_description'] ?? null),
            'description' => $clean($data['description'] ?? null),
            'price' => $data['price'],
            'compare_at_price' => $data['compare_at_price'] ?? null,
            'brand' => $data['brand'] ?? null,
            // Los servicios no pesan ni llevan inventario.
            'weight_grams' => $isService ? null : ($data['weight_grams'] ?? null),
            'track_inventory' => ! $isService && $request->boolean('track_inventory'),
            'active' => $request->boolean('active'),
            'featured' => $request->boolean('featured'),
        ]);

        if (! $product->exists || $product->isDirty('name')) {
            $product->slug = Slugger::unique(Product::class, $data['name'][$fallback], $product->id);
        }

        $product->save();
    }

    private function saveImages(Request $request, Product $product, ImageUploader $images): void
    {
        $removeIds = array_map('intval', (array) $request->input('remove_images', []));
        foreach ($product->images()->whereIn('id', $removeIds)->get() as $image) {
            $images->delete($image->path);
            $image->delete();
        }

        $sort = (int) $product->images()->max('sort');
        foreach ($request->file('images', []) as $file) {
            $product->images()->create(['path' => $images->store($file, 'products'), 'sort' => ++$sort]);
        }

        // La portada es la primera imagen: se pone antes que las demás.
        $coverId = $request->integer('cover_image');
        if ($coverId && $product->images()->whereKey($coverId)->exists()) {
            ProductImage::query()->where('product_id', $product->id)->whereKeyNot($coverId)->increment('sort');
            ProductImage::query()->whereKey($coverId)->update(['sort' => 0]);
        }
    }
}
