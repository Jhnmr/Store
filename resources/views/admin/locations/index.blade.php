@extends('layouts.admin')

@section('title', __('Sucursales'))

@section('actions')
    <div class="d-flex gap-2">
        @if ($locations->where('active', true)->isNotEmpty())
            <a href="{{ route('locations.index') }}" class="btn btn-outline-secondary" target="_blank" rel="noopener">{{ __('Ver en la tienda') }}</a>
        @endif
        <a href="{{ route('admin.locations.create') }}" class="btn btn-primary">{{ __('Agregar sucursal') }}</a>
    </div>
@endsection

@section('content')
<div class="row g-3">
    @forelse ($locations as $location)
        <div class="col-md-6 col-xl-4">
            <div class="card h-100">
                @if ($photo = $location->photoUrls()[0] ?? null)
                    <img src="{{ $photo }}" alt="" class="card-img-top" style="aspect-ratio: 16/9; object-fit: cover" loading="lazy">
                @endif
                <div class="card-body">
                    <div class="d-flex justify-content-between gap-2">
                        <h2 class="h6 mb-1">{{ $location->name }}</h2>
                        {!! $location->active ? '<span class="badge text-bg-success align-self-start">'.e(__('Activa')).'</span>' : '<span class="badge text-bg-secondary align-self-start">'.e(__('Inactiva')).'</span>' !!}
                    </div>
                    <p class="small mb-1">{{ $location->address }}@if ($location->city), {{ $location->city }}@endif</p>
                    <p class="small text-body-secondary mb-0">{{ trans_choice(':count foto|:count fotos', count($location->photos ?? []), ['count' => count($location->photos ?? [])]) }}@if ($location->whatsapp) · WhatsApp @endif</p>
                </div>
                <div class="card-footer bg-transparent d-flex gap-2">
                    <a href="{{ route('admin.locations.edit', $location) }}" class="btn btn-sm btn-outline-secondary">{{ __('Editar') }}</a>
                    <form method="POST" action="{{ route('admin.locations.destroy', $location) }}" data-confirm="{{ __('¿Eliminar esta sucursal?') }}">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-sm btn-outline-danger">{{ __('Eliminar') }}</button>
                    </form>
                </div>
            </div>
        </div>
    @empty
        <div class="col-12"><div class="card card-body text-body-secondary">{{ __('Aún no hay sucursales. Agrega la primera con su dirección, fotos y enlace de Google Maps.') }}</div></div>
    @endforelse
</div>
@endsection
