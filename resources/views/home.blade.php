@extends('layouts.app')

@section('content')
@inject('settings', 'App\Support\Settings')
<section class="text-center mb-5">
    <h1 class="display-6">{{ $settings->get('name') }}</h1>
    @if ($tagline = $settings->get('tagline'))
        <p class="lead text-body-secondary">{{ $tagline }}</p>
    @endif
    <a href="{{ route('catalog.index') }}" class="btn btn-primary mt-2">{{ __('Ver la tienda') }}</a>
</section>

@if ($categories->isNotEmpty())
    <section class="mb-5">
        <h2 class="h5 mb-3">{{ __('Categorías') }}</h2>
        <div class="row row-cols-2 row-cols-md-3 row-cols-lg-6 g-3">
            @foreach ($categories as $category)
                <div class="col">
                    <a href="{{ route('catalog.category', $category) }}" class="card h-100 text-decoration-none text-body">
                        <div class="ratio ratio-4x3 bg-body-tertiary rounded-top overflow-hidden">
                            @if ($category->image)
                                <img src="{{ asset('storage/'.$category->image) }}" alt="" class="object-fit-cover" loading="lazy">
                            @endif
                        </div>
                        <div class="card-body py-2 small fw-semibold text-center">{{ $category->translate('name') }}</div>
                    </a>
                </div>
            @endforeach
        </div>
    </section>
@endif

<section>
    <h2 class="h5 mb-3">{{ __('Destacados') }}</h2>
    @if ($featured->isEmpty())
        <p class="text-body-secondary">{{ __('Estamos preparando el catálogo. Vuelve pronto.') }}</p>
    @else
        <div class="row row-cols-2 row-cols-md-4 g-3">
            @foreach ($featured as $product)
                <div class="col">@include('catalog._card', ['product' => $product])</div>
            @endforeach
        </div>
    @endif
</section>
@endsection
