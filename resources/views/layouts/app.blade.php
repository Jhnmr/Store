@inject('settings', 'App\Support\Settings')
@inject('theme', 'App\Support\Theme')
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@hasSection('title')@yield('title') · @endif{{ $settings->get('name') }}</title>
    @php
        // @section('meta_description', ...) ya llega escapado; el eslogan se escapa aquí.
        $metaDescription = trim($__env->yieldContent('meta_description')) ?: e((string) $settings->get('tagline'));
        $ogTitle = trim($__env->yieldContent('title')) ?: e((string) $settings->get('name'));
        $ogImage = trim($__env->yieldContent('og_image')) ?: ($settings->get('theme.logo') ? e(asset($settings->get('theme.logo'))) : '');
    @endphp
    <meta name="description" content="{!! $metaDescription !!}">
    <link rel="canonical" href="{{ url()->current() }}">
    <meta property="og:site_name" content="{{ $settings->get('name') }}">
    <meta property="og:title" content="{!! $ogTitle !!}">
    <meta property="og:description" content="{!! $metaDescription !!}">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta property="og:type" content="@yield('og_type', 'website')">
    <meta property="og:locale" content="{{ str_replace('-', '_', app()->getLocale()) }}">
    @if ($ogImage !== '')<meta property="og:image" content="{!! $ogImage !!}">@endif
    <meta name="twitter:card" content="{{ $ogImage !== '' ? 'summary_large_image' : 'summary' }}">
    @stack('head')
    @if ($favicon = $settings->get('theme.favicon'))
        <link rel="icon" href="{{ asset($favicon) }}">
    @endif
    @include('partials.head-theme', ['themeSupport' => $theme])
    {{-- App instalable en el celular (PWA). --}}
    <link rel="manifest" href="{{ route('pwa.manifest') }}">
    <link rel="apple-touch-icon" href="{{ route('pwa.icon', ['size' => 192, 'v' => app(\App\Services\Pwa\AppIcon::class)->version()]) }}">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-title" content="{{ \Illuminate\Support\Str::limit($settings->get('name'), 12, '') }}">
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
                @include('partials.theme-toggle')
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
                    <a class="btn btn-sm btn-outline-primary d-inline-flex align-items-center gap-2" href="{{ route('account') }}">
                        @if ($avatar = auth()->user()->avatarUrl())
                            <img src="{{ $avatar }}" alt="" width="20" height="20" class="avatar">
                        @endif
                        {{ __('Mi cuenta') }}
                    </a>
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
            @php($footerPages = \App\Models\Page::query()->published()->where('in_footer', true)->orderBy('sort')->get(['slug', 'title']))
            @if ($footerPages->isNotEmpty())
                <ul class="list-inline mb-2">
                    @foreach ($footerPages as $footerPage)
                        <li class="list-inline-item"><a href="{{ route('pages.show', $footerPage) }}" class="link-secondary">{{ $footerPage->translate('title') }}</a></li>
                    @endforeach
                </ul>
            @endif
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                <span>© {{ now()->year }} {{ $settings->get('name') }}. {{ __('Todos los derechos reservados.') }}</span>
                {{-- Aparece solo si el navegador permite instalar la tienda como app (resources/js/app.js). --}}
                <button type="button" class="btn btn-sm btn-outline-primary" id="install-app" hidden
                    data-ios-help="{{ __('En iPhone: toca el botón Compartir y luego «Agregar a inicio».') }}">{{ __('Instalar la app en tu celular') }}</button>
            </div>
        </div>
    </footer>
</body>
</html>
