<?php

namespace App\Http\Controllers;

use App\Services\Pwa\AppIcon;
use App\Support\Settings;
use App\Support\Theme;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Throwable;

/** Lo que necesita la tienda para instalarse en el celular como app (PWA). */
class PwaController extends Controller
{
    public function manifest(Settings $settings, Theme $theme, AppIcon $icons): JsonResponse
    {
        $name = (string) $settings->get('name');

        $manifest = [
            'id' => '/',
            'name' => $name,
            'short_name' => Str::limit($name, 12, ''),
            'description' => (string) $settings->get('tagline'),
            'lang' => app()->getLocale(),
            'start_url' => '/?origen=app',
            'scope' => '/',
            'display' => 'standalone',
            'orientation' => 'portrait',
            'theme_color' => $theme->primary(),
            'background_color' => $theme->background(),
            'icons' => collect(AppIcon::SIZES)->flatMap(fn (int $size) => [
                ['src' => route('pwa.icon', ['size' => $size, 'v' => $icons->version()]), 'sizes' => "{$size}x{$size}", 'type' => 'image/png', 'purpose' => 'any'],
                ['src' => route('pwa.icon', ['size' => $size, 'v' => $icons->version()]), 'sizes' => "{$size}x{$size}", 'type' => 'image/png', 'purpose' => 'maskable'],
            ])->values()->all(),
            'shortcuts' => [
                ['name' => __('Tienda'), 'url' => route('catalog.index')],
                ['name' => __('Carrito'), 'url' => route('cart.show')],
                ['name' => __('Mi cuenta'), 'url' => route('account')],
            ],
        ];

        return response()->json($manifest, 200, ['Content-Type' => 'application/manifest+json', 'Cache-Control' => 'public, max-age=3600'],
            JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }

    public function icon(int $size, AppIcon $icons): BinaryFileResponse
    {
        return response()->file($icons->path($size), ['Content-Type' => 'image/png', 'Cache-Control' => 'public, max-age=31536000, immutable']);
    }

    /** Página que muestra la app cuando no hay internet y la página pedida no está guardada. */
    public function offline(): View
    {
        return view('pwa.offline');
    }

    /** El service worker se arma aquí para conocer los nombres de los archivos compilados. */
    public function serviceWorker(): Response
    {
        $precache = [];
        try {
            $precache = [Vite::asset('resources/css/app.css'), Vite::asset('resources/js/app.js')];
        } catch (Throwable) {
            // Sin compilar (p. ej. en pruebas): se guardan al usarse.
        }
        $manifest = public_path('build/manifest.json');
        $version = is_file($manifest) ? substr(md5_file($manifest), 0, 10) : 'dev';

        $script = view('pwa.sw', [
            'version' => $version,
            'offlineUrl' => route('pwa.offline', absolute: false),
            'precache' => array_map(fn (string $url) => parse_url($url, PHP_URL_PATH) ?: $url, $precache),
        ])->render();

        return response($script, 200, [
            'Content-Type' => 'application/javascript; charset=utf-8',
            'Cache-Control' => 'no-cache',
            'Service-Worker-Allowed' => '/',
        ]);
    }
}
