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
                <thead><tr><th>{{ __('Producto') }}</th><th>{{ __('Precio') }}</th><th style="width: 10rem">{{ __('Cantidad') }}</th><th class="text-end">{{ __('Subtotal') }}</th><th></th></tr></thead>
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
                            <form method="POST" action="{{ route('cart.update', $item) }}" data-qty-form>
                                @csrf
                                @method('PATCH')
                                <div class="input-group input-group-sm flex-nowrap">
                                    <button type="button" class="btn btn-outline-secondary" data-qty-step="-1" aria-label="{{ __('Quitar una unidad') }}">−</button>
                                    <input type="number" name="quantity" value="{{ $item->quantity }}" min="0" max="{{ $limit }}" class="form-control text-center" aria-label="{{ __('Cantidad') }}">
                                    <button type="button" class="btn btn-outline-secondary" data-qty-step="1" aria-label="{{ __('Agregar una unidad') }}" @disabled($item->quantity >= $limit)>+</button>
                                </div>
                                <noscript><button class="btn btn-sm btn-link px-0">{{ __('Actualizar') }}</button></noscript>
                                @if (auth()->check() && $product->track_inventory)
                                    <div class="small text-body-secondary mt-1">{{ trans_choice('Queda :count disponible|Quedan :count disponibles', $item->variant->stock, ['count' => max(0, $item->variant->stock)]) }}</div>
                                @elseif ($item->quantity >= $limit)
                                    <div class="small text-body-secondary mt-1">{{ __('Llegaste al máximo disponible') }}</div>
                                @endif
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
            @if ($totals['coupon'])
                <div class="d-flex justify-content-between align-items-center text-success small mb-2">
                    <span>{{ __('Cupón :code', ['code' => $totals['coupon']->code]) }}@if ($totals['coupon']->freeShipping()) · {{ __('Envío gratis') }}@endif</span>
                    <span class="d-flex align-items-center gap-1">
                        @if ($totals['discount'] > 0)-@price($totals['discount'])@endif
                        <form method="POST" action="{{ route('cart.coupon.destroy') }}">@csrf @method('DELETE')<button class="btn btn-sm btn-link text-danger p-0" aria-label="{{ __('Quitar cupón') }}">✕</button></form>
                    </span>
                </div>
            @else
                <form method="POST" action="{{ route('cart.coupon') }}" class="mb-2">
                    @csrf
                    <div class="input-group input-group-sm">
                        <input type="text" name="code" maxlength="40" value="{{ old('code') }}" class="form-control @error('coupon') is-invalid @enderror" placeholder="{{ __('Código de cupón') }}" aria-label="{{ __('Código de cupón') }}" autocomplete="off">
                        <button class="btn btn-outline-secondary">{{ __('Aplicar') }}</button>
                    </div>
                </form>
            @endif
            @error('coupon')<div class="text-danger small mb-2">{{ $message }}</div>@enderror
            @if ($totals['coupon_problem'])<div class="text-danger small mb-2">{{ $totals['coupon_problem'] }}</div>@endif
            <p class="small text-body-secondary">{{ __('El envío se calcula en el siguiente paso.') }}</p>
            <a href="{{ route('checkout.show') }}" class="btn btn-primary w-100">{{ __('Continuar con la compra') }}</a>
        </div>
    </div>
</div>
@endif
@endsection
