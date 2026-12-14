@extends('layouts.app')

@section('content')
    <div class="text-center mb-5">
        <h1 class="display-6">{{ __('Tienda en construcción') }}</h1>
        <p class="lead text-body-secondary">{{ __('Estamos preparando el catálogo. Vuelve pronto.') }}</p>
    </div>

    <h2 class="h5">{{ __('Precios de ejemplo') }}</h2>
    <p class="text-body-secondary small">{{ __('Los precios se muestran en la moneda de tu país.') }}</p>

    <div class="row g-3">
        @foreach ($samplePrices as $price)
            <div class="col-md-4">
                <div class="card h-100">
                    <div class="card-body">
                        <h3 class="h6 card-title">{{ __('Producto de ejemplo') }} {{ $loop->iteration }}</h3>
                        <p class="card-text fw-semibold text-primary mb-0">@price($price)</p>
                    </div>
                </div>
            </div>
        @endforeach
    </div>
@endsection
