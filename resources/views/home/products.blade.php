<section class="mb-5">
    <h2 class="h5 mb-3">{{ \App\Support\StoreLayout::text($data['title'] ?? null) ?: (($data['source'] ?? 'featured') === 'newest' ? __('Lo más nuevo') : __('Destacados')) }}</h2>
    @if ($items->isEmpty())
        <p class="text-body-secondary">{{ __('Estamos preparando el catálogo. Vuelve pronto.') }}</p>
    @else
        <div class="row row-cols-2 row-cols-md-4 g-3">
            @foreach ($items as $product)
                <div class="col">@include('catalog._card', ['product' => $product])</div>
            @endforeach
        </div>
    @endif
</section>
