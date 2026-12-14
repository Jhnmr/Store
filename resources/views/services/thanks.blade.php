@extends('layouts.app')

@section('title', __('Solicitud enviada'))

@section('content')
<div class="text-center py-4" style="max-width: 560px; margin: 0 auto">
    <h1 class="h3">{{ $submitted['type'] === 'booking' ? __('¡Reserva recibida!') : __('¡Solicitud recibida!') }}</h1>
    <p class="lead fs-6">{{ __('Tu código de seguimiento es') }} <strong>{{ $submitted['reference'] }}</strong>.</p>
    <p class="text-body-secondary">
        {{ $submitted['type'] === 'booking'
            ? __('Te enviamos un correo con los detalles. Te avisaremos cuando confirmemos la reserva.')
            : __('Te enviamos un correo de confirmación. Te responderemos con el precio lo antes posible.') }}
    </p>
    <a href="{{ route('catalog.index') }}" class="btn btn-outline-primary mt-2">{{ __('Volver a la tienda') }}</a>
</div>
@endsection
