@extends('layouts.app')

@section('title', __('Ayuda'))

@section('content')
<div class="text-center mb-4">
    <h1 class="h3">{{ __('¿En qué te podemos ayudar?') }}</h1>
    <p class="text-body-secondary">{{ __('Encuentra respuestas rápidas o escríbenos y te respondemos por correo.') }}</p>
</div>

<div class="row row-cols-1 row-cols-md-2 row-cols-lg-3 g-3 mb-4">
    @foreach ($guides as $slug => $guide)
        <div class="col">
            <a href="{{ route('help.show', $slug) }}" class="card h-100 text-decoration-none">
                <div class="card-body">
                    <h2 class="h6 text-body">{{ $guide['title'] }}</h2>
                    <p class="small text-body-secondary mb-0">{{ $guide['summary'] }}</p>
                </div>
            </a>
        </div>
    @endforeach
</div>

<div class="card card-body bg-body-tertiary text-center">
    <h2 class="h6">{{ __('¿Necesitas hablar con nosotros?') }}</h2>
    <div class="d-flex flex-wrap justify-content-center gap-2 mt-2">
        <a href="{{ route('support.create') }}" class="btn btn-primary">{{ __('Escribir a soporte') }}</a>
        @include('partials.whatsapp-button', ['message' => __('Hola, necesito ayuda con la tienda.'), 'label' => __('Escribir por WhatsApp')])
    </div>
</div>

@if ($pages->isNotEmpty())
    <ul class="list-inline text-center small mt-4">
        @foreach ($pages as $page)
            <li class="list-inline-item"><a href="{{ route('pages.show', $page) }}">{{ $page->translate('title') }}</a></li>
        @endforeach
    </ul>
@endif
@endsection
