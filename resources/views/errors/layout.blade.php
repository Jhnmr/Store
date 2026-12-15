@php
    // Esta plantilla también se usa cuando falla la base de datos: todo lo que la lee va protegido.
    try {
        $storeName = (string) app(\App\Support\Settings::class)->get('name');
        $themeCss = app(\App\Support\Theme::class)->css();
    } catch (\Throwable) {
        $storeName = (string) config('store.name', config('app.name'));
        $themeCss = '';
    }
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>@yield('title') · {{ $storeName }}</title>
    @php
        try {
            echo view('partials.head-theme')->render();
        } catch (\Throwable) {
            // Sin base de datos: se queda en modo claro.
        }
    @endphp
    @if (is_file(public_path('build/manifest.json')) || is_file(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @endif
    <style>{!! $themeCss !!}</style>
</head>
<body class="d-flex flex-column min-vh-100">
    <header class="border-bottom">
        <div class="container py-3">
            <a class="fw-semibold text-body text-decoration-none" href="{{ url('/') }}">{{ $storeName }}</a>
        </div>
    </header>
    <main class="flex-grow-1 d-flex align-items-center py-5">
        <div class="container text-center" style="max-width: 36rem">
            <div class="display-1 fw-bold text-primary opacity-50" aria-hidden="true">@yield('code')</div>
            <h1 class="h3 mt-2">@yield('title')</h1>
            <p class="text-body-secondary mt-3">@yield('message')</p>
            <div class="d-flex flex-wrap justify-content-center gap-2 mt-4">
                @section('actions')
                    <a href="javascript:history.back()" class="btn btn-outline-secondary">{{ __('Volver atrás') }}</a>
                    <a href="{{ url('/') }}" class="btn btn-primary">{{ __('Ir al inicio') }}</a>
                @show
            </div>
        </div>
    </main>
</body>
</html>
