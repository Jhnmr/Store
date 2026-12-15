@extends('layouts.admin')

@section('title', __('Inventario').': '.$variant->product->translate('name'))

@section('actions')
    @can(\App\Support\Permissions::CATALOG_MANAGE)
        <a href="{{ route('admin.products.edit', $variant->product) }}" class="btn btn-outline-secondary">{{ __('Ver producto') }}</a>
    @endcan
@endsection

@section('content')
<div class="row g-4">
    <div class="col-lg-4">
        <div class="card card-body">
            <div class="text-body-secondary small">{{ $variant->label() ?: __('Única') }} @if ($variant->sku) · {{ $variant->sku }} @endif</div>
            <div class="display-6 my-2">{{ $variant->stock }}</div>
            <div class="small text-body-secondary mb-3">{{ __('unidades disponibles') }}</div>

            <form method="POST" action="{{ route('admin.inventory.store', $variant) }}" novalidate>
                @csrf
                <div class="mb-3">
                    <label for="mode" class="form-label">{{ __('Operación') }}</label>
                    <select id="mode" name="mode" class="form-select">
                        <option value="sumar" @selected(old('mode') === 'sumar')>{{ __('Sumar unidades') }}</option>
                        <option value="restar" @selected(old('mode') === 'restar')>{{ __('Restar unidades') }}</option>
                        <option value="fijar" @selected(old('mode') === 'fijar')>{{ __('Fijar el total (conteo)') }}</option>
                    </select>
                </div>
                <x-field name="quantity" type="number" min="0" :label="__('Cantidad')" value="1" />
                <div class="mb-3">
                    <label for="reason" class="form-label">{{ __('Motivo') }}</label>
                    <select id="reason" name="reason" class="form-select">
                        @foreach ($reasons as $key => $label)
                            @continue(in_array($key, ['sale', 'order_cancelled'], true))
                            <option value="{{ $key }}" @selected(old('reason', 'purchase') === $key)>{{ __($label) }}</option>
                        @endforeach
                    </select>
                </div>
                <x-field name="note" :label="__('Nota (opcional)')" maxlength="255" />
                <button type="submit" class="btn btn-primary">{{ __('Guardar movimiento') }}</button>
            </form>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card"><div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead><tr><th>{{ __('Fecha') }}</th><th>{{ __('Cambio') }}</th><th>{{ __('Quedó en') }}</th><th>{{ __('Motivo') }}</th><th>{{ __('Usuario') }}</th></tr></thead>
            <tbody>
            @forelse ($movements as $movement)
                <tr>
                    <td class="small text-nowrap">{{ $movement->created_at?->format('Y-m-d H:i') }}</td>
                    <td @class(['text-success' => $movement->quantity > 0, 'text-danger' => $movement->quantity < 0])>{{ $movement->quantity > 0 ? '+' : '' }}{{ $movement->quantity }}</td>
                    <td>{{ $movement->stock_after }}</td>
                    <td>{{ __($reasons[$movement->reason] ?? $movement->reason) }} @if ($movement->note)<div class="small text-body-secondary">{{ $movement->note }}</div>@endif</td>
                    <td class="small">{{ $movement->user?->name ?? __('Sistema') }}</td>
                </tr>
            @empty
                <tr><td colspan="5" class="text-body-secondary">{{ __('Sin movimientos todavía.') }}</td></tr>
            @endforelse
            </tbody>
        </table>
        </div></div>
        <div class="mt-3">{{ $movements->links('pagination::bootstrap-5') }}</div>
    </div>
</div>
@endsection
