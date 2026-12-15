@extends('layouts.admin')

@section('title', $location->exists ? __('Editar sucursal') : __('Agregar sucursal'))

@section('actions')
    @if ($location->exists)
        @include('admin.history._button', ['area' => 'location', 'id' => $location->id])
    @endif
@endsection

@section('content')
<form method="POST" action="{{ $location->exists ? route('admin.locations.update', $location) : route('admin.locations.store') }}" enctype="multipart/form-data" class="card card-body" style="max-width: 820px" novalidate>
    @csrf
    @if ($location->exists) @method('PUT') @endif

    <div class="row">
        <div class="col-md-6"><x-field name="name" :label="__('Nombre')" :value="$location->name" maxlength="120" required :help="__('Por ejemplo: Sucursal Centro.')" /></div>
        <div class="col-md-6"><x-field name="city" :label="__('Ciudad')" :value="$location->city" maxlength="120" /></div>
    </div>
    <x-field name="address" :label="__('Dirección')" :value="$location->address" maxlength="255" required />
    <x-field name="map_url" type="url" :label="__('Enlace de Google Maps')" :value="$location->map_url" maxlength="500" placeholder="https://maps.app.goo.gl/..."
        :help="__('En Google Maps busca tu local, toca «Compartir» y copia el enlace. Si lo dejas vacío, se busca la dirección.')" />

    <div class="row">
        <div class="col-md-4"><x-field name="phone" type="tel" :label="__('Teléfono')" :value="$location->phone" maxlength="30" /></div>
        <div class="col-md-4"><x-field name="whatsapp" type="tel" :label="__('WhatsApp Business')" :value="$location->whatsapp" maxlength="30" :help="__('Con código de país, p. ej. +505 8888 1234.')" /></div>
        <div class="col-md-4"><x-field name="email" type="email" :label="__('Correo')" :value="$location->email" maxlength="150" /></div>
    </div>

    @foreach ($languages as $language)
        <x-field :name="'hours['.$language->code.']'" :label="__('Horario').' ('.$language->native_name.')'" :value="$location->hours[$language->code] ?? null" maxlength="255" :placeholder="__('Lunes a viernes 8:00-17:00, sábado 8:00-12:00')" />
    @endforeach
    @foreach ($languages as $language)
        <div class="mb-3">
            <label for="notes-{{ $language->code }}" class="form-label">{{ __('Indicaciones') }} ({{ $language->native_name }})</label>
            <textarea id="notes-{{ $language->code }}" name="notes[{{ $language->code }}]" rows="2" maxlength="1000" class="form-control" placeholder="{{ __('Cómo llegar, estacionamiento, referencias...') }}">{{ old('notes.'.$language->code, $location->notes[$language->code] ?? null) }}</textarea>
        </div>
    @endforeach

    <div class="mb-3">
        <label for="photos" class="form-label">{{ __('Fotos') }}</label>
        @if ($location->photos)
            <div class="d-flex flex-wrap gap-3 mb-2">
                @foreach ($location->photos as $path)
                    <div class="text-center">
                        <img src="{{ asset('storage/'.$path) }}" alt="" width="120" height="80" class="rounded border" style="object-fit: cover">
                        <x-check name="remove_photos[]" :value="$path" :label="__('Quitar')" :id="'rm-'.md5($path)" />
                    </div>
                @endforeach
            </div>
        @endif
        <input type="file" id="photos" name="photos[]" multiple accept="image/png,image/jpeg,image/webp" data-max-bytes="5242880" class="form-control @error('photos') is-invalid @enderror @error('photos.*') is-invalid @enderror">
        @error('photos')<div class="invalid-feedback">{{ $message }}</div>@enderror
        @error('photos.*')<div class="invalid-feedback">{{ $message }}</div>@enderror
        <div class="form-text">{{ __('Hasta :max fotos: la fachada, el interior, el parqueo...', ['max' => \App\Models\Location::MAX_PHOTOS]) }}</div>
    </div>

    <div class="row align-items-center">
        <div class="col-md-4"><x-field name="sort" type="number" min="0" :label="__('Orden')" :value="$location->sort ?? 0" /></div>
        <div class="col-md-8"><input type="hidden" name="active" value="0"><x-check name="active" :label="__('Mostrar en la tienda')" :checked="$location->active" /></div>
    </div>

    <div class="d-flex gap-2">
        <button type="submit" class="btn btn-primary">{{ __('Guardar') }}</button>
        <a href="{{ route('admin.locations.index') }}" class="btn btn-outline-secondary">{{ __('Cancelar') }}</a>
    </div>
</form>
@endsection
