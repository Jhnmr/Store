@extends('layouts.app')

@section('title', __('Sucursales'))

@section('content')
<h1 class="h3 mb-4">{{ __('Nuestras sucursales') }}</h1>
<div class="row g-4">
    @foreach ($locations as $location)
        @php($photos = $location->photoUrls())
        <div class="col-md-6 col-lg-4">
            <article class="card h-100" id="sucursal-{{ $location->id }}">
                @if ($photos)
                    <a href="{{ $photos[0] }}" target="_blank" rel="noopener">
                        <img src="{{ $photos[0] }}" alt="{{ $location->name }}" class="card-img-top" style="aspect-ratio: 16/9; object-fit: cover" loading="lazy">
                    </a>
                @endif
                <div class="card-body">
                    <h2 class="h5">{{ $location->name }}</h2>
                    <p class="mb-2">{{ $location->address }}@if ($location->city), {{ $location->city }}@endif</p>
                    @if ($hours = $location->translate('hours'))
                        <p class="small mb-2"><strong>{{ __('Horario') }}:</strong> {{ $hours }}</p>
                    @endif
                    @if ($notes = $location->translate('notes'))
                        <p class="small text-body-secondary mb-2" style="white-space: pre-line">{{ $notes }}</p>
                    @endif
                    @if (count($photos) > 1)
                        <div class="d-flex flex-wrap gap-2 mb-2">
                            @foreach (array_slice($photos, 1) as $index => $photo)
                                <a href="{{ $photo }}" target="_blank" rel="noopener"><img src="{{ $photo }}" alt="{{ __(':name, foto :number', ['name' => $location->name, 'number' => $index + 2]) }}" width="72" height="54" class="rounded border" style="object-fit: cover" loading="lazy"></a>
                            @endforeach
                        </div>
                    @endif
                </div>
                <div class="card-footer bg-transparent d-flex flex-wrap gap-2">
                    <a href="{{ $location->mapLink() }}" target="_blank" rel="noopener" class="btn btn-sm btn-primary">{{ __('Cómo llegar') }}</a>
                    @if ($whatsapp = $location->whatsappLink())
                        <a href="{{ $whatsapp }}" target="_blank" rel="noopener" class="btn btn-sm btn-whatsapp">WhatsApp</a>
                    @endif
                    @if ($location->phone)
                        <a href="tel:{{ preg_replace('/[^\d+]/', '', $location->phone) }}" class="btn btn-sm btn-outline-secondary">{{ __('Llamar') }}</a>
                    @endif
                    @if ($location->email)
                        <a href="mailto:{{ $location->email }}" class="btn btn-sm btn-outline-secondary">{{ __('Correo') }}</a>
                    @endif
                </div>
            </article>
        </div>
    @endforeach
</div>
@endsection
