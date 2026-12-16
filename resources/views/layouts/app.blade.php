@inject('settings', 'App\Support\Settings')
@inject('theme', 'App\Support\Theme')
@inject('storeLayout', 'App\Support\StoreLayout')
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
    @if ($storeLayout->isPreview() || request()->attributes->has('template_preview'))
        {{-- Vista previa (borrador o plantilla): los enlaces de la tienda la siguen mostrando. --}}
        <script>
            document.addEventListener('click', (event) => {
                const link = event.target.closest('a[href]');
                if (!link || link.origin !== location.origin || link.pathname.startsWith('/admin')) return;
                const url = new URL(link.href);
                const current = new URLSearchParams(location.search);
                for (const key of ['vista-previa', 'plantilla']) {
                    if (current.has(key)) url.searchParams.set(key, current.get(key));
                }
                link.href = url.toString();
            }, true);
        </script>
    @endif
</head>
<body class="d-flex flex-column min-vh-100">
    <header class="border-bottom">
        {{-- En la computadora todo va en una fila; en el celular quedan la marca, el carrito y un botón de menú. --}}
        <nav class="navbar navbar-expand-lg"><div class="container">
            <a class="navbar-brand fw-semibold d-flex align-items-center gap-2 text-truncate" href="{{ route('home') }}">
                @if ($logo = $settings->get('theme.logo'))
                    <img src="{{ asset($logo) }}" alt="" height="32">
                @endif
                <span class="text-truncate">{{ $settings->get('name') }}</span>
            </a>

            <div class="d-flex align-items-center gap-2 order-lg-last ms-auto ms-lg-3">
                @php($cartCount = app(\App\Services\Shop\CartManager::class)->count())
                <a class="btn btn-sm btn-outline-primary position-relative text-nowrap" href="{{ route('cart.show') }}">
                    {{ __('Carrito') }}
                    @if ($cartCount > 0)<span class="badge text-bg-primary ms-1">{{ $cartCount }}</span>@endif
                </a>
                <button class="navbar-toggler btn-sm" type="button" data-bs-toggle="collapse" data-bs-target="#main-menu"
                    aria-controls="main-menu" aria-expanded="false" aria-label="{{ __('Abrir el menú') }}">
                    <span class="navbar-toggler-icon"></span>
                </button>
            </div>

            <div class="collapse navbar-collapse" id="main-menu">
                <ul class="navbar-nav me-auto">
                    {{-- Enlaces que arma el dueño en Mi tienda → Editor visual. --}}
                    @foreach ($storeLayout->links('menu') as [$linkLabel, $linkUrl, $linkActive])
                        <li class="nav-item"><a @class(['nav-link', 'active' => $linkActive]) href="{{ $linkUrl }}" @if ($linkActive) aria-current="page" @endif>{{ $linkLabel }}</a></li>
                    @endforeach
                </ul>

                <div class="d-flex flex-column flex-lg-row align-items-start align-items-lg-center gap-2 py-3 py-lg-0">
                    @include('partials.preferences')
                    @include('partials.theme-toggle')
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
                        <a class="btn btn-sm btn-link px-0 px-lg-2" href="{{ route('login') }}">{{ __('Iniciar sesión') }}</a>
                        <a class="btn btn-sm btn-primary" href="{{ route('register') }}">{{ __('Crear cuenta') }}</a>
                    @endauth
                </div>
            </div>
        </div></nav>
    </header>

    <main class="flex-grow-1 py-5">
        <div class="container">
            @if ($previewTemplate = request()->attributes->get('template_preview'))
                <div class="alert alert-warning small py-2 mb-4 d-flex flex-wrap gap-2 align-items-center" role="status">
                    <span>{{ __('Vista previa de la plantilla «:name». Tus clientes no ven este cambio.', ['name' => __(\App\Support\StoreTemplates::TEMPLATES[$previewTemplate]['name'])]) }}</span>
                    <a href="{{ route('admin.templates.index') }}" class="alert-link ms-auto">{{ __('Volver a Plantillas') }}</a>
                </div>
            @elseif ($storeLayout->isPreview())
                <div class="alert alert-warning small py-2 mb-4" role="status">{{ __('Vista previa del borrador: así se verá la tienda cuando publiques.') }}</div>
            @endif
            @if ($closedMessage = app(\App\Services\Schedule\WorkCalendar::class)->closedMessage())
                <div class="alert alert-info small py-2 mb-4" role="status">{{ $closedMessage }}</div>
            @endif
            <x-status />

            @yield('content')
        </div>
    </main>

    <footer class="border-top py-4 text-body-secondary small">
        <div class="container">
            <ul class="list-inline mb-2">
                @foreach ($storeLayout->links('footer') as [$linkLabel, $linkUrl])
                    <li class="list-inline-item"><a href="{{ $linkUrl }}" class="link-secondary">{{ $linkLabel }}</a></li>
                @endforeach
                <li class="list-inline-item"><a href="{{ route('tracking.index') }}" class="link-secondary">{{ __('Rastrear mi pedido') }}</a></li>
            </ul>
            @foreach ($storeLayout->notes('footer') as $note)
                <p class="mb-2" style="white-space: pre-line">{{ $note }}</p>
            @endforeach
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
