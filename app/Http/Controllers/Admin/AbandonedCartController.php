<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Cart;
use App\Models\Coupon;
use App\Services\History\RevisionRecorder;
use App\Services\Shop\CartReminders;
use App\Support\ActivityLogger;
use App\Support\Permissions;
use App\Support\Settings;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Carritos con productos que nadie compró, y los correos para recordarlos. */
class AbandonedCartController extends Controller
{
    /** Desde cuántas horas sin tocarlo un carrito aparece en la lista. */
    private const LIST_AFTER_HOURS = 1;

    public function index(Request $request, CartReminders $reminders, Settings $settings): View
    {
        $base = $reminders->abandonedQuery(self::LIST_AFTER_HOURS)->where('updated_at', '>=', now()->subDays(30));
        $carts = (clone $base)->with(['user', 'items.variant.product'])->latest('updated_at')->paginate(20);

        return view('admin.carts.index', [
            'carts' => $carts,
            'stats' => [
                'abandoned' => (clone $base)->count(),
                'reachable' => (clone $base)->whereHas('user', fn ($query) => $query->where('cart_reminders', true))->count(),
                'reminded' => (clone $base)->where('reminders_sent', '>', 0)->count(),
                'recovered' => $reminders->recovered(30),
            ],
            'reminders' => $reminders,
            'config' => [
                'enabled' => $reminders->enabled(),
                'first_hours' => $reminders->hoursFor(1),
                'second_hours' => $reminders->hoursFor(2),
                'coupon_code' => (string) $settings->get('cart_reminders.coupon_code'),
            ],
            'coupons' => $request->user()->can(Permissions::SETTINGS_MANAGE)
                ? Coupon::query()->where('active', true)->orderBy('code')->get(['code', 'type', 'value'])
                : collect(),
        ]);
    }

    /** Ajustes de los recordatorios (solo quien puede cambiar ajustes). */
    public function settings(Request $request, Settings $settings, RevisionRecorder $history, ActivityLogger $logger): RedirectResponse
    {
        abort_unless($request->user()->can(Permissions::SETTINGS_MANAGE), 403);
        $data = $request->validate([
            'enabled' => ['nullable', 'boolean'],
            'first_hours' => ['required', 'integer', 'min:1', 'max:72'],
            'second_hours' => ['required', 'integer', 'max:168', 'gt:first_hours'],
            'coupon_code' => ['nullable', 'string', Rule::exists('coupons', 'code')],
        ], [], [
            'first_hours' => __('Primer correo'),
            'second_hours' => __('Segundo correo'),
            'coupon_code' => __('Cupón'),
        ]);

        $values = [
            'cart_reminders.enabled' => (bool) ($data['enabled'] ?? false),
            'cart_reminders.first_hours' => (int) $data['first_hours'],
            'cart_reminders.second_hours' => (int) $data['second_hours'],
            'cart_reminders.coupon_code' => ($data['coupon_code'] ?? '') !== '' ? $data['coupon_code'] : null,
        ];
        $history->recordSettings('carts', $values);
        $settings->setMany($values);
        $logger->log('cart_reminders.updated', 'Recordatorios de carrito actualizados', properties: $values);

        return to_route('admin.carts.index')->with('status', __('Recordatorios guardados.'));
    }

    /** Manda ahora el recordatorio que le toca a este carrito. */
    public function remind(Cart $cart, CartReminders $reminders, ActivityLogger $logger): RedirectResponse
    {
        if (! $reminders->canRemind($cart)) {
            return back()->withErrors(['cart' => __('A este carrito no se le puede mandar otro recordatorio.')]);
        }
        if (! $reminders->send($cart)) {
            return back()->withErrors(['cart' => __('Los productos de este carrito ya no están a la venta.')]);
        }
        $logger->log('cart_reminders.sent', 'Recordatorio de carrito enviado a mano', properties: ['cart' => $cart->id, 'email' => $cart->user->email]);

        return back()->with('status', __('Recordatorio enviado a :email.', ['email' => $cart->user->email]));
    }
}
