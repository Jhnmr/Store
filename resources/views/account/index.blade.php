@extends('layouts.app')

@section('title', __('Mi cuenta'))

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h3 mb-0">{{ __('Mi cuenta') }}</h1>
    <form method="POST" action="{{ route('logout') }}">
        @csrf
        <button type="submit" class="btn btn-outline-secondary btn-sm">{{ __('Cerrar sesión') }}</button>
    </form>
</div>

<div class="row g-4">
    <div class="col-lg-6">
        <div class="card">
            <div class="card-body">
                <h2 class="h5 card-title">{{ __('Mis datos') }}</h2>
                <form method="POST" action="{{ route('user-profile-information.update') }}" novalidate>
                    @csrf
                    @method('PUT')
                    <x-field name="name" bag="updateProfileInformation" :label="__('Nombre completo')" :value="$user->name" required />
                    <x-field name="email" type="email" bag="updateProfileInformation" :label="__('Correo electrónico')" :value="$user->email" required
                        :help="__('Si cambias el correo tendrás que verificarlo de nuevo.')" />
                    <x-field name="phone" bag="updateProfileInformation" :label="__('Teléfono')" :value="$user->phone" />
                    <button type="submit" class="btn btn-primary">{{ __('Guardar') }}</button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card">
            <div class="card-body">
                <h2 class="h5 card-title">{{ __('Cambiar contraseña') }}</h2>
                <form method="POST" action="{{ route('user-password.update') }}" novalidate>
                    @csrf
                    @method('PUT')
                    <x-field name="current_password" type="password" bag="updatePassword" :label="__('Contraseña actual')" required autocomplete="current-password" />
                    <x-field name="password" type="password" bag="updatePassword" :label="__('Contraseña nueva')" required autocomplete="new-password"
                        :help="__('Mínimo 10 caracteres, con letras y números.')" />
                    <x-field name="password_confirmation" type="password" bag="updatePassword" :label="__('Repite la contraseña')" required autocomplete="new-password" />
                    <button type="submit" class="btn btn-primary">{{ __('Cambiar contraseña') }}</button>
                </form>
            </div>
        </div>
    </div>
</div>

@if ($orders->isNotEmpty())
    <h2 class="h5 mt-5">{{ __('Mis pedidos') }}</h2>
    <div class="card"><div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead><tr><th>{{ __('Pedido') }}</th><th>{{ __('Fecha') }}</th><th>{{ __('Estado') }}</th><th class="text-end">{{ __('Total') }}</th><th></th></tr></thead>
            <tbody>
            @foreach ($orders as $order)
                <tr>
                    <td>{{ $order->reference }}</td>
                    <td>{{ $order->created_at->format('d/m/Y') }}</td>
                    <td>{{ $order->statusLabel() }}</td>
                    <td class="text-end small">{{ $order->money($order->total) }}</td>
                    <td class="text-end"><a href="{{ route('account.orders.show', $order) }}" class="btn btn-sm btn-outline-secondary">{{ __('Ver') }}</a></td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div></div>
@endif

@if ($bookings->isNotEmpty())
    <h2 class="h5 mt-5">{{ __('Mis reservas') }}</h2>
    <div class="card"><div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead><tr><th>{{ __('Código') }}</th><th>{{ __('Servicio') }}</th><th>{{ __('Fecha y hora') }}</th><th>{{ __('Estado') }}</th><th></th></tr></thead>
            <tbody>
            @foreach ($bookings as $booking)
                <tr>
                    <td>{{ $booking->reference }}</td>
                    <td>{{ $booking->product?->translate('name') }}</td>
                    <td>{{ $booking->localStart()->format('d/m/Y H:i') }}</td>
                    <td>{{ $booking->statusLabel() }}</td>
                    <td class="text-end">
                        @if (in_array($booking->id, $cancellable, true))
                            <form method="POST" action="{{ route('account.bookings.cancel', $booking) }}" data-confirm="{{ __('¿Cancelar esta reserva?') }}">
                                @csrf
                                <button type="submit" class="btn btn-sm btn-outline-danger">{{ __('Cancelar') }}</button>
                            </form>
                        @endif
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div></div>
@endif

@if ($quotes->isNotEmpty())
    <h2 class="h5 mt-5">{{ __('Mis cotizaciones') }}</h2>
    <div class="card"><div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead><tr><th>{{ __('Código') }}</th><th>{{ __('Servicio') }}</th><th>{{ __('Enviada') }}</th><th>{{ __('Estado') }}</th><th>{{ __('Precio') }}</th></tr></thead>
            <tbody>
            @foreach ($quotes as $quote)
                <tr>
                    <td>{{ $quote->reference }}</td>
                    <td>{{ $quote->product?->translate('name') ?? '—' }}</td>
                    <td>{{ $quote->created_at->format('d/m/Y') }}</td>
                    <td>{{ $quote->statusLabel() }}</td>
                    <td>@if ($quote->quoted_amount !== null && $quote->quoted_at) @price($quote->quoted_amount) @else — @endif</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div></div>
@endif


@endsection
