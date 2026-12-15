@inject('settings', 'App\Support\Settings')
@inject('theme', 'App\Support\Theme')
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title') · {{ __('Panel') }} · {{ $settings->get('name') }}</title>
    @include('partials.head-theme', ['themeSupport' => $theme])
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>{!! $theme->css() !!}</style>
    @stack('head')
</head>
<body class="bg-body-tertiary">
@php
    $P = \App\Support\Permissions::class;
    // Menú del panel agrupado como en un "seller central": cada grupo junta lo que se usa para una misma tarea.
    $groups = [
        [null, [['admin.dashboard', __('Inicio'), null]]],
        [__('Ventas'), [
            ['admin.orders.index', __('Pedidos'), $P::VIEW_ORDERS],
            ['admin.deliveries.index', __('Mis entregas'), $P::DELIVERIES_MANAGE],
            ['admin.quotes.index', __('Cotizaciones'), $P::ORDERS_MANAGE],
            ['admin.bookings.index', __('Reservas'), $P::ORDERS_MANAGE],
            ['admin.shipping.index', __('Envíos'), $P::ORDERS_MANAGE],
        ]],
        [__('Catálogo'), [
            ['admin.products.index', __('Productos'), $P::CATALOG_MANAGE],
            ['admin.categories.index', __('Categorías'), $P::CATALOG_MANAGE],
            ['admin.inventory.index', __('Inventario'), $P::MANAGE_INVENTORY],
            ['admin.reviews.index', __('Reseñas'), $P::CONTENT_MANAGE],
        ]],
        [__('Clientes'), [
            ['admin.support.index', __('Soporte'), $P::SUPPORT_MANAGE],
            ['admin.users.index', __('Usuarios'), $P::USERS_MANAGE],
        ]],
        [__('Marketing'), [
            ['admin.coupons.index', __('Cupones'), $P::SETTINGS_MANAGE],
            ['admin.carts.index', __('Carritos abandonados'), $P::ORDERS_MANAGE],
        ]],
        [__('Finanzas'), [
            ['admin.reports.index', __('Reportes'), $P::VIEW_ORDERS],
        ]],
        [__('Mi tienda'), [
            ['admin.settings.edit', __('Ajustes de la tienda'), $P::SETTINGS_MANAGE],
            ['admin.theme.edit', __('Diseño'), $P::SETTINGS_MANAGE],
            ['admin.templates.index', __('Plantillas'), $P::SETTINGS_MANAGE],
            ['admin.editor.index', __('Editor visual'), $P::SETTINGS_MANAGE],
            ['admin.pages.index', __('Páginas'), $P::CONTENT_MANAGE],
            ['admin.payments.edit', __('Métodos de pago'), $P::SETTINGS_MANAGE],
            ['admin.locations.index', __('Sucursales'), $P::SETTINGS_MANAGE],
            ['admin.schedule.edit', __('Horario y vacaciones'), $P::ORDERS_MANAGE],
            ['admin.countries.index', __('Países'), $P::LOCALIZATION_MANAGE],
            ['admin.languages.index', __('Idiomas'), $P::LOCALIZATION_MANAGE],
            ['admin.currencies.index', __('Monedas y tipo de cambio'), $P::RATES_MANAGE],
            ['admin.profile.edit', __('Clonar la tienda'), $P::SETTINGS_MANAGE],
            ['admin.backups.index', __('Copias de seguridad'), $P::BACKUPS_MANAGE],
        ]],
        [__('Equipo'), [
            ['admin.roles.index', __('Roles y permisos'), $P::ROLES_MANAGE],
            ['admin.activity.index', __('Actividad'), $P::ACTIVITY_VIEW],
            ['admin.overtime.index', __('Mis horas extra'), $P::OVERTIME_LOG],
            ['admin.overtime-review.index', __('Horas extra del equipo'), $P::OVERTIME_APPROVE],
        ]],
        [__('Ayuda'), [
            ['admin.help.index', __('Guías del panel'), null],
            ['admin.help.ask', __('Pedir ayuda'), null],
        ]],
    ];
    $isActive = fn (string $route) => request()->routeIs($route)
        || ($route !== 'admin.dashboard' && ! str_starts_with($route, 'admin.help.') && request()->routeIs(\Illuminate\Support\Str::beforeLast($route, '.').'.*'));
    $helpTopic = app(\App\Services\Help\HelpCenter::class)->topicForRoute((string) request()->route()?->getName());
@endphp

{{-- En el celular: barra superior con botón para abrir el menú. --}}
<div class="d-md-none d-flex align-items-center justify-content-between bg-body border-bottom px-3 py-2 sticky-top">
    <a href="{{ route('admin.dashboard') }}" class="fw-semibold text-decoration-none text-truncate">{{ $settings->get('name') }}</a>
    <button class="btn btn-sm btn-outline-secondary" type="button" data-bs-toggle="offcanvas" data-bs-target="#admin-menu" aria-controls="admin-menu">{{ __('Menú') }}</button>
</div>

<div class="container-fluid">
    <div class="row min-vh-100">
        <nav class="col-md-3 col-lg-2 bg-body border-end p-0">
            <div class="offcanvas-md offcanvas-start h-100" tabindex="-1" id="admin-menu" aria-labelledby="admin-menu-title">
                <div class="offcanvas-header border-bottom d-md-none">
                    <span class="offcanvas-title fw-semibold" id="admin-menu-title">{{ $settings->get('name') }}</span>
                    <button type="button" class="btn-close" data-bs-dismiss="offcanvas" data-bs-target="#admin-menu" aria-label="{{ __('Cerrar') }}"></button>
                </div>
                <div class="offcanvas-body flex-column p-3 h-100">
                    <a href="{{ route('admin.dashboard') }}" class="d-none d-md-block fw-semibold mb-3 text-decoration-none">{{ $settings->get('name') }}</a>
                    @foreach ($groups as [$groupLabel, $links])
                        @php($visible = array_filter($links, fn ($link) => $link[2] === null || auth()->user()->can($link[2])))
                        @if ($visible !== [])
                            @if ($groupLabel)
                                <div class="text-uppercase small fw-semibold text-body-secondary mt-3 mb-1 px-2" style="letter-spacing: .04em; font-size: .72rem">{{ $groupLabel }}</div>
                            @endif
                            <ul class="nav nav-pills flex-column gap-1">
                                @foreach ($visible as [$route, $label])
                                    <li class="nav-item">
                                        <a href="{{ route($route) }}" @class(['nav-link py-1', 'active' => $isActive($route)]) @if ($isActive($route)) aria-current="page" @endif>{{ $label }}</a>
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    @endforeach
                    <hr>
                    <div class="small">
                        <div class="d-flex align-items-center gap-2 mb-2">
                            @if ($avatar = auth()->user()->avatarUrl())
                                <img src="{{ $avatar }}" alt="" width="28" height="28" class="avatar">
                            @else
                                <span class="avatar small" style="width: 28px; height: 28px" aria-hidden="true">{{ auth()->user()->initials() }}</span>
                            @endif
                            <span class="text-body-secondary text-truncate">{{ auth()->user()->name }}</span>
                        </div>
                        <a href="{{ route('home') }}">{{ __('Ver tienda') }}</a>
                        <div class="d-flex gap-2 mt-2">
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="btn btn-sm btn-outline-secondary">{{ __('Cerrar sesión') }}</button>
                            </form>
                            @include('partials.theme-toggle')
                        </div>
                    </div>
                </div>
            </div>
        </nav>

        <main class="col-md-9 col-lg-10 p-3 p-md-4">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
                <h1 class="h3 mb-0 d-flex align-items-center gap-2">
                    @yield('title')
                    @if ($helpTopic)
                        @include('admin.help._button', ['topic' => $helpTopic])
                    @endif
                </h1>
                @yield('actions')
            </div>
            <x-status />
            @yield('content')
        </main>
    </div>
</div>
</body>
</html>
