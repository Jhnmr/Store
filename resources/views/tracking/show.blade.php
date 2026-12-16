@extends('layouts.app')

@section('title', __('Seguimiento').' '.$order->tracking_code)

@push('head')
    <meta name="robots" content="noindex">
@endpush

@section('content')
@php
    $tz = \App\Models\Booking::timezone();
    $headline = match ($order->status) {
        'pending' => __('Esperando la confirmación del pago'),
        'paid', 'preparing' => __('Estamos preparando tu pedido'),
        'shipped' => __('¡Tu pedido va en camino!'),
        'failed' => __('No pudimos entregar tu pedido'),
        'returned' => __('Tu pedido regresó a la tienda'),
        'delivered' => $order->isHomeDelivery() ? __('¡Pedido entregado!') : __('¡Pedido retirado!'),
        'cancelled' => __('Este pedido fue cancelado'),
        default => $order->statusLabel(),
    };
    $courierName = $order->courier ? \Illuminate\Support\Str::of($order->courier->name)->before(' ')->toString() : null;
    $delivered = $order->status === 'delivered' ? $order->deliveryAttempts()->where('outcome', 'delivered')->latest('id')->first() : null;
@endphp
<div style="max-width: 880px; margin: 0 auto" class="py-md-3">
    <div class="text-center mb-4">
        <p class="small text-body-secondary mb-1">{{ __('Código de seguimiento') }} · <span class="font-monospace">{{ $order->tracking_code }}</span></p>
        <h1 class="h3 mb-2">{{ $headline }}</h1>
        @if ($order->status === 'shipped' && $courierName)
            <p class="mb-0">{{ __(':name lleva tu pedido hacia :city.', ['name' => $courierName, 'city' => $order->city ?: $order->region_name]) }}</p>
        @elseif ($order->status === 'failed' && $order->delivery_date)
            <p class="mb-0">{{ __('Lo intentaremos de nuevo el :date.', ['date' => $order->delivery_date->translatedFormat('l j \d\e F')]) }}</p>
        @elseif ($order->status === 'failed')
            <p class="mb-0">{{ __('Te contactaremos para coordinar otro intento.') }}</p>
        @elseif ($delivered)
            <p class="mb-0">{{ __('Recibió :name el :date.', ['name' => $delivered->recipient_name, 'date' => $delivered->created_at->setTimezone($tz)->translatedFormat('j \d\e F, H:i')]) }}</p>
        @endif
    </div>

    <div class="card card-body mb-4 py-4">
        <ol class="track-steps" aria-label="{{ __('Estado del pedido') }}">
            @foreach ($steps as $step)
                @if (! $loop->first)
                    <li class="track-arrow" aria-hidden="true"></li>
                @endif
                <li class="track-step is-{{ $step['state'] }}" @if ($step['state'] === 'current' || $step['state'] === 'bad') aria-current="step" @endif>
                    <span class="track-dot" aria-hidden="true">{{ match ($step['state']) { 'done' => '✓', 'bad' => '!', default => $loop->iteration } }}</span>
                    <span>
                        <span class="track-label d-block fw-semibold">{{ $step['label'] }}</span>
                        @if ($step['at'])
                            <span class="d-block small text-body-secondary">{{ $step['at']->setTimezone($tz)->translatedFormat('j M, H:i') }}</span>
                        @endif
                        @if ($step['detail'])
                            <span class="d-block small">{{ $step['detail'] }}</span>
                        @endif
                    </span>
                </li>
            @endforeach
        </ol>
    </div>

    <div class="row g-4">
        <div class="col-md-7">
            <h2 class="h6">{{ __('Historial') }}</h2>
            <ul class="list-unstyled small mb-0">
                @foreach ($events as $event)
                    <li class="border-start border-2 ps-3 pb-3 position-relative">
                        <div class="fw-semibold">{{ $event['label'] }}</div>
                        <div class="text-body-secondary">{{ $event['at']->setTimezone($tz)->translatedFormat('j \d\e F, H:i') }}</div>
                        @if ($event['note'])<div>{{ $event['note'] }}</div>@endif
                    </li>
                @endforeach
            </ul>
        </div>
        <div class="col-md-5">
            <div class="card card-body bg-body-tertiary">
                <p class="small mb-1"><strong>{{ __('Pedido') }}:</strong> {{ $order->reference }}</p>
                <p class="small mb-1"><strong>{{ __('Entrega') }}:</strong> {{ $order->shipping_label }}</p>
                @if ($order->isHomeDelivery() && ($order->city || $order->region_name))
                    <p class="small mb-1"><strong>{{ __('Destino') }}:</strong> {{ collect([$order->city, $order->region_name])->filter()->join(', ') }}</p>
                @endif
                @if ($order->tracking_number)
                    <p class="small mb-1"><strong>{{ __('Número de guía') }}:</strong> {{ $order->tracking_number }}</p>
                @endif
                <div class="mt-2">
                    @include('partials.whatsapp-button', [
                        'message' => __('Hola, tengo una consulta sobre mi pedido :reference (seguimiento :code).', ['reference' => $order->reference, 'code' => $order->tracking_code]),
                        'label' => __('Preguntar por WhatsApp'),
                        'class' => 'btn-sm',
                    ])
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
