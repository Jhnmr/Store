<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;

class HomeController extends Controller
{
    public function __invoke(): View
    {
        // Precios de ejemplo en moneda base mientras se construye el catálogo (fase 3).
        return view('home', [
            'samplePrices' => [19.99, 49.50, 120.00],
        ]);
    }
}
