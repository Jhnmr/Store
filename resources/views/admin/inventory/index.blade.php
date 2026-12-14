@extends('layouts.admin')

@section('title', __('Inventario'))

@section('content')
<form method="GET" class="row g-2 mb-3 align-items-center">
    <div class="col-md-4"><input type="search" name="q" value="{{ $search }}" class="form-control form-control-sm" placeholder="{{ __('Buscar por producto o SKU') }}"></div>
    <div class="col-auto">
        <div class="form-check mb-0">
            <input class="form-check-input" type="checkbox" name="bajo" value="1" id="bajo" @checked($lowOnly)>
            <label class="form-check-label small" for="bajo">{{ __('Solo stock bajo (:threshold o menos)', ['threshold' => $threshold]) }}</label>
        </div>
    </div>
    <div class="col-auto"><button class="btn btn-sm btn-outline-secondary">{{ __('Filtrar') }}</button></div>
</form>

<div class="card"><div class="table-responsive">
<table class="table align-middle mb-0">
    <thead><tr><th>{{ __('Producto') }}</th><th>{{ __('Variante') }}</th><th>{{ __('SKU') }}</th><th>{{ __('Stock') }}</th><th></th></tr></thead>
    <tbody>
    @forelse ($variants as $variant)
        <tr>
            <td>{{ $variant->product->translate('name') }}</td>
            <td>{{ $variant->label() ?: __('Única') }}</td>
            <td class="small">{{ $variant->sku ?? '—' }}</td>
            <td>
                <span @class(['badge', 'text-bg-danger' => $variant->stock === 0, 'text-bg-warning' => $variant->stock > 0 && $variant->stock <= $threshold, 'text-bg-light border' => $variant->stock > $threshold])>{{ $variant->stock }}</span>
            </td>
            <td class="text-end"><a href="{{ route('admin.inventory.show', $variant) }}" class="btn btn-sm btn-outline-secondary">{{ __('Ajustar') }}</a></td>
        </tr>
    @empty
        <tr><td colspan="5" class="text-body-secondary">{{ __('No hay variantes con inventario.') }}</td></tr>
    @endforelse
    </tbody>
</table>
</div></div>
<div class="mt-3">{{ $variants->links('pagination::bootstrap-5') }}</div>
@endsection
