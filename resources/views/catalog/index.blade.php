@extends('layouts.app')

@section('title', $category?->translate('name') ?? __('Tienda'))
@if ($category && trim((string) $category->translate('description')) !== '')
    @section('meta_description', \Illuminate\Support\Str::limit(trim(preg_replace('/\s+/', ' ', $category->translate('description'))), 155))
@endif

@section('content')
<nav aria-label="breadcrumb">
    <ol class="breadcrumb small">
        <li class="breadcrumb-item"><a href="{{ route('home') }}">{{ __('Inicio') }}</a></li>
        @if ($category)
            <li class="breadcrumb-item"><a href="{{ route('catalog.index') }}">{{ __('Tienda') }}</a></li>
            @foreach ($category->breadcrumb() as $crumb)
                @if ($loop->last)
                    <li class="breadcrumb-item active" aria-current="page">{{ $crumb->translate('name') }}</li>
                @else
                    <li class="breadcrumb-item"><a href="{{ route('catalog.category', $crumb) }}">{{ $crumb->translate('name') }}</a></li>
                @endif
            @endforeach
        @else
            <li class="breadcrumb-item active" aria-current="page">{{ __('Tienda') }}</li>
        @endif
    </ol>
</nav>

<div class="row g-4">
    <aside class="col-lg-3">
        <h2 class="h6">{{ __('Categorías') }}</h2>
        <ul class="list-unstyled small mb-4">
            <li><a href="{{ route('catalog.index', request()->only('q', 'orden')) }}" @class(['fw-semibold' => ! $category])>{{ __('Todo') }}</a></li>
            @foreach ($tree as $row)
                <li style="padding-left: {{ $row['depth'] }}rem">
                    <a href="{{ route('catalog.category', ['category' => $row['category'], ...request()->only('q', 'orden')]) }}" @class(['fw-semibold' => $category?->is($row['category'])])>{{ $row['category']->translate('name') }}</a>
                </li>
            @endforeach
        </ul>

        <form method="GET" class="small">
            <div class="mb-2">
                <label for="q" class="form-label">{{ __('Buscar') }}</label>
                <input type="search" id="q" name="q" value="{{ $filters['q'] ?? '' }}" maxlength="100" class="form-control form-control-sm">
            </div>
            <div class="mb-2">
                <label class="form-label">{{ __('Precio') }} @if ($currency) ({{ $currency->code }}) @endif</label>
                <div class="input-group input-group-sm">
                    <input type="number" name="min" min="0" step="any" value="{{ $filters['min'] ?? '' }}" class="form-control" placeholder="{{ __('Mín.') }}" aria-label="{{ __('Precio mínimo') }}">
                    <input type="number" name="max" min="0" step="any" value="{{ $filters['max'] ?? '' }}" class="form-control" placeholder="{{ __('Máx.') }}" aria-label="{{ __('Precio máximo') }}">
                </div>
            </div>
            <div class="mb-3">
                <label for="orden" class="form-label">{{ __('Ordenar por') }}</label>
                <select id="orden" name="orden" class="form-select form-select-sm">
                    <option value="recientes" @selected(($filters['orden'] ?? 'recientes') === 'recientes')>{{ __('Más recientes') }}</option>
                    <option value="precio-asc" @selected(($filters['orden'] ?? '') === 'precio-asc')>{{ __('Precio: menor a mayor') }}</option>
                    <option value="precio-desc" @selected(($filters['orden'] ?? '') === 'precio-desc')>{{ __('Precio: mayor a menor') }}</option>
                    <option value="nombre" @selected(($filters['orden'] ?? '') === 'nombre')>{{ __('Nombre') }}</option>
                </select>
            </div>
            <button type="submit" class="btn btn-sm btn-primary">{{ __('Aplicar') }}</button>
            @if (array_filter($filters))
                <a href="{{ $category ? route('catalog.category', $category) : route('catalog.index') }}" class="btn btn-sm btn-link">{{ __('Limpiar') }}</a>
            @endif
        </form>
    </aside>

    <section class="col-lg-9">
        <div class="d-flex justify-content-between align-items-baseline mb-3">
            <h1 class="h4 mb-0">{{ $category?->translate('name') ?? __('Tienda') }}</h1>
            <span class="small text-body-secondary">{{ trans_choice(':count producto|:count productos', $products->total(), ['count' => $products->total()]) }}</span>
        </div>
        @if ($category && $category->translate('description'))
            <p class="text-body-secondary">{{ $category->translate('description') }}</p>
        @endif

        <div class="row row-cols-2 row-cols-md-3 g-3">
            @forelse ($products as $product)
                <div class="col">@include('catalog._card', ['product' => $product])</div>
            @empty
                <p class="text-body-secondary">{{ __('No encontramos productos con esos filtros.') }}</p>
            @endforelse
        </div>

        <div class="mt-4">{{ $products->links('pagination::bootstrap-5') }}</div>
    </section>
</div>
@endsection
