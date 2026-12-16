<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Services\Shipping\TrackingTimeline;
use App\Support\TrackingCode;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Seguimiento público: el cliente entra con su código (TRK-...) sin iniciar sesión.
 * Es una página ligera, sin mapa, y no muestra datos personales: ni dirección exacta,
 * ni teléfono, ni lo que compró.
 */
class TrackingController extends Controller
{
    public function index(Request $request): View|RedirectResponse
    {
        if ($request->filled('codigo')) {
            $code = TrackingCode::normalize((string) $request->query('codigo'));
            if (Order::query()->where('tracking_code', $code)->exists()) {
                return to_route('tracking.show', $code);
            }

            return view('tracking.index', ['notFound' => true, 'code' => (string) $request->query('codigo')]);
        }

        return view('tracking.index', ['notFound' => false, 'code' => '']);
    }

    public function show(string $code, TrackingTimeline $timeline): View|RedirectResponse
    {
        $normalized = TrackingCode::normalize($code);
        if ($normalized !== $code) {
            return to_route('tracking.show', $normalized);
        }

        $order = Order::query()->with(['statusChanges', 'courier:id,name'])->where('tracking_code', $code)->first();
        if ($order === null) {
            return view('tracking.index', ['notFound' => true, 'code' => $code]);
        }

        return view('tracking.show', [
            'order' => $order,
            'steps' => $timeline->steps($order),
            'events' => $timeline->events($order),
        ]);
    }
}
