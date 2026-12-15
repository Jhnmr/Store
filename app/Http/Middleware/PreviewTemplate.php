<?php

namespace App\Http\Middleware;

use App\Support\Permissions;
use App\Support\Settings;
use App\Support\StoreTemplates;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Vista previa de una plantilla (?plantilla=moda): quien puede cambiar ajustes ve la tienda con los colores
 * y el inicio de la plantilla, sin guardar nada.
 */
class PreviewTemplate
{
    public function __construct(private readonly Settings $settings) {}

    public function handle(Request $request, Closure $next): Response
    {
        // La instancia de Settings vive lo que dura la petición; se limpia por si se reutiliza.
        $this->settings->clearOverrides();
        $key = $request->query('plantilla');
        if (StoreTemplates::exists($key) && $request->user()?->can(Permissions::SETTINGS_MANAGE)) {
            $this->settings->override(StoreTemplates::values($key));
            $request->attributes->set('template_preview', $key);
        }

        $response = $next($request);
        if ($request->attributes->has('template_preview')) {
            $response->headers->set('Cache-Control', 'no-store');
        }

        return $response;
    }
}
