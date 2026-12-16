@extends('layouts.admin')

@section('title', __('Pedido').' '.$order->reference)

@section('content')
@php
    $tz = \App\Models\Booking::timezone();
    $canManage = auth()->user()->can(\App\Support\Permissions::ORDERS_MANAGE);
@endphp
<div class="row g-4">
    <div class="col-lg-7">
        <div class="card card-body mb-4">
            <div class="d-flex justify-content-between mb-2">
                <span class="small text-body-secondary">{{ $order->created_at->setTimezone($tz)->format('d/m/Y H:i') }} · {{ $order->country_code }} · {{ $order->currency_code }} ({{ __('tipo de cambio :rate', ['rate' => rtrim(rtrim((string) $order->exchange_rate, '0'), '.')]) }})</span>
                @include('admin.orders._status', ['order' => $order])
            </div>
            @include('account._order-summary', ['order' => $order])
            <p class="small text-body-secondary mt-2 mb-0">{{ __('Peso total: :kg kg', ['kg' => number_format($order->weight_grams / 1000, 2)]) }}</p>
        </div>

        <div class="card card-body mb-4">
            <h2 class="h6">{{ __('Cliente y entrega') }}</h2>
            <dl class="row small mb-0">
                <dt class="col-sm-4">{{ __('Cliente') }}</dt><dd class="col-sm-8">{{ $order->name }} @if ($order->user) <span class="badge text-bg-light border">{{ __('con cuenta') }}</span> @endif</dd>
                <dt class="col-sm-4">{{ __('Correo') }}</dt><dd class="col-sm-8"><a href="mailto:{{ $order->email }}">{{ $order->email }}</a></dd>
                <dt class="col-sm-4">{{ __('Teléfono') }}</dt><dd class="col-sm-8">{{ $order->phone }}</dd>
                <dt class="col-sm-4">{{ __('Entrega') }}</dt><dd class="col-sm-8">{{ $order->shipping_label }}</dd>
                @if ($order->address)
                    <dt class="col-sm-4">{{ __('Dirección') }}</dt><dd class="col-sm-8">{{ $order->address }}, {{ $order->city }}, {{ $order->region_name }}@if ($order->address_reference)<br><span class="text-body-secondary">{{ $order->address_reference }}</span>@endif</dd>
                @endif
                @if ($order->customer_note)
                    <dt class="col-sm-4">{{ __('Comentarios') }}</dt><dd class="col-sm-8" style="white-space: pre-line">{{ $order->customer_note }}</dd>
                @endif
            </dl>
        </div>

        <div class="card card-body">
            <h2 class="h6">{{ __('Historial') }}</h2>
            <ul class="list-unstyled small mb-0">
                @foreach ($order->statusChanges as $change)
                    <li>{{ $change->created_at->setTimezone($tz)->format('d/m/Y H:i') }} · {{ __($statuses[$change->to_status] ?? $change->to_status) }}
                        @if ($change->user) · {{ $change->user->name }} @endif
                        @if ($change->note) — {{ $change->note }} @endif</li>
                @endforeach
            </ul>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card card-body mb-4">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <h2 class="h6 mb-0">{{ __('Pago') }}</h2>
                <span class="badge {{ $order->payment_status === 'paid' ? 'text-bg-success' : ($order->payment_status === 'under_review' ? 'text-bg-warning' : 'text-bg-light border') }}">{{ $order->paymentStatusLabel() }}</span>
            </div>
            <p class="small mb-2">{{ __('Forma de pago') }}: <strong>{{ $order->payment_label ?? __('Por coordinar') }}</strong>
                @if ($order->paid_at) · {{ __('Pagado el :date', ['date' => $order->paid_at->setTimezone($tz)->format('d/m/Y H:i')]) }} @endif</p>
            @forelse ($order->paymentProofs as $proof)
                <div class="border rounded p-2 mb-2 small">
                    <div class="d-flex justify-content-between gap-2">
                        <a href="{{ route('admin.orders.proof', [$order, $proof]) }}" target="_blank" rel="noopener">{{ __('Comprobante') }} #{{ $loop->remaining + 1 }} · {{ $proof->created_at->setTimezone($tz)->format('d/m/Y H:i') }}</a>
                        <span>{{ $proof->statusLabel() }}</span>
                    </div>
                    @if ($proof->reviewer)
                        <div class="text-body-secondary">{{ $proof->reviewer->name }} @if ($proof->review_note) — {{ $proof->review_note }} @endif</div>
                    @endif
                    @if ($proof->status === 'pending' && $canManage)
                        <form method="POST" action="{{ route('admin.orders.review', [$order, $proof]) }}" class="mt-2">
                            @csrf
                            <input type="text" name="review_note" maxlength="500" class="form-control form-control-sm mb-2" placeholder="{{ __('Motivo, si lo rechazas (lo verá el cliente)') }}" aria-label="{{ __('Motivo del rechazo') }}">
                            <div class="d-flex gap-2">
                                <button type="submit" name="decision" value="approve" class="btn btn-sm btn-success">{{ __('Confirmar pago') }}</button>
                                <button type="submit" name="decision" value="reject" class="btn btn-sm btn-outline-danger">{{ __('Rechazar') }}</button>
                            </div>
                        </form>
                    @endif
                </div>
            @empty
                <p class="small text-body-secondary">{{ __('El cliente no ha subido comprobantes.') }}</p>
            @endforelse
            @error('decision')<div class="text-danger small">{{ $message }}</div>@enderror
            @error('review_note')<div class="text-danger small">{{ $message }}</div>@enderror
            <div><a href="{{ route('admin.orders.receipt', $order) }}" class="btn btn-sm btn-outline-secondary">{{ __('Descargar PDF del pedido') }}</a></div>
        </div>

        @if ($order->isHomeDelivery())
            @php($trackingWhatsapp = \App\Support\WhatsApp::chat($order->phone, __('Hola :name, puedes seguir tu pedido :reference aquí: :link', ['name' => \Illuminate\Support\Str::of($order->name)->before(' '), 'reference' => $order->reference, 'link' => $order->trackingUrl()])))
            <div class="card card-body mb-4">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <h2 class="h6 mb-0">{{ __('Seguimiento y entrega') }}</h2>
                    @if ($order->delivery_attempts > 0)
                        <span class="badge text-bg-light border">{{ trans_choice(':count intento|:count intentos', $order->delivery_attempts, ['count' => $order->delivery_attempts]) }}</span>
                    @endif
                </div>
                @if ($order->tracking_code)
                    <p class="small mb-2">{{ __('Código') }}: <a href="{{ $order->trackingUrl() }}" target="_blank" rel="noopener" class="font-monospace">{{ $order->tracking_code }}</a>
                        @if ($trackingWhatsapp) · <a href="{{ $trackingWhatsapp }}" target="_blank" rel="noopener">{{ __('Enviar por WhatsApp') }}</a> @endif</p>
                @endif
                @if ($order->delivery_date)
                    <p class="small mb-2">{{ __('Entrega programada') }}: <strong>{{ $order->delivery_date->translatedFormat('l j \d\e F') }}</strong></p>
                @endif
                @forelse ($order->deliveryAttempts as $attempt)
                    <div class="border rounded p-2 mb-2 small">
                        <div class="d-flex justify-content-between gap-2">
                            <span @class(['fw-semibold', 'text-success' => $attempt->delivered(), 'text-danger' => ! $attempt->delivered()])>
                                {{ $attempt->delivered() ? __('Entregado a :name', ['name' => $attempt->recipient_name]) : $attempt->reasonLabel() }}
                            </span>
                            <span class="text-body-secondary">{{ $attempt->created_at->setTimezone($tz)->format('d/m/Y H:i') }}</span>
                        </div>
                        <div class="text-body-secondary">{{ $attempt->courier?->name ?? '—' }}@if ($attempt->collected) · {{ __('cobró al entregar') }}@endif
                            @if ($attempt->latitude !== null) · <a href="https://www.openstreetmap.org/?mlat={{ $attempt->latitude }}&mlon={{ $attempt->longitude }}#map=18/{{ $attempt->latitude }}/{{ $attempt->longitude }}" target="_blank" rel="noopener">{{ __('ver ubicación') }}</a>@endif</div>
                        @if ($attempt->note)<div>{{ $attempt->note }}</div>@endif
                        @if ($attempt->photo_path || $attempt->signature_path)
                            <div class="d-flex gap-2 mt-2">
                                @if ($attempt->photo_path)
                                    <a href="{{ route('admin.orders.delivery-file', [$order, $attempt, 'foto']) }}" target="_blank" rel="noopener"><img src="{{ route('admin.orders.delivery-file', [$order, $attempt, 'foto']) }}" alt="{{ __('Foto de la entrega') }}" class="rounded border" style="height: 72px; width: 96px; object-fit: cover" loading="lazy"></a>
                                @endif
                                @if ($attempt->signature_path)
                                    <a href="{{ route('admin.orders.delivery-file', [$order, $attempt, 'firma']) }}" target="_blank" rel="noopener"><img src="{{ route('admin.orders.delivery-file', [$order, $attempt, 'firma']) }}" alt="{{ __('Firma') }}" class="rounded border bg-white" style="height: 72px; width: 140px; object-fit: contain" loading="lazy"></a>
                                @endif
                            </div>
                        @endif
                    </div>
                @empty
                    <p class="small text-body-secondary mb-0">{{ __('Todavía no hay intentos de entrega.') }}</p>
                @endforelse
            </div>
        @endif

        @if (! $canManage)
            <div class="card card-body small">
                <p class="mb-1"><strong>{{ __('Número de guía') }}:</strong> {{ $order->tracking_number ?: '—' }}</p>
                <p class="mb-1"><strong>{{ __('Transportista') }}:</strong> {{ $order->courier?->name ?? '—' }}</p>
                <p class="text-body-secondary mb-0">{{ __('Tu rol puede ver este pedido, pero no cambiarlo.') }}</p>
            </div>
        @else
        <form method="POST" action="{{ route('admin.orders.update', $order) }}" class="card card-body" novalidate>
            @csrf
            @method('PUT')
            @if ($order->allowedTransitions() !== [])
                <div class="mb-3">
                    <label for="status" class="form-label">{{ __('Cambiar estado a') }}</label>
                    <select id="status" name="status" class="form-select">
                        <option value="">{{ __('Sin cambio') }}</option>
                        @foreach ($order->allowedTransitions() as $next)
                            <option value="{{ $next }}" @selected(old('status') === $next)>{{ __($statuses[$next]) }}</option>
                        @endforeach
                    </select>
                    <div class="form-text">{{ __('Cancelar devuelve las unidades al inventario.') }}</div>
                </div>
                <x-field name="note" :label="__('Nota para el cliente (opcional)')" maxlength="500" />
                <input type="hidden" name="notify" value="0">
                <x-check name="notify" :label="__('Avisar al cliente por correo si cambia el estado')" :checked="true" />
            @else
                <p class="small text-body-secondary">{{ __('Este pedido está cerrado; su estado ya no cambia.') }}</p>
            @endif
            <x-field name="tracking_number" :label="__('Número de guía')" :value="$order->tracking_number" maxlength="80" />
            @if ($couriers->isNotEmpty() || $order->courier)
                <div class="mb-3">
                    <label for="courier_id" class="form-label">{{ __('Transportista') }}</label>
                    <select id="courier_id" name="courier_id" class="form-select @error('courier_id') is-invalid @enderror">
                        <option value="">{{ __('Sin asignar') }}</option>
                        @foreach ($couriers as $courier)
                            <option value="{{ $courier->id }}" @selected((int) old('courier_id', $order->courier_id) === $courier->id)>{{ $courier->name }}</option>
                        @endforeach
                    </select>
                    @error('courier_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    <div class="form-text">{{ $order->courier_assigned_at ? __('Asignado el :date', ['date' => $order->courier_assigned_at->setTimezone($tz)->format('d/m/Y H:i')]) : __('Le llega un correo y lo ve en «Mis entregas».') }}</div>
                </div>
            @endif
            @if ($order->isHomeDelivery())
                <x-field name="delivery_date" type="date" :label="__('Fecha de entrega (opcional)')" :value="$order->delivery_date?->toDateString()"
                    :help="__('El transportista y el cliente ven esta fecha. Útil para reprogramar.')" />
            @endif
            <div class="mb-3">
                <label for="admin_note" class="form-label">{{ __('Notas internas') }}</label>
                <textarea id="admin_note" name="admin_note" rows="3" maxlength="2000" class="form-control">{{ old('admin_note', $order->admin_note) }}</textarea>
            </div>
            <div><button type="submit" class="btn btn-primary">{{ __('Guardar') }}</button></div>
        </form>
        @endif
    </div>
</div>
@endsection
