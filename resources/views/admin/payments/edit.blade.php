@extends('layouts.admin')

@section('title', __('Métodos de pago'))

@section('actions')
    @include('admin.history._button', ['area' => 'payments'])
@endsection

@section('content')
<form method="POST" action="{{ route('admin.payments.update') }}" style="max-width: 900px" novalidate>
    @csrf
    @method('PUT')

    @foreach ($methods as $key => $method)
        @php
            $chosen = old("methods.$key.countries", $method->countries());
        @endphp
        <div @class(['card mb-3', 'opacity-75' => ! $method->isConfigured()])>
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <h2 class="h6 mb-1">{{ $method->name() }}
                            @if ($method->isGateway())<span class="badge text-bg-light border">{{ __('Pasarela') }}</span>@endif
                        </h2>
                        <p class="small text-body-secondary mb-2">{{ $method->description() }}</p>
                    </div>
                    <div class="form-check form-switch">
                        <input type="hidden" name="methods[{{ $key }}][enabled]" value="0">
                        <input class="form-check-input" type="checkbox" role="switch" id="enabled-{{ $key }}" name="methods[{{ $key }}][enabled]" value="1"
                            @checked(old("methods.$key.enabled", $method->isEnabled())) @disabled(! $method->isConfigured())>
                        <label class="form-check-label" for="enabled-{{ $key }}">{{ $method->isConfigured() ? __('Activo') : __('Sin conectar') }}</label>
                    </div>
                </div>
                @error("methods.$key.enabled")<div class="text-danger small mb-2">{{ $message }}</div>@enderror

                @if ($method->isConfigured())
                    <div class="mb-2 small">
                        <span class="me-2">{{ __('Países') }}:</span>
                        @foreach ($countries as $country)
                            <div class="form-check form-check-inline">
                                <input class="form-check-input" type="checkbox" id="c-{{ $key }}-{{ $country->code }}" name="methods[{{ $key }}][countries][]" value="{{ $country->code }}" @checked(in_array($country->code, (array) $chosen, true))>
                                <label class="form-check-label" for="c-{{ $key }}-{{ $country->code }}">{{ $country->localizedName() }}</label>
                            </div>
                        @endforeach
                        <span class="text-body-secondary">({{ __('ninguno marcado = todos') }})</span>
                    </div>
                    <div class="row g-2">
                        @foreach ($languages as $language)
                            <div class="col-md">
                                <label for="i-{{ $key }}-{{ $language->code }}" class="form-label small">{{ __('Instrucciones para el cliente') }} ({{ $language->native_name }})</label>
                                <textarea id="i-{{ $key }}-{{ $language->code }}" name="methods[{{ $key }}][instructions][{{ $language->code }}]" rows="3" maxlength="2000"
                                    class="form-control form-control-sm @error("methods.$key.instructions") is-invalid @enderror"
                                    placeholder="{{ $method->requiresProof() ? __('Banco, titular, número de cuenta o teléfono SINPE...') : __('Opcional') }}">{{ old("methods.$key.instructions.{$language->code}", $method->storedInstructions()[$language->code] ?? '') }}</textarea>
                            </div>
                        @endforeach
                    </div>
                    @error("methods.$key.instructions")<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                @endif
            </div>
        </div>
    @endforeach

    <p class="small text-body-secondary">{{ __('Estos datos se muestran al cliente al finalizar la compra y en el correo del pedido. No se guardan en el código.') }}</p>
    <button type="submit" class="btn btn-primary">{{ __('Guardar') }}</button>
</form>
@endsection
