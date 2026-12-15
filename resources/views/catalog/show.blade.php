@extends('layouts.app')

@section('title', $product->translate('name'))
@section('meta_description', \Illuminate\Support\Str::limit(trim(preg_replace('/\s+/', ' ', $product->translate('description'))) ?: $product->translate('name'), 155))
@section('og_type', 'product')
@if ($product->images->isNotEmpty())
    @section('og_image', $product->images->first()->url())
@endif
@push('head')
    <script type="application/ld+json">{!! json_encode($structuredData, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
@endpush

@section('content')
<nav aria-label="breadcrumb">
    <ol class="breadcrumb small">
        <li class="breadcrumb-item"><a href="{{ route('home') }}">{{ __('Inicio') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('catalog.index') }}">{{ __('Tienda') }}</a></li>
        @foreach ($product->category->breadcrumb() as $crumb)
            <li class="breadcrumb-item"><a href="{{ route('catalog.category', $crumb) }}">{{ $crumb->translate('name') }}</a></li>
        @endforeach
        <li class="breadcrumb-item active" aria-current="page">{{ $product->translate('name') }}</li>
    </ol>
</nav>

<div class="row g-5">
    <div class="col-md-6">
        @if ($product->images->isNotEmpty())
            <div class="ratio ratio-1x1 bg-body-tertiary rounded overflow-hidden mb-2">
                <img src="{{ $product->images->first()->url() }}" alt="{{ $product->translate('name') }}" class="object-fit-cover" id="main-image">
            </div>
            @if ($product->images->count() > 1)
                <div class="d-flex gap-2 flex-wrap">
                    @foreach ($product->images as $image)
                        <button type="button" class="btn p-0 border rounded overflow-hidden" data-gallery-src="{{ $image->url() }}" aria-label="{{ __('Ver imagen :n', ['n' => $loop->iteration]) }}">
                            <img src="{{ $image->url() }}" alt="" width="72" height="72" class="object-fit-cover" loading="lazy">
                        </button>
                    @endforeach
                </div>
            @endif
        @else
            <div class="ratio ratio-1x1 bg-body-tertiary rounded"></div>
        @endif
    </div>

    <div class="col-md-6">
        @if ($product->brand)
            <div class="text-body-secondary">{{ $product->brand }}</div>
        @endif
        <h1 class="h3">{{ $product->translate('name') }}</h1>

        <div class="fs-4 fw-semibold text-primary" id="variant-price">@price($product->variants->first()?->effectivePrice() ?? $product->price)</div>
        @if ($product->hasDiscount())
            <div class="text-body-secondary text-decoration-line-through">@price($product->compare_at_price)</div>
        @endif

        @if ($product->translate('short_description'))
            <p class="lead fs-6 mt-3">{{ $product->translate('short_description') }}</p>
        @endif

        <form id="product-form" class="mt-4" method="POST" action="{{ route('cart.store') }}" data-offline-queue>
            @csrf
            <input type="hidden" name="variant_id" id="variant-id" value="{{ $product->variants->first()?->id }}">
            @foreach ($product->options as $option)
                <fieldset class="mb-3">
                    <legend class="form-label fs-6 fw-semibold">{{ $option->translate('name') }}</legend>
                    <div class="d-flex flex-wrap gap-2">
                        @foreach ($option->values as $value)
                            <input type="radio" class="btn-check" name="option-{{ $option->id }}" id="value-{{ $value->id }}" value="{{ $value->id }}" data-option-value @checked($loop->first) autocomplete="off">
                            <label class="btn btn-sm btn-outline-secondary" for="value-{{ $value->id }}">{{ $value->translate('value') }}</label>
                        @endforeach
                    </div>
                </fieldset>
            @endforeach

            <div class="mb-3 small">
                <span id="variant-availability"></span>
                <span id="variant-sku" class="text-body-secondary ms-2"></span>
            </div>

            @if ($product->isService())
                <div class="d-flex flex-wrap gap-2">
                    @if ($product->acceptsBookings())
                        <a href="{{ route('services.booking', $product) }}" class="btn btn-primary btn-lg">{{ __('Reservar fecha y hora') }}</a>
                    @endif
                    @if ($product->acceptsQuotes())
                        <a href="{{ route('services.quote', $product) }}" @class(['btn btn-lg', 'btn-primary' => ! $product->acceptsBookings(), 'btn-outline-primary' => $product->acceptsBookings()])>{{ __('Solicitar cotización') }}</a>
                    @endif
                </div>
                @if ($product->acceptsBookings())
                    <p class="small text-body-secondary mt-2">{{ __('Duración: :minutes minutos', ['minutes' => $product->duration_minutes]) }}</p>
                @endif
            @else
                <div class="d-flex gap-2 align-items-center">
                    <input type="number" name="quantity" value="1" min="1" max="{{ app(\App\Services\Shop\CartManager::class)->maxQuantity() }}" class="form-control" style="width: 5.5rem" aria-label="{{ __('Cantidad') }}">
                    <button type="submit" class="btn btn-primary btn-lg" id="add-to-cart">{{ __('Agregar al carrito') }}</button>
                </div>
                @error('variant_id')<div class="text-danger small mt-2">{{ $message }}</div>@enderror
            @endif
        </form>

        @if (! $product->isService() && $product->track_inventory)
            {{-- Se muestra solo cuando la variante elegida está agotada (resources/js/app.js). --}}
            <form method="POST" action="{{ route('stock-alerts.store') }}" id="stock-alert" class="card card-body bg-body-tertiary mt-3" @if ($product->isAvailable() && ! $errors->has('alert_email')) hidden @endif>
                @csrf
                @include('services._honeypot')
                <input type="hidden" name="variant_id" id="stock-alert-variant" value="{{ $product->variants->first()?->id }}">
                <div class="fw-semibold mb-1">{{ __('¿Lo quieres? Te avisamos cuando vuelva.') }}</div>
                @auth
                    <p class="small text-body-secondary mb-2">{{ __('Te escribiremos a :email una sola vez.', ['email' => auth()->user()->email]) }}</p>
                    <div><button type="submit" class="btn btn-outline-primary">{{ __('Avísame cuando haya stock') }}</button></div>
                @else
                    <div class="input-group">
                        <input type="email" name="alert_email" value="{{ old('alert_email') }}" required maxlength="191" autocomplete="email"
                            class="form-control @error('alert_email') is-invalid @enderror" placeholder="{{ __('Tu correo electrónico') }}" aria-label="{{ __('Tu correo electrónico') }}">
                        <button type="submit" class="btn btn-outline-primary">{{ __('Avísame') }}</button>
                    </div>
                @endauth
                @error('alert_email')<div class="text-danger small mt-2">{{ $message }}</div>@enderror
            </form>
        @endif

        <div class="d-flex flex-wrap gap-2 mt-3">
            @include('partials.wishlist-button', ['product' => $product])
            @include('partials.whatsapp-button', [
                'message' => __('Hola, me interesa este producto: :product :url', ['product' => $product->translate('name'), 'url' => route('catalog.product', $product)]),
                'label' => __('Preguntar por WhatsApp'),
            ])
        </div>

        @if ($product->translate('description'))
            <hr class="my-4">
            <h2 class="h6">{{ __('Descripción') }}</h2>
            <div class="text-body-secondary" style="white-space: pre-line">{{ $product->translate('description') }}</div>
        @endif
    </div>
</div>

<script type="application/json" id="variant-data" @if ($stockUrl) data-stock-url="{{ $stockUrl }}" @endif>@json($variantData)</script>

@if ($reviewsEnabled && ! $product->isService())
    @include('catalog._reviews')
@endif

@if ($related->isNotEmpty())
    <section class="mt-5">
        <h2 class="h5 mb-3">{{ __('También te puede interesar') }}</h2>
        <div class="row row-cols-2 row-cols-md-4 g-3">
            @foreach ($related as $item)
                <div class="col">@include('catalog._card', ['product' => $item])</div>
            @endforeach
        </div>
    </section>
@endif
@endsection
