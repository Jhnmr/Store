@extends('layouts.admin')

@section('title', __('Carritos abandonados'))

@can(\App\Support\Permissions::SETTINGS_MANAGE)
    @section('actions')
        @include('admin.history._button', ['area' => 'carts'])
    @endsection
@endcan

@section('content')
<p class="text-body-secondary">{{ __('Carritos con productos que nadie tocó en la última hora, de los últimos 30 días. Los invitados aparecen, pero solo se le puede escribir a quien tiene cuenta.') }}</p>

<div class="row g-3 mb-4">
    <div class="col-6 col-lg-3"><div class="card card-body h-100">
        <div class="small text-body-secondary">{{ __('Carritos abandonados') }}</div>
        <div class="fs-4 fw-semibold">{{ $stats['abandoned'] }}</div>
    </div></div>
    <div class="col-6 col-lg-3"><div class="card card-body h-100">
        <div class="small text-body-secondary">{{ __('Se les puede escribir') }}</div>
        <div class="fs-4 fw-semibold">{{ $stats['reachable'] }}</div>
    </div></div>
    <div class="col-6 col-lg-3"><div class="card card-body h-100">
        <div class="small text-body-secondary">{{ __('Con recordatorio enviado') }}</div>
        <div class="fs-4 fw-semibold">{{ $stats['reminded'] }}</div>
    </div></div>
    <div class="col-6 col-lg-3"><div class="card card-body h-100">
        <div class="small text-body-secondary">{{ __('Compras después de un recordatorio') }}</div>
        <div class="fs-4 fw-semibold">{{ $stats['recovered']['orders'] }}</div>
        <div class="small text-body-secondary">@price($stats['recovered']['total'])</div>
    </div></div>
</div>

@can(\App\Support\Permissions::SETTINGS_MANAGE)
<div class="card mb-4"><div class="card-body">
    <h2 class="h6">{{ __('Correos de recordatorio') }}</h2>
    <p class="small text-body-secondary">{{ __('Se manda un primer correo y, si el cliente no vuelve, un segundo. Si el cliente cambia algo en su carrito, la cuenta empieza de nuevo. Cada correo trae un enlace para dejar de recibirlos.') }}</p>
    <form method="POST" action="{{ route('admin.carts.settings') }}" class="row g-3 align-items-end">
        @csrf
        @method('PUT')
        <div class="col-12">
            <div class="form-check form-switch">
                <input type="hidden" name="enabled" value="0">
                <input class="form-check-input" type="checkbox" role="switch" id="enabled" name="enabled" value="1" @checked(old('enabled', $config['enabled']))>
                <label class="form-check-label" for="enabled">{{ __('Enviar recordatorios automáticamente') }}</label>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <label for="first_hours" class="form-label small">{{ __('Primer correo') }}</label>
            <div class="input-group">
                <input type="number" min="1" max="72" class="form-control" id="first_hours" name="first_hours" value="{{ old('first_hours', $config['first_hours']) }}" required>
                <span class="input-group-text">{{ __('horas') }}</span>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <label for="second_hours" class="form-label small">{{ __('Segundo correo') }}</label>
            <div class="input-group">
                <input type="number" min="2" max="168" class="form-control" id="second_hours" name="second_hours" value="{{ old('second_hours', $config['second_hours']) }}" required>
                <span class="input-group-text">{{ __('horas') }}</span>
            </div>
        </div>
        <div class="col-md-4">
            <label for="coupon_code" class="form-label small">{{ __('Cupón en el segundo correo') }}</label>
            <select class="form-select" id="coupon_code" name="coupon_code">
                <option value="">{{ __('Sin cupón') }}</option>
                @foreach ($coupons as $coupon)
                    <option value="{{ $coupon->code }}" @selected(old('coupon_code', $config['coupon_code']) === $coupon->code)>{{ $coupon->code }} · {{ $coupon->typeLabel() }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2">
            <button type="submit" class="btn btn-primary w-100">{{ __('Guardar') }}</button>
        </div>
    </form>
    @if ($coupons->isEmpty())
        <p class="small text-body-secondary mt-2 mb-0">{{ __('Para ofrecer un descuento, primero crea un cupón en Marketing → Cupones.') }}</p>
    @endif
</div></div>
@endcan

<div class="card"><div class="table-responsive">
<table class="table align-middle mb-0">
    <thead><tr><th>{{ __('Cliente') }}</th><th>{{ __('Productos') }}</th><th class="text-end">{{ __('Total') }}</th><th>{{ __('Última actividad') }}</th><th>{{ __('Recordatorios') }}</th><th></th></tr></thead>
    <tbody>
    @forelse ($carts as $cart)
        @php
            $total = $cart->items->sum(fn ($item) => $item->variant ? (float) $item->lineTotal() : 0);
        @endphp
        <tr>
            <td>
                @if ($cart->user)
                    <div class="fw-semibold">{{ $cart->user->name }}</div>
                    <div class="small text-body-secondary text-break">{{ $cart->user->email }}</div>
                    @unless ($cart->user->cart_reminders)
                        <span class="badge text-bg-secondary">{{ __('No quiere recordatorios') }}</span>
                    @endunless
                @else
                    <span class="text-body-secondary">{{ __('Invitado') }}</span>
                @endif
            </td>
            <td class="small">
                @foreach ($cart->items->take(3) as $item)
                    <div>{{ $item->quantity }} × {{ $item->variant?->product?->translate('name') ?? __('Un producto') }}</div>
                @endforeach
                @if ($cart->items->count() > 3)
                    <div class="text-body-secondary">{{ trans_choice('…y :count producto más.|…y :count productos más.', $cart->items->count() - 3, ['count' => $cart->items->count() - 3]) }}</div>
                @endif
            </td>
            <td class="text-end small text-nowrap">@price($total)</td>
            <td class="small text-nowrap">{{ $cart->updated_at->diffForHumans() }}</td>
            <td class="small">
                {{ $cart->reminders_sent }} / {{ \App\Services\Shop\CartReminders::MAX }}
                @if ($cart->reminded_at)
                    <div class="text-body-secondary">{{ $cart->reminded_at->diffForHumans() }}</div>
                @endif
            </td>
            <td class="text-end">
                @if ($reminders->canRemind($cart))
                    <form method="POST" action="{{ route('admin.carts.remind', $cart) }}" data-confirm="{{ __('¿Enviar ahora un recordatorio a :email?', ['email' => $cart->user->email]) }}">
                        @csrf
                        <button type="submit" class="btn btn-sm btn-outline-primary text-nowrap">{{ __('Enviar recordatorio') }}</button>
                    </form>
                @endif
            </td>
        </tr>
    @empty
        <tr><td colspan="6" class="text-body-secondary">{{ __('No hay carritos abandonados. ¡Bien!') }}</td></tr>
    @endforelse
    </tbody>
</table>
</div></div>
<div class="mt-3">{{ $carts->links('pagination::bootstrap-5') }}</div>
@endsection
