@extends('layouts.admin')

@section('title', __('Cotización').' '.$quote->reference)

@section('content')
<div class="row g-4">
    <div class="col-lg-7">
        <div class="card card-body mb-4">
            <div class="d-flex justify-content-between">
                <h2 class="h6">{{ $quote->product?->translate('name') ?? __('Sin servicio específico') }}</h2>
                @include('admin.quotes._status', ['status' => $quote->status, 'label' => $quote->statusLabel()])
            </div>
            <dl class="row small mb-0">
                <dt class="col-sm-4">{{ __('Cliente') }}</dt><dd class="col-sm-8">{{ $quote->name }} @if ($quote->user) <span class="badge text-bg-light border">{{ __('con cuenta') }}</span> @endif</dd>
                <dt class="col-sm-4">{{ __('Correo') }}</dt><dd class="col-sm-8"><a href="mailto:{{ $quote->email }}">{{ $quote->email }}</a></dd>
                <dt class="col-sm-4">{{ __('Teléfono') }}</dt><dd class="col-sm-8">{{ $quote->phone ?? '—' }}</dd>
                <dt class="col-sm-4">{{ __('País') }}</dt><dd class="col-sm-8">{{ $quote->country_code ?? '—' }}</dd>
                <dt class="col-sm-4">{{ __('Lugar') }}</dt><dd class="col-sm-8">{{ $quote->location ?? '—' }}</dd>
                <dt class="col-sm-4">{{ __('Fecha deseada') }}</dt><dd class="col-sm-8">{{ $quote->preferred_date?->format('d/m/Y') ?? '—' }}</dd>
                <dt class="col-sm-4">{{ __('Recibida') }}</dt><dd class="col-sm-8">{{ $quote->created_at->setTimezone(\App\Models\Booking::timezone())->format('d/m/Y H:i') }}</dd>
            </dl>
            <hr>
            <div style="white-space: pre-line">{{ $quote->details }}</div>
            @if ($quote->photos)
                <div class="d-flex gap-2 mt-3 flex-wrap">
                    @foreach ($quote->photos as $index => $path)
                        <a href="{{ route('admin.quotes.photo', [$quote, $index]) }}" target="_blank" rel="noopener">
                            <img src="{{ route('admin.quotes.photo', [$quote, $index]) }}" alt="{{ __('Foto :n', ['n' => $index + 1]) }}" width="120" height="120" class="rounded border object-fit-cover">
                        </a>
                    @endforeach
                </div>
            @endif
        </div>
    </div>

    <div class="col-lg-5">
        <form method="POST" action="{{ route('admin.quotes.update', $quote) }}" class="card card-body" novalidate>
            @csrf
            @method('PUT')
            <h2 class="h6 mb-3">{{ __('Responder') }}</h2>
            <x-field name="quoted_amount" type="number" step="0.01" min="0" :label="__('Precio en :currency', ['currency' => app(\App\Support\Settings::class)->get('base_currency', 'USD')])" :value="$quote->quoted_amount"
                :help="__('El cliente lo verá también en la moneda de su país.')" />
            <div class="mb-3">
                <label for="quote_message" class="form-label">{{ __('Mensaje para el cliente') }}</label>
                <textarea id="quote_message" name="quote_message" rows="5" maxlength="5000" class="form-control" placeholder="{{ __('Qué incluye, tiempo estimado, condiciones...') }}">{{ old('quote_message', $quote->quote_message) }}</textarea>
            </div>
            <div class="mb-3">
                <label for="status" class="form-label">{{ __('Estado') }}</label>
                <select id="status" name="status" class="form-select">
                    @foreach ($statuses as $key => $label)
                        <option value="{{ $key }}" @selected(old('status', $quote->status) === $key)>{{ __($label) }}</option>
                    @endforeach
                </select>
            </div>
            @if ($quote->quoted_at)
                <p class="small text-body-secondary">{{ __('Última cotización enviada: :date', ['date' => $quote->quoted_at->setTimezone(\App\Models\Booking::timezone())->format('d/m/Y H:i')]) }}</p>
            @endif
            <div class="d-flex gap-2 flex-wrap">
                <button type="submit" name="send" value="1" class="btn btn-primary">{{ __('Enviar cotización por correo') }}</button>
                <button type="submit" class="btn btn-outline-secondary">{{ __('Solo guardar') }}</button>
            </div>
        </form>
    </div>
</div>
@endsection
