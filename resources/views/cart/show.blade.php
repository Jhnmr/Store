@extends('layouts.app')

@section('title', __('Carrito'))

@section('content')
<h1 class="h3 mb-4">{{ __('Carrito') }}</h1>

@foreach ($notices as $notice)
    <div class="alert alert-warning">{{ $notice }}</div>
@endforeach

@if ($items->isEmpty())
    <p class="text-body-secondary">{{ __('Tu carrito está vacío.') }}</p>
    <a href="{{ route('catalog.index') }}" class="btn btn-primary">{{ __('Ver la tienda') }}</a>
@else
<div class="row g-4">
    <div class="col-lg-8">
        <div class="card"><div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead><tr><th>{{ __('Producto') }}</th><th>{{ __('Precio') }}</th><th style="width: 9rem">{{ __('Cantidad') }}</th><th class="text-end">{{ __('Subtotal') }}</th><th></th></tr></thead>
                <tbody>
                @foreach ($items as $item)
                    @php
                        $product = $item->variant->product;
                        $cover = $product->images->first();
                        $limit = $product->track_inventory ? min($max, $item->variant->stock) : $max;
                    @endphp
                    <tr>
                        <td>
                            <div class="d-flex align-items-center gap-3">
                                @if ($cover)<img src="{{ $cover->url() }}" alt="" width="56" height="56" class="rounded border object-fit-cover">@endif
                                <div>
                                    <a href="{{ route('catalog.product', $product) }}" class="text-body">{{ $product->translate('name') }}</a>
                                    @if ($label = $item->variant->label())<div class="small text-body-secondary">{{ $label }}</div>@endif
                                </div>
                            </div>
                        </td>
                        <td class="text-nowrap small">@price($item->unitPrice())</td>
                        <td>
                            <form method="POST" action="{{ route('cart.update', $item) }}" class="d-flex gap-1">
                                @csrf
                                @method('PATCH')
                                <input type="number" name="quantity" value="{{ $item->quantity }}" min="0" max="{{ $limit }}" class="form-control form-control-sm" aria-label="{{ __('Cantidad') }}">
                                <button class="btn btn-sm btn-outline-secondary">{{ __('Cambiar') }}</button>
                            </form>
                        </td>
                        <td class="text-end text-nowrap small">@price($item->lineTotal())</td>
                        <td class="text-end">
                            <form method="POST" action="{{ route('cart.destroy', $item) }}">
                                @csrf
                                @method('DELETE')
                                <button class="btn btn-sm btn-link text-danger" aria-label="{{ __('Quitar') }}">✕</button>
                            </form>
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div></div>
        <a href="{{ route('catalog.index') }}" class="btn btn-link mt-2 px-0">← {{ __('Seguir comprando') }}</a>
    </div>
    <div class="col-lg-4">
        <div class="card card-body">
            <div class="d-flex justify-content-between mb-2"><span>{{ __('Subtotal') }}</span><strong>@price($totals['subtotal'])</strong></div>
            <p class="small text-body-secondary">{{ __('El envío se calcula en el siguiente paso.') }}</p>
            <a href="{{ route('checkout.show') }}" class="btn btn-primary w-100">{{ __('Continuar con la compra') }}</a>
        </div>
    </div>
</div>
@endif
@endsection
