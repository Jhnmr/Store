<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Services\Catalog\ReviewPolicy;
use App\Services\Currency\PriceFormatter;
use App\Support\StoreContext;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class CatalogController extends Controller
{
    public const SORTS = ['recientes', 'precio-asc', 'precio-desc', 'nombre'];

    public function index(Request $request, StoreContext $context, PriceFormatter $prices, ?Category $category = null): View
    {
        abort_if($category !== null && ! $category->active, 404);

        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'min' => ['nullable', 'numeric', 'min:0'],
            'max' => ['nullable', 'numeric', 'min:0'],
            'orden' => ['nullable', 'in:'.implode(',', self::SORTS)],
        ]);

        // Los filtros de precio vienen en la moneda del visitante; los precios se guardan en la moneda base.
        $currency = $context->country()?->currency;
        $toBase = fn ($amount) => $currency && $currency->code !== $prices->baseCurrencyCode() && (float) $currency->rate > 0
            ? (float) $amount / (float) $currency->rate
            : (float) $amount;

        $products = Product::query()
            ->visible()
            ->with(['images', 'variants'])
            ->when($category, fn (Builder $query) => $query->whereIn('category_id', $category->selfAndDescendantIds()))
            ->when($filters['q'] ?? null, function (Builder $query, string $term) {
                $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $term).'%';
                $query->where(fn (Builder $query) => $query
                    ->where('name', 'like', $like)
                    ->orWhere('brand', 'like', $like)
                    ->orWhereHas('variants', fn (Builder $query) => $query->where('sku', 'like', $like)));
            })
            ->when(isset($filters['min']), fn (Builder $query) => $query->where('price', '>=', $toBase($filters['min'])))
            ->when(isset($filters['max']), fn (Builder $query) => $query->where('price', '<=', $toBase($filters['max'])))
            ->when($filters['orden'] ?? 'recientes', fn (Builder $query, string $sort) => match ($sort) {
                'precio-asc' => $query->orderBy('price'),
                'precio-desc' => $query->orderByDesc('price'),
                'nombre' => $query->orderBy('name->'.app()->getLocale()),
                default => $query->latest('id'),
            })
            ->paginate(12)
            ->withQueryString();

        return view('catalog.index', [
            'category' => $category,
            'products' => $products,
            'tree' => Category::tree(onlyActive: true),
            'filters' => $filters,
            'currency' => $currency,
        ]);
    }

    public function show(Request $request, Product $product, ReviewPolicy $reviewPolicy): View
    {
        abort_unless($product->active && $product->category?->active, 404);

        $product->load(['category', 'images', 'options.values', 'variants' => fn ($query) => $query->where('active', true)->with('optionValues')]);

        // Datos de cada variante para que el selector de opciones muestre precio y disponibilidad.
        $variants = $product->variants->map(fn (ProductVariant $variant) => [
            'id' => $variant->id,
            'values' => $variant->optionValues->pluck('id')->sort()->values()->all(),
            'price' => app(PriceFormatter::class)->display($variant->effectivePrice(), app(StoreContext::class)->country()),
            'available' => ! $product->track_inventory || $variant->stock > 0,
            'sku' => $variant->sku,
        ])->values();

        $approved = $product->reviews()->approved();

        return view('catalog.show', [
            'product' => $product,
            'reviewsEnabled' => $reviewPolicy->enabled(),
            'reviews' => (clone $approved)->with('user')->latest('id')->limit(20)->get(),
            'reviewCount' => (clone $approved)->count(),
            'reviewAverage' => (float) (clone $approved)->avg('rating'),
            'canReview' => $reviewPolicy->canReview($request->user(), $product),
            'ownReview' => $request->user() ? $product->reviews()->where('user_id', $request->user()->id)->first() : null,
            'variantData' => [
                'variants' => $variants,
                'labels' => [
                    'available' => __('Disponible'),
                    'unavailable' => __('Agotado'),
                    'missing' => __('Combinación no disponible'),
                    'sku' => __('SKU'),
                ],
            ],
            'related' => Product::query()->visible()->with(['images', 'variants'])
                ->where('category_id', $product->category_id)->whereKeyNot($product->id)
                ->inRandomOrder()->limit(4)->get(),
        ]);
    }
}
