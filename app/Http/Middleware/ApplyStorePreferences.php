<?php

namespace App\Http\Middleware;

use App\Support\StoreContext;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

/** Aplica el idioma elegido y comparte el país actual con todas las vistas. */
class ApplyStorePreferences
{
    public function __construct(private readonly StoreContext $context) {}

    public function handle(Request $request, Closure $next): Response
    {
        app()->setLocale($this->context->locale());

        View::share('storeContext', $this->context);

        return $next($request);
    }
}
