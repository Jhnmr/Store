<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Services\Catalog\ReviewPolicy;
use App\Services\Currency\PriceFormatter;
use App\Support\Settings;
use App\Support\StoreContext;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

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
                    ->whereJsonLike('name', $like)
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

        // Las unidades exactas solo se muestran a clientes con sesión iniciada; los invitados ven "Disponible".
        $showStock = $request->user() !== null && $product->track_inventory;

        // Datos de cada variante para que el selector de opciones muestre precio y disponibilidad.
        $variants = $product->variants->map(fn (ProductVariant $variant) => [
            'id' => $variant->id,
            'values' => $variant->optionValues->pluck('id')->sort()->values()->all(),
            'price' => app(PriceFormatter::class)->display($variant->effectivePrice(), app(StoreContext::class)->country()),
            'available' => ! $product->track_inventory || $variant->stock > 0,
            'stock' => $showStock ? max(0, (int) $variant->stock) : null,
            'sku' => $variant->sku,
        ])->values();

        $approved = $product->reviews()->approved();
        $reviewCount = (clone $approved)->count();
        $reviewAverage = (float) (clone $approved)->avg('rating');

        return view('catalog.show', [
            'product' => $product,
            'reviewsEnabled' => $reviewPolicy->enabled(),
            'reviews' => (clone $approved)->with('user')->latest('id')->limit(20)->get(),
            'reviewCount' => $reviewCount,
            'reviewAverage' => $reviewAverage,
            'structuredData' => $this->structuredData($product, $reviewCount, $reviewAverage),
            'canReview' => $reviewPolicy->canReview($request->user(), $product),
            'ownReview' => $request->user() ? $product->reviews()->where('user_id', $request->user()->id)->first() : null,
            'variantData' => [
                'variants' => $variants,
                'labels' => [
                    'available' => __('Disponible'),
                    'unavailable' => __('Agotado'),
                    'missing' => __('Combinación no disponible'),
                    'sku' => __('SKU'),
                    'stockLeft' => __('Quedan :count disponibles'),
                    'stockOne' => __('Queda 1 disponible'),
                ],
            ],
            'stockUrl' => $showStock ? route('catalog.stock', $product) : null,
            'related' => Product::query()->visible()->with(['images', 'variants'])
                ->where('category_id', $product->category_id)->whereKeyNot($product->id)
                ->inRandomOrder()->limit(4)->get(),
        ]);
    }

    /** Unidades disponibles de cada variante, para clientes con sesión iniciada (se consulta cada pocos segundos). */
    public function stock(Product $product): JsonResponse
    {
        abort_unless($product->active && $product->category?->active && $product->track_inventory, 404);

        $stock = $product->variants()->where('active', true)->pluck('stock', 'id')
            ->map(fn ($units) => max(0, (int) $units));

        return response()->json(['stock' => $stock])->header('Cache-Control', 'no-store, private');
    }

    /** Datos estructurados (schema.org) para que los buscadores muestren precio, disponibilidad y estrellas. */
    private function structuredData(Product $product, int $reviewCount, float $reviewAverage): array
    {
        $prices = $product->variants->map(fn (ProductVariant $variant) => (float) $variant->effectivePrice());
        $available = ! $product->track_inventory || $product->variants->sum('stock') > 0;

        $data = [
            '@context' => 'https://schema.org',
            '@type' => 'Product',
            'name' => $product->translate('name'),
            'description' => Str::limit(trim((string) $product->translate('description')), 500),
            'image' => $product->images->map(fn ($image) => $image->url())->values()->all(),
            'url' => route('catalog.product', $product),
        ];
        if ($product->brand) {
            $data['brand'] = ['@type' => 'Brand', 'name' => $product->brand];
        }
        if ($prices->isNotEmpty()) {
            $data['offers'] = [
                '@type' => 'AggregateOffer',
                'priceCurrency' => strtoupper((string) app(Settings::class)->get('base_currency', 'USD')),
                'lowPrice' => number_format($prices->min(), 2, '.', ''),
                'highPrice' => number_format($prices->max(), 2, '.', ''),
                'offerCount' => $prices->count(),
                'availability' => $available ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock',
            ];
        }
        if ($reviewCount > 0) {
            $data['aggregateRating'] = ['@type' => 'AggregateRating', 'ratingValue' => round($reviewAverage, 1), 'reviewCount' => $reviewCount];
        }

        return $data;
    }
}
