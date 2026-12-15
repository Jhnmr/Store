{{-- Tarjeta de producto para listados. Espera $product con images y variants cargados. --}}
<div class="card h-100 product-card">
    @include('partials.wishlist-button', ['product' => $product, 'class' => 'wishlist-on-card'])
    <a href="{{ route('catalog.product', $product) }}" class="ratio ratio-1x1 bg-body-tertiary d-block rounded-top overflow-hidden">
        @if ($cover = $product->coverImage())
            <img src="{{ $cover->url() }}" alt="{{ $product->translate('name') }}" class="object-fit-cover" loading="lazy">
        @endif
    </a>
    <div class="card-body d-flex flex-column">
        @if ($product->brand)
            <div class="small text-body-secondary">{{ $product->brand }}</div>
        @endif
        <h3 class="h6 card-title mb-2"><a href="{{ route('catalog.product', $product) }}" class="stretched-link text-body text-decoration-none">{{ $product->translate('name') }}</a></h3>
        <div class="mt-auto">
            @if ($product->type === 'service')
                <div class="small text-body-secondary">{{ __('Desde') }}</div>
            @endif
            <div class="fw-semibold text-primary">@price($product->price)</div>
            @if ($product->hasDiscount())
                <div class="small text-body-secondary text-decoration-line-through">@price($product->compare_at_price)</div>
            @endif
            @unless ($product->isAvailable())
                <span class="badge text-bg-secondary mt-1">{{ __('Agotado') }}</span>
            @endunless
        </div>
    </div>
</div>
