@inject('settings', 'App\Support\Settings')
@inject('theme', 'App\Support\Theme')
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@hasSection('title')@yield('title') · @endif{{ $settings->get('name') }}</title>
    @if ($favicon = $settings->get('theme.favicon'))
        <link rel="icon" href="{{ asset($favicon) }}">
    @endif
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>{!! $theme->css() !!}</style>
</head>
<body class="d-flex flex-column min-vh-100">
    <header class="border-bottom">
        <nav class="navbar navbar-expand container">
            <a class="navbar-brand fw-semibold d-flex align-items-center gap-2" href="{{ route('home') }}">
                @if ($logo = $settings->get('theme.logo'))
                    <img src="{{ asset($logo) }}" alt="" height="32">
                @endif
                {{ $settings->get('name') }}
            </a>

            @include('partials.preferences')
        </nav>
    </header>

    <main class="flex-grow-1 py-5">
        <div class="container">
            @if ($errors->any())
                <div class="alert alert-warning" role="alert">{{ $errors->first() }}</div>
            @endif

            @yield('content')
        </div>
    </main>

    <footer class="border-top py-4 text-body-secondary small">
        <div class="container">
            © {{ now()->year }} {{ $settings->get('name') }}. {{ __('Todos los derechos reservados.') }}
        </div>
    </footer>
</body>
</html>
