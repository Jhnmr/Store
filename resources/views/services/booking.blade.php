@extends('layouts.app')

@section('title', __('Reservar').' · '.$product->translate('name'))

@section('content')
<h1 class="h3">{{ __('Reservar') }}: {{ $product->translate('name') }}</h1>
<p class="text-body-secondary">
    {{ __('Duración: :minutes minutos', ['minutes' => $product->duration_minutes]) }} ·
    {{ __('Precio desde') }} @price($product->price) ·
    {{ __('Horas en :timezone', ['timezone' => $timezone]) }}
</p>

@if ($days === [])
    <div class="alert alert-info">{{ __('Por ahora no hay fechas disponibles para reservar en línea.') }}
        @if ($product->acceptsQuotes())
            <a href="{{ route('services.quote', $product) }}">{{ __('Solicita una cotización') }}</a>
        @endif
    </div>
@else
<div class="row g-4">
    <div class="col-lg-5">
        <h2 class="h6">{{ __('1. Elige el día') }}</h2>
        <div class="d-flex flex-wrap gap-2 mb-4">
            @foreach ($days as $day)
                <a href="{{ route('services.booking', ['product' => $product, 'fecha' => $day->format('Y-m-d')]) }}"
                    @class(['btn btn-sm text-center', 'btn-primary' => $date === $day->format('Y-m-d'), 'btn-outline-secondary' => $date !== $day->format('Y-m-d')])
                    style="min-width: 4.5rem">
                    <span class="d-block small">{{ $day->locale(app()->getLocale())->isoFormat('ddd') }}</span>
                    <span class="d-block fw-semibold">{{ $day->format('d/m') }}</span>
                </a>
            @endforeach
        </div>
    </div>

    <div class="col-lg-7">
        <form method="POST" action="{{ route('services.booking.store', $product) }}" class="card card-body" novalidate>
            @csrf
            @include('services._honeypot')
            <input type="hidden" name="date" value="{{ $date }}">

            <h2 class="h6">{{ __('2. Elige la hora') }}</h2>
            @if ($slots === [])
                <p class="text-body-secondary">{{ __('No quedan horas libres ese día. Prueba con otro.') }}</p>
            @else
                <div class="d-flex flex-wrap gap-2 mb-3">
                    @foreach ($slots as $slot)
                        <input type="radio" class="btn-check" name="time" id="time-{{ $slot->format('Hi') }}" value="{{ $slot->format('H:i') }}" autocomplete="off" @checked(old('time') === $slot->format('H:i'))>
                        <label class="btn btn-sm btn-outline-primary" for="time-{{ $slot->format('Hi') }}">{{ $slot->format('H:i') }}</label>
                    @endforeach
                </div>
                @error('time')<div class="text-danger small mb-3">{{ $message }}</div>@enderror

                <h2 class="h6 mt-2">{{ __('3. Tus datos') }}</h2>
                <div class="row">
                    <div class="col-md-6"><x-field name="name" :label="__('Nombre completo')" :value="$user?->name" maxlength="120" required autocomplete="name" /></div>
                    <div class="col-md-6"><x-field name="email" type="email" :label="__('Correo electrónico')" :value="$user?->email" maxlength="150" required autocomplete="email" /></div>
                </div>
                <x-field name="phone" type="tel" :label="__('Teléfono o WhatsApp')" :value="$user?->phone" maxlength="30" required autocomplete="tel" />
                <x-field name="location" :label="__('Lugar del servicio (si aplica)')" maxlength="255" />
                <div class="mb-3">
                    <label for="customer_note" class="form-label">{{ __('Comentarios (opcional)') }}</label>
                    <textarea id="customer_note" name="customer_note" rows="3" maxlength="2000" class="form-control">{{ old('customer_note') }}</textarea>
                </div>
                <p class="small text-body-secondary">{{ __('La reserva queda por confirmar hasta que te escribamos.') }}</p>
                <div><button type="submit" class="btn btn-primary">{{ __('Reservar') }}</button></div>
            @endif
        </form>
    </div>
</div>
@endif
@endsection
