@extends('layouts.admin')

@section('title', __('Reserva').' '.$booking->reference)

@section('content')
<div class="row g-4">
    <div class="col-lg-7">
        <div class="card card-body">
            <div class="d-flex justify-content-between">
                <h2 class="h6">{{ $booking->product?->translate('name') }}</h2>
                @include('admin.quotes._status', ['status' => $booking->status, 'label' => $booking->statusLabel()])
            </div>
            <dl class="row small mb-0">
                <dt class="col-sm-4">{{ __('Fecha y hora') }}</dt><dd class="col-sm-8">{{ $booking->localStart()->format('d/m/Y H:i') }}–{{ $booking->localEnd()->format('H:i') }} ({{ \App\Models\Booking::timezone() }})</dd>
                <dt class="col-sm-4">{{ __('Cliente') }}</dt><dd class="col-sm-8">{{ $booking->name }} @if ($booking->user) <span class="badge text-bg-light border">{{ __('con cuenta') }}</span> @endif</dd>
                <dt class="col-sm-4">{{ __('Correo') }}</dt><dd class="col-sm-8"><a href="mailto:{{ $booking->email }}">{{ $booking->email }}</a></dd>
                <dt class="col-sm-4">{{ __('Teléfono') }}</dt><dd class="col-sm-8">{{ $booking->phone ?? '—' }}</dd>
                <dt class="col-sm-4">{{ __('Lugar') }}</dt><dd class="col-sm-8">{{ $booking->location ?? '—' }}</dd>
                <dt class="col-sm-4">{{ __('Precio al reservar') }}</dt><dd class="col-sm-8">{{ number_format((float) $booking->price, 2) }} {{ app(\App\Support\Settings::class)->get('base_currency', 'USD') }}</dd>
            </dl>
            @if ($booking->customer_note)
                <hr>
                <div class="small text-body-secondary">{{ __('Comentarios del cliente') }}</div>
                <div style="white-space: pre-line">{{ $booking->customer_note }}</div>
            @endif
        </div>
    </div>
    <div class="col-lg-5">
        <form method="POST" action="{{ route('admin.bookings.update', $booking) }}" class="card card-body" novalidate>
            @csrf
            @method('PUT')
            <div class="mb-3">
                <label for="status" class="form-label">{{ __('Estado') }}</label>
                <select id="status" name="status" class="form-select">
                    @foreach ($statuses as $key => $label)
                        <option value="{{ $key }}" @selected(old('status', $booking->status) === $key)>{{ __($label) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="mb-3">
                <label for="admin_note" class="form-label">{{ __('Nota para el cliente (opcional)') }}</label>
                <textarea id="admin_note" name="admin_note" rows="3" maxlength="2000" class="form-control">{{ old('admin_note', $booking->admin_note) }}</textarea>
                <div class="form-text">{{ __('Se incluye en el correo cuando cambia el estado.') }}</div>
            </div>
            <input type="hidden" name="notify" value="0">
            <x-check name="notify" :label="__('Avisar al cliente por correo si cambia el estado')" :checked="true" />
            <div><button type="submit" class="btn btn-primary">{{ __('Guardar') }}</button></div>
        </form>
    </div>
</div>
@endsection
