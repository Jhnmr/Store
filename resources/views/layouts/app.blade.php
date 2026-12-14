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

            <ul class="navbar-nav me-auto">
                <li class="nav-item"><a @class(['nav-link', 'active' => request()->routeIs('catalog.*')]) href="{{ route('catalog.index') }}">{{ __('Tienda') }}</a></li>
            </ul>

            @include('partials.preferences')

            <div class="ms-3 d-flex align-items-center gap-2">
                @php
                    $cartCount = app(\App\Services\Shop\CartManager::class)->count();
                @endphp
                <a class="btn btn-sm btn-outline-primary position-relative" href="{{ route('cart.show') }}">
                    {{ __('Carrito') }}
                    @if ($cartCount > 0)<span class="badge text-bg-primary ms-1">{{ $cartCount }}</span>@endif
                </a>
                @auth
                    @can(\App\Support\Permissions::ADMIN_ACCESS)
                        <a class="btn btn-sm btn-outline-secondary" href="{{ route('admin.dashboard') }}">{{ __('Panel') }}</a>
                    @endcan
                    <a class="btn btn-sm btn-outline-primary" href="{{ route('account') }}">{{ __('Mi cuenta') }}</a>
                @else
                    <a class="btn btn-sm btn-link" href="{{ route('login') }}">{{ __('Iniciar sesión') }}</a>
                    <a class="btn btn-sm btn-primary" href="{{ route('register') }}">{{ __('Crear cuenta') }}</a>
                @endauth
            </div>
        </nav>
    </header>

    <main class="flex-grow-1 py-5">
        <div class="container">
            <x-status />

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
