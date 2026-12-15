<?php

namespace App\Http\Controllers;

use App\Models\Location;
use Illuminate\Contracts\View\View;

/** Página pública de sucursales. */
class LocationController extends Controller
{
    public function index(): View
    {
        $locations = Location::query()->visible()->get();
        abort_if($locations->isEmpty(), 404);

        return view('locations.index', ['locations' => $locations]);
    }
}
