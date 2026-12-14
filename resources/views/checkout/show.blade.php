@extends('layouts.app')

@section('title', __('Finalizar compra'))

@section('content')
<h1 class="h3 mb-4">{{ __('Finalizar compra') }}</h1>

<form method="POST" action="{{ route('checkout.store') }}" id="checkout-form" data-shipping-url="{{ route('checkout.shipping') }}" novalidate>
    @csrf
    <div class="row g-4">
        <div class="col-lg-7">
            <div class="card card-body mb-4">
                <h2 class="h6 mb-3">{{ __('Tus datos') }}</h2>
                @guest
                    <p class="small text-body-secondary">{{ __('Puedes comprar sin cuenta.') }} <a href="{{ route('login') }}">{{ __('¿Ya tienes cuenta? Inicia sesión') }}</a></p>
                @endguest
                <x-field name="name" :label="__('Nombre completo')" :value="$user?->name" maxlength="120" autocomplete="name" required />
                <div class="row">
                    <div class="col-md-6"><x-field name="email" type="email" :label="__('Correo electrónico')" :value="$user?->email" maxlength="150" autocomplete="email" required /></div>
                    <div class="col-md-6"><x-field name="phone" type="tel" :label="__('Teléfono o WhatsApp')" :value="$user?->phone" maxlength="30" autocomplete="tel" required /></div>
                </div>
            </div>

            <div class="card card-body mb-4">
                <h2 class="h6 mb-3">{{ __('Entrega en :country', ['country' => $country->localizedName()]) }}</h2>
                <div class="mb-3">
                    <label for="region_id" class="form-label">{{ __('Departamento o provincia') }}</label>
                    <select id="region_id" name="region_id" class="form-select @error('region_id') is-invalid @enderror">
                        <option value="">{{ __('Elige uno') }}</option>
                        @foreach ($regions as $region)
                            <option value="{{ $region->id }}" @selected((int) old('region_id') === $region->id)>{{ $region->name }}</option>
                        @endforeach
                    </select>
                    @error('region_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <div class="mb-3" id="shipping-options">
                    <div class="form-label">{{ __('Forma de entrega') }}</div>
                    @forelse ($options as $option)
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="shipping" id="ship-{{ $option['key'] }}" value="{{ $option['key'] }}" data-needs-address="{{ $option['needs_address'] ? 1 : 0 }}" @checked(old('shipping', $loop->first ? $option['key'] : null) === $option['key'])>
                            <label class="form-check-label" for="ship-{{ $option['key'] }}">{{ $option['label'] }} — <strong>{{ $option['price'] }}</strong>@if ($option['delivery_time']) <span class="text-body-secondary small">({{ $option['delivery_time'] }})</span>@endif</label>
                        </div>
                    @empty
                        <p class="small text-body-secondary mb-0">{{ __('Elige tu departamento o provincia para ver las formas de entrega.') }}</p>
                    @endforelse
                    @error('shipping')<div class="text-danger small">{{ $message }}</div>@enderror
                </div>

                <div id="address-fields">
                    <x-field name="city" :label="__('Ciudad o municipio')" maxlength="80" autocomplete="address-level2" />
                    <x-field name="address" :label="__('Dirección')" maxlength="255" autocomplete="street-address" />
                    <x-field name="address_reference" :label="__('Puntos de referencia (opcional)')" maxlength="255" />
                </div>
            </div>

            <div class="card card-body mb-4">
                <h2 class="h6 mb-3">{{ __('Forma de pago') }}</h2>
                @forelse ($payments as $method)
                    <div class="form-check mb-2">
                        <input class="form-check-input @error('payment') is-invalid @enderror" type="radio" name="payment" id="pay-{{ $method->key() }}" value="{{ $method->key() }}" @checked(old('payment', $loop->first ? $method->key() : null) === $method->key())>
                        <label class="form-check-label" for="pay-{{ $method->key() }}">
                            {{ $method->name() }}
                            <span class="d-block small text-body-secondary">{{ $method->checkoutHint() }}</span>
                        </label>
                    </div>
                @empty
                    <p class="small text-body-secondary mb-0">{{ __('Después de confirmar te contactaremos para coordinar el pago.') }}</p>
                @endforelse
                @error('payment')<div class="text-danger small">{{ $message }}</div>@enderror
            </div>

            <div class="card card-body">
                <label for="customer_note" class="form-label">{{ __('Comentarios sobre tu pedido (opcional)') }}</label>
                <textarea id="customer_note" name="customer_note" rows="2" maxlength="1000" class="form-control">{{ old('customer_note') }}</textarea>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="card card-body">
                <h2 class="h6 mb-3">{{ __('Tu pedido') }}</h2>
                <ul class="list-unstyled small mb-3">
                    @foreach ($items as $item)
                        <li class="d-flex justify-content-between gap-2 mb-2">
                            <span>{{ $item->quantity }} × {{ $item->variant->product->translate('name') }} @if ($label = $item->variant->label())<span class="text-body-secondary">({{ $label }})</span>@endif</span>
                            <span class="text-nowrap">@price($item->lineTotal())</span>
                        </li>
                    @endforeach
                </ul>
                <div class="d-flex justify-content-between border-top pt-2"><span>{{ __('Subtotal') }}</span><strong>@price($totals['subtotal'])</strong></div>
                @if ($totals['coupon'])
                    <div class="d-flex justify-content-between text-success small mt-1">
                        <span>{{ __('Cupón :code', ['code' => $totals['coupon']->code]) }}@if ($totals['coupon']->freeShipping()) · {{ __('Envío gratis') }}@endif</span>
                        @if ($totals['discount'] > 0)<span>-@price($totals['discount'])</span>@endif
                    </div>
                @endif
                <p class="small text-body-secondary mt-2">{{ __('El costo de envío se suma según la forma de entrega.') }}</p>
                <p class="small text-body-secondary">{{ __('Al confirmar verás las instrucciones de pago. Tu pedido se prepara cuando el pago esté confirmado, salvo el pago contra entrega.') }}</p>
                @if ($terms)
                    <p class="small text-body-secondary">{{ __('Al confirmar aceptas los') }} <a href="{{ route('pages.show', $terms) }}" target="_blank" rel="noopener">{{ $terms->translate('title') }}</a>.</p>
                @endif
                <button type="submit" class="btn btn-primary w-100">{{ __('Confirmar pedido') }}</button>
            </div>
        </div>
    </div>
</form>

<template id="shipping-option-template">
    <div class="form-check">
        <input class="form-check-input" type="radio" name="shipping">
        <label class="form-check-label"></label>
    </div>
</template>
<script type="application/json" id="checkout-labels">@json(['empty' => __('No hay envío a domicilio para esa zona. Puedes retirar en tienda o escribirnos.'), 'title' => __('Forma de entrega')])</script>
@endsection
