<?php

namespace App\Http\Controllers;

use App\Models\ProductVariant;
use App\Models\StockAlert;
use App\Services\Shop\CartManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/** "Avísame cuando haya stock" para invitados y clientes con cuenta. */
class StockAlertController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        if (filled($request->input('website'))) {
            throw ValidationException::withMessages(['alert_email' => __('No pudimos enviar el formulario. Inténtalo de nuevo.')]);
        }

        $user = $request->user();
        $data = $request->validate([
            'variant_id' => ['required', 'integer'],
            'alert_email' => [$user ? 'nullable' : 'required', 'email:rfc', 'max:191'],
        ], [], ['alert_email' => __('correo electrónico')]);

        $variant = ProductVariant::query()->with('product.category')->find($data['variant_id']);
        if ($variant === null || ! CartManager::isPurchasable($variant)) {
            throw ValidationException::withMessages(['alert_email' => __('Ese producto no está disponible.')]);
        }
        if (! $variant->product->track_inventory || $variant->stock > 0) {
            return back()->with('status', __('¡Ese producto ya tiene stock! Puedes agregarlo al carrito.'));
        }

        $email = mb_strtolower($user?->email ?? $data['alert_email']);
        StockAlert::query()->updateOrCreate(
            ['product_variant_id' => $variant->id, 'email' => $email],
            ['user_id' => $user?->id, 'locale' => app()->getLocale(), 'notified_at' => null],
        );

        return back()->with('status', __('Listo. Te escribiremos a :email cuando vuelva a haber stock.', ['email' => $email]));
    }

    /** Un cliente con cuenta quita uno de sus avisos desde "Mi cuenta". */
    public function destroy(Request $request, StockAlert $alert): RedirectResponse
    {
        abort_unless($alert->user_id === $request->user()->id, 404);
        $alert->delete();

        return back()->with('status', __('Aviso eliminado.'));
    }
}
