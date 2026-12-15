@inject('settings', 'App\Support\Settings')
@inject('theme', 'App\Support\Theme')
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>@yield('title') · {{ __('Panel') }} · {{ $settings->get('name') }}</title>
    @include('partials.head-theme', ['themeSupport' => $theme])
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>{!! $theme->css() !!}</style>
</head>
<body class="bg-body-tertiary">
<div class="container-fluid">
    <div class="row min-vh-100">
        <nav class="col-md-3 col-lg-2 bg-body border-end p-3">
            <a href="{{ route('admin.dashboard') }}" class="d-block fw-semibold mb-4 text-decoration-none">{{ $settings->get('name') }}</a>
            @php
                $P = \App\Support\Permissions::class;
                $links = [
                    ['admin.dashboard', __('Inicio'), null],
                    ['admin.products.index', __('Productos'), $P::CATALOG_MANAGE],
                    ['admin.categories.index', __('Categorías'), $P::CATALOG_MANAGE],
                    ['admin.inventory.index', __('Inventario'), $P::CATALOG_MANAGE],
                    ['admin.orders.index', __('Pedidos'), $P::ORDERS_MANAGE],
                    ['admin.reports.index', __('Reportes'), $P::ORDERS_MANAGE],
                    ['admin.shipping.index', __('Envíos'), $P::ORDERS_MANAGE],
                    ['admin.reviews.index', __('Reseñas'), $P::CONTENT_MANAGE],
                    ['admin.pages.index', __('Páginas'), $P::CONTENT_MANAGE],
                    ['admin.quotes.index', __('Cotizaciones'), $P::ORDERS_MANAGE],
                    ['admin.bookings.index', __('Reservas'), $P::ORDERS_MANAGE],
                    ['admin.schedule.edit', __('Horario de atención'), $P::ORDERS_MANAGE],
                    ['admin.settings.edit', __('Ajustes de la tienda'), $P::SETTINGS_MANAGE],
                    ['admin.theme.edit', __('Diseño'), $P::SETTINGS_MANAGE],
                    ['admin.payments.edit', __('Métodos de pago'), $P::SETTINGS_MANAGE],
                    ['admin.coupons.index', __('Cupones'), $P::SETTINGS_MANAGE],
                    ['admin.profile.edit', __('Clonar la tienda'), $P::SETTINGS_MANAGE],
                    ['admin.countries.index', __('Países'), $P::LOCALIZATION_MANAGE],
                    ['admin.languages.index', __('Idiomas'), $P::LOCALIZATION_MANAGE],
                    ['admin.currencies.index', __('Monedas y tipo de cambio'), $P::RATES_MANAGE],
                    ['admin.users.index', __('Usuarios'), $P::USERS_MANAGE],
                    ['admin.roles.index', __('Roles y permisos'), $P::ROLES_MANAGE],
                    ['admin.activity.index', __('Actividad'), $P::ACTIVITY_VIEW],
                ];
            @endphp
            <ul class="nav nav-pills flex-column gap-1">
                @foreach ($links as [$route, $label, $permission])
                    @if ($permission === null || auth()->user()->can($permission))
                        <li class="nav-item">
                            <a href="{{ route($route) }}" @class(['nav-link', 'active' => request()->routeIs($route) || ($route !== 'admin.dashboard' && request()->routeIs(\Illuminate\Support\Str::beforeLast($route, '.').'.*'))])>{{ $label }}</a>
                        </li>
                    @endif
                @endforeach
            </ul>
            <hr>
            <div class="small">
                <div class="text-body-secondary mb-2">{{ auth()->user()->name }}</div>
                <a href="{{ route('home') }}">{{ __('Ver tienda') }}</a>
                <div class="d-flex gap-2 mt-2">
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="btn btn-sm btn-outline-secondary">{{ __('Cerrar sesión') }}</button>
                    </form>
                    @include('partials.theme-toggle')
                </div>
            </div>
        </nav>

        <main class="col-md-9 col-lg-10 p-4">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h1 class="h3 mb-0">@yield('title')</h1>
                @yield('actions')
            </div>
            <x-status />
            @yield('content')
        </main>
    </div>
</div>
</body>
</html>
