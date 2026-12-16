@extends('layouts.admin')

@section('title', __('Mis entregas'))

@section('content')
<ul class="nav nav-pills mb-3 gap-1">
    <li class="nav-item"><a href="{{ route('admin.deliveries.index') }}" @class(['nav-link py-1', 'active' => ! $done])>{{ __('Por entregar') }} <span class="badge text-bg-light border">{{ $pendingCount }}</span></a></li>
    <li class="nav-item"><a href="{{ route('admin.deliveries.index', ['ver' => 'entregadas']) }}" @class(['nav-link py-1', 'active' => $done])>{{ __('Terminadas (30 días)') }}</a></li>
</ul>

@forelse ($orders as $order)
    <a href="{{ route('admin.deliveries.show', $order) }}" class="card card-body mb-2 text-decoration-none text-body">
        <div class="d-flex justify-content-between align-items-start gap-2">
            <div>
                <div class="fw-semibold">{{ $order->name }}</div>
                <div class="small text-body-secondary">{{ $order->reference }} · {{ trans_choice(':count producto|:count productos', $order->items_count, ['count' => $order->items_count]) }}</div>
                @if ($order->address)
                    <div class="small mt-1">{{ $order->address }}, {{ $order->city }}</div>
                @endif
                @if ($order->delivery_date)
                    <div @class(['small mt-1 fw-semibold', 'text-danger' => $order->delivery_date->isPast() && ! $order->delivery_date->isToday()])>
                        {{ $order->delivery_date->isToday() ? __('Entregar hoy') : __('Entregar el :date', ['date' => $order->delivery_date->translatedFormat('D j M')]) }}
                    </div>
                @endif
                @if ($order->delivery_attempts > 0 && $order->status !== 'delivered')
                    <div class="small text-body-secondary">{{ trans_choice(':count intento|:count intentos', $order->delivery_attempts, ['count' => $order->delivery_attempts]) }}</div>
                @endif
            </div>
            @include('admin.orders._status', ['order' => $order])
        </div>
    </a>
@empty
    <div class="card card-body text-center text-body-secondary">
        {{ $done ? __('Todavía no tienes entregas en los últimos 30 días.') : __('No tienes entregas pendientes. Cuando te asignen un pedido aparecerá aquí y te llegará un correo.') }}
    </div>
@endforelse
@endsection
