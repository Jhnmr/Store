@extends('layouts.admin')

@section('title', __('Productos'))

@section('actions')
    <a href="{{ route('admin.products.create') }}" class="btn btn-primary">{{ __('Agregar producto') }}</a>
@endsection

@section('content')
<form method="GET" class="row g-2 mb-3">
    <div class="col-md-4"><input type="search" name="q" value="{{ $search }}" class="form-control form-control-sm" placeholder="{{ __('Buscar por nombre, marca o SKU') }}"></div>
    <div class="col-md-3">
        <select name="categoria" class="form-select form-select-sm">
            <option value="">{{ __('Todas las categorías') }}</option>
            @foreach ($tree as $row)
                <option value="{{ $row['category']->id }}" @selected($categoryId === $row['category']->id)>{{ str_repeat('— ', $row['depth']) }}{{ $row['category']->translate('name') }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-2">
        <select name="tipo" class="form-select form-select-sm">
            <option value="">{{ __('Todos los tipos') }}</option>
            <option value="physical" @selected($type === 'physical')>{{ __('Producto físico') }}</option>
            <option value="service" @selected($type === 'service')>{{ __('Servicio') }}</option>
        </select>
    </div>
    <div class="col-auto"><button class="btn btn-sm btn-outline-secondary">{{ __('Filtrar') }}</button></div>
</form>

<div class="card"><div class="table-responsive">
<table class="table align-middle mb-0">
    <thead><tr><th></th><th>{{ __('Nombre') }}</th><th>{{ __('Categoría') }}</th><th>{{ __('Precio (moneda base)') }}</th><th>{{ __('Stock') }}</th><th>{{ __('Estado') }}</th><th></th></tr></thead>
    <tbody>
    @forelse ($products as $product)
        <tr>
            <td style="width: 56px">
                @if ($cover = $product->coverImage())
                    <img src="{{ $cover->url() }}" alt="" width="48" height="48" class="rounded border object-fit-cover">
                @endif
            </td>
            <td>
                {{ $product->translate('name') }}
                @if ($product->type === 'service') <span class="badge text-bg-info">{{ __('Servicio') }}</span> @endif
                @if ($product->featured) <span class="badge text-bg-warning">{{ __('Destacado') }}</span> @endif
                <div class="small text-body-secondary">{{ $product->variants->count() }} {{ __('variantes') }}</div>
            </td>
            <td>{{ $product->category?->translate('name') }}</td>
            <td>{{ number_format((float) $product->price, 2) }}</td>
            <td>{{ $product->track_inventory ? $product->totalStock() : '—' }}</td>
            <td>{!! $product->active ? '<span class="badge text-bg-success">'.e(__('Activo')).'</span>' : '<span class="badge text-bg-secondary">'.e(__('Inactivo')).'</span>' !!}</td>
            <td class="text-end text-nowrap">
                @if ($product->active)
                    <a href="{{ route('catalog.product', $product) }}" class="btn btn-sm btn-link" target="_blank" rel="noopener">{{ __('Ver') }}</a>
                @endif
                <a href="{{ route('admin.products.edit', $product) }}" class="btn btn-sm btn-outline-secondary">{{ __('Editar') }}</a>
            </td>
        </tr>
    @empty
        <tr><td colspan="7" class="text-body-secondary">{{ __('No hay productos.') }}</td></tr>
    @endforelse
    </tbody>
</table>
</div></div>
<div class="mt-3">{{ $products->links('pagination::bootstrap-5') }}</div>
@endsection
