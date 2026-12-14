@extends('layouts.app')

@section('title', __('Solicitar cotización'))

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-8">
        <h1 class="h3">{{ __('Solicitar cotización') }}</h1>
        @if ($product)
            <p class="lead fs-6">{{ $product->translate('name') }}</p>
        @endif
        <p class="text-body-secondary">{{ __('Cuéntanos qué necesitas y te enviaremos el precio por correo. No tiene ningún costo ni compromiso.') }}</p>

        <form method="POST" action="{{ route('services.quote.store') }}" enctype="multipart/form-data" class="card card-body" novalidate>
            @csrf
            @include('services._honeypot')

            @if ($product)
                <input type="hidden" name="product_id" value="{{ $product->id }}">
            @elseif ($services->isNotEmpty())
                <div class="mb-3">
                    <label for="product_id" class="form-label">{{ __('Servicio') }}</label>
                    <select id="product_id" name="product_id" class="form-select">
                        <option value="">{{ __('Otro / no estoy seguro') }}</option>
                        @foreach ($services as $service)
                            <option value="{{ $service->id }}" @selected((int) old('product_id') === $service->id)>{{ $service->translate('name') }}</option>
                        @endforeach
                    </select>
                </div>
            @endif

            <div class="row">
                <div class="col-md-6"><x-field name="name" :label="__('Nombre completo')" :value="$user?->name" maxlength="120" required autocomplete="name" /></div>
                <div class="col-md-6"><x-field name="email" type="email" :label="__('Correo electrónico')" :value="$user?->email" maxlength="150" required autocomplete="email" /></div>
            </div>
            <div class="row">
                <div class="col-md-6"><x-field name="phone" type="tel" :label="__('Teléfono o WhatsApp')" :value="$user?->phone" maxlength="30" autocomplete="tel" /></div>
                <div class="col-md-6"><x-field name="preferred_date" type="date" :label="__('Fecha deseada (opcional)')" :min="now()->format('Y-m-d')" /></div>
            </div>
            <x-field name="location" :label="__('Lugar del trabajo (ciudad, barrio o dirección)')" maxlength="255" />

            <div class="mb-3">
                <label for="details" class="form-label">{{ __('Describe lo que necesitas') }}</label>
                <textarea id="details" name="details" rows="6" maxlength="5000" required class="form-control @error('details') is-invalid @enderror" placeholder="{{ __('Medidas, materiales, cantidades, estado actual...') }}">{{ old('details') }}</textarea>
                @error('details')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>

            <div class="mb-3">
                <label for="photos" class="form-label">{{ __('Fotos (opcional)') }}</label>
                <input type="file" id="photos" name="photos[]" multiple accept="image/png,image/jpeg,image/webp" class="form-control @error('photos') is-invalid @enderror @error('photos.*') is-invalid @enderror">
                <div class="form-text">{{ __('Hasta :max fotos de 5 MB. Solo las verá nuestro equipo.', ['max' => $maxPhotos]) }}</div>
            </div>

            <div><button type="submit" class="btn btn-primary">{{ __('Enviar solicitud') }}</button></div>
        </form>
    </div>
</div>
@endsection
