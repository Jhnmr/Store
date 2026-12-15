@extends('layouts.app')

@section('title', __('Mi cuenta'))

@section('content')
@php
    // El formulario de edición se abre solo si hubo un error o un cambio guardado en él.
    $editOpen = $errors->getBag('updateProfileInformation')->any() || $errors->getBag('updatePassword')->any() || $errors->has('avatar')
        || in_array(session('status'), ['profile-information-updated', 'password-updated'], true);
    $tabs = array_filter([
        'pedidos' => [__('Mis pedidos'), $orders->count()],
        'deseos' => [__('Lista de deseos'), $wishlist->count()],
        'avisos' => $stockAlerts->isNotEmpty() ? [__('Avisos de stock'), $stockAlerts->count()] : null,
        'reservas' => $bookings->isNotEmpty() ? [__('Mis reservas'), $bookings->count()] : null,
        'cotizaciones' => $quotes->isNotEmpty() ? [__('Mis cotizaciones'), $quotes->count()] : null,
        'soporte' => [__('Soporte'), $tickets->where('status', 'answered')->count() ?: $tickets->count()],
    ]);
@endphp

<div class="d-flex flex-wrap align-items-center gap-3 mb-4">
    @if ($avatar = $user->avatarUrl())
        <img src="{{ $avatar }}" alt="" width="64" height="64" class="avatar">
    @else
        <span class="avatar fs-4" style="width: 64px; height: 64px" aria-hidden="true">{{ $user->initials() }}</span>
    @endif
    <div class="flex-grow-1">
        <h1 class="h4 mb-0">{{ __('Hola, :name', ['name' => \Illuminate\Support\Str::before($user->name, ' ') ?: $user->name]) }}</h1>
        <div class="small text-body-secondary">{{ $user->email }}@if ($user->phone) · {{ $user->phone }}@endif</div>
    </div>
    <div class="d-flex gap-2">
        <button class="btn btn-outline-primary btn-sm" type="button" data-bs-toggle="collapse" data-bs-target="#account-edit"
            aria-expanded="{{ $editOpen ? 'true' : 'false' }}" aria-controls="account-edit">{{ __('Editar mis datos') }}</button>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="btn btn-outline-secondary btn-sm">{{ __('Cerrar sesión') }}</button>
        </form>
    </div>
</div>

{{-- Datos, foto y contraseña: escondidos hasta que se toca "Editar mis datos". --}}
<div @class(['collapse', 'show' => $editOpen]) id="account-edit">
    <div class="row g-4 mb-4">
        <div class="col-lg-4">
            <div class="card h-100">
                <div class="card-body">
                    <h2 class="h6 card-title">{{ __('Foto de perfil') }}</h2>
                    <form method="POST" action="{{ route('account.avatar') }}" enctype="multipart/form-data">
                        @csrf
                        <input type="file" name="avatar" accept="image/png,image/jpeg,image/webp" required aria-label="{{ __('Foto de perfil') }}"
                            class="form-control form-control-sm mb-2 @error('avatar') is-invalid @enderror">
                        @error('avatar')<div class="invalid-feedback d-block mb-2">{{ $message }}</div>@enderror
                        <button type="submit" class="btn btn-primary btn-sm">{{ __('Subir foto') }}</button>
                    </form>
                    @if ($user->avatar_path)
                        <form method="POST" action="{{ route('account.avatar.destroy') }}" class="mt-2">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-link btn-sm text-danger p-0">{{ __('Quitar foto') }}</button>
                        </form>
                    @endif
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card h-100">
                <div class="card-body">
                    <h2 class="h6 card-title">{{ __('Mis datos') }}</h2>
                    <form method="POST" action="{{ route('user-profile-information.update') }}" novalidate>
                        @csrf
                        @method('PUT')
                        <x-field name="name" bag="updateProfileInformation" :label="__('Nombre completo')" :value="$user->name" required />
                        <x-field name="email" type="email" bag="updateProfileInformation" :label="__('Correo electrónico')" :value="$user->email" required
                            :help="__('Si cambias el correo tendrás que verificarlo de nuevo.')" />
                        <x-field name="phone" bag="updateProfileInformation" :label="__('Teléfono')" :value="$user->phone" />
                        <button type="submit" class="btn btn-primary btn-sm">{{ __('Guardar') }}</button>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card h-100">
                <div class="card-body">
                    <h2 class="h6 card-title">{{ __('Cambiar contraseña') }}</h2>
                    <form method="POST" action="{{ route('user-password.update') }}" novalidate>
                        @csrf
                        @method('PUT')
                        <x-field name="current_password" type="password" bag="updatePassword" :label="__('Contraseña actual')" required autocomplete="current-password" />
                        <x-field name="password" type="password" bag="updatePassword" :label="__('Contraseña nueva')" required autocomplete="new-password"
                            :help="__('Mínimo 10 caracteres, con letras y números.')" />
                        <x-field name="password_confirmation" type="password" bag="updatePassword" :label="__('Repite la contraseña')" required autocomplete="new-password" />
                        <button type="submit" class="btn btn-primary btn-sm">{{ __('Cambiar contraseña') }}</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<ul class="nav nav-pills flex-nowrap overflow-x-auto mb-3 pb-1" role="tablist" id="account-tabs">
    @foreach ($tabs as $key => [$tabLabel, $count])
        <li class="nav-item" role="presentation">
            <button @class(['nav-link text-nowrap', 'active' => $loop->first]) id="tab-{{ $key }}" data-bs-toggle="pill" data-bs-target="#{{ $key }}"
                type="button" role="tab" aria-controls="{{ $key }}" aria-selected="{{ $loop->first ? 'true' : 'false' }}">
                {{ $tabLabel }} <span class="badge text-bg-light border ms-1">{{ $count }}</span>
            </button>
        </li>
    @endforeach
</ul>

<div class="tab-content">
<div class="tab-pane fade show active" id="pedidos" role="tabpanel" aria-labelledby="tab-pedidos">
@if ($orders->isEmpty())
    <div class="text-center text-body-secondary py-5">
        <p>{{ __('Todavía no tienes pedidos.') }}</p>
        <a href="{{ route('catalog.index') }}" class="btn btn-primary">{{ __('Ver la tienda') }}</a>
    </div>
@endif
@if ($orders->isNotEmpty())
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

</div>

<div class="tab-pane fade" id="deseos" role="tabpanel" aria-labelledby="tab-deseos">
@if ($wishlist->isEmpty())
    <div class="text-center text-body-secondary py-5">
        <p>{{ __('Toca el corazón de un producto para guardarlo aquí.') }}</p>
        <a href="{{ route('catalog.index') }}" class="btn btn-primary">{{ __('Ver la tienda') }}</a>
    </div>
@else
    <div class="row row-cols-2 row-cols-md-3 row-cols-lg-4 g-3">
        @foreach ($wishlist as $product)
            <div class="col">@include('catalog._card', ['product' => $product])</div>
        @endforeach
    </div>
@endif
</div>

<div class="tab-pane fade" id="soporte" role="tabpanel" aria-labelledby="tab-soporte">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <p class="text-body-secondary mb-0">{{ __('Tus conversaciones con la tienda.') }}</p>
        <a href="{{ route('support.create') }}" class="btn btn-sm btn-primary">{{ __('Nueva solicitud') }}</a>
    </div>
    @if ($tickets->isEmpty())
        <p class="text-center text-body-secondary py-4">{{ __('No tienes solicitudes de soporte.') }} <a href="{{ route('help.index') }}">{{ __('Ver la ayuda') }}</a></p>
    @else
        <div class="list-group">
            @foreach ($tickets as $ticket)
                <a href="{{ route('support.show', $ticket) }}" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center gap-2">
                    <div>
                        <div>{{ $ticket->subject }}</div>
                        <div class="small text-body-secondary">{{ $ticket->reference }} · {{ $ticket->last_message_at?->diffForHumans() }}</div>
                    </div>
                    <span class="badge text-bg-{{ $ticket->statusColor() }}">{{ $ticket->statusLabel() }}</span>
                </a>
            @endforeach
        </div>
    @endif
</div>

@if ($stockAlerts->isNotEmpty())
<div class="tab-pane fade" id="avisos" role="tabpanel" aria-labelledby="tab-avisos">
    <ul class="list-group">
        @foreach ($stockAlerts as $alert)
            <li class="list-group-item d-flex justify-content-between align-items-center gap-2">
                <div>
                    <a href="{{ route('catalog.product', $alert->variant->product) }}">{{ $alert->variant->product->translate('name') }}</a>
                    @if ($variantLabel = $alert->variant->label())<span class="small text-body-secondary">· {{ $variantLabel }}</span>@endif
                    <div class="small text-body-secondary">
                        {{ $alert->notified_at ? __('Te avisamos el :date', ['date' => $alert->notified_at->format('d/m/Y')]) : __('Esperando stock') }}
                    </div>
                </div>
                <form method="POST" action="{{ route('account.stock-alerts.destroy', $alert) }}">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-sm btn-outline-secondary">{{ __('Quitar') }}</button>
                </form>
            </li>
        @endforeach
    </ul>
</div>
@endif

@if ($bookings->isNotEmpty())
<div class="tab-pane fade" id="reservas" role="tabpanel" aria-labelledby="tab-reservas">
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
</div>
@endif

@if ($quotes->isNotEmpty())
<div class="tab-pane fade" id="cotizaciones" role="tabpanel" aria-labelledby="tab-cotizaciones">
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
</div>
@endif

</div>
@endsection
