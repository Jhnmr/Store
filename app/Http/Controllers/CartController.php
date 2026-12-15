<?php

namespace App\Http\Controllers;

use App\Models\CartItem;
use App\Models\ProductVariant;
use App\Models\User;
use App\Services\Shop\CartManager;
use App\Services\Shop\CheckoutService;
use App\Services\Shop\CouponService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CartController extends Controller
{
    public function show(Request $request, CartManager $carts, CheckoutService $checkout): View
    {
        $cart = $carts->current();
        $notices = $cart ? $carts->refresh($cart) : [];

        return view('cart.show', [
            'items' => $cart ? $cart->items()->with(['variant.product.images', 'variant.optionValues'])->get() : collect(),
            'totals' => $cart ? $checkout->totals($cart, $request->user()?->email) : ['subtotal' => 0, 'weight' => 0, 'count' => 0, 'discount' => 0, 'coupon' => null, 'coupon_problem' => null],
            'notices' => $notices,
            'max' => $carts->maxQuantity(),
        ]);
    }

    public function store(Request $request, CartManager $carts): RedirectResponse
    {
        $data = $request->validate([
            'variant_id' => ['required', 'integer'],
            'quantity' => ['nullable', 'integer', 'min:1', 'max:'.$carts->maxQuantity()],
        ]);

        $variant = ProductVariant::query()->with('product.category')->find($data['variant_id']);
        if ($variant === null || ! CartManager::isPurchasable($variant)) {
            return back()->withErrors(['variant_id' => __('Ese producto no está disponible.')]);
        }

        $added = $carts->add($variant, (int) ($data['quantity'] ?? 1));
        if ($added === 0) {
            return back()->withErrors(['variant_id' => __('Ese producto está agotado.')]);
        }

        return to_route('cart.show')->with('status', __('Agregado al carrito.'));
    }

    public function update(Request $request, CartItem $item, CartManager $carts): RedirectResponse
    {
        $this->authorizeItem($item, $carts);
        $data = $request->validate(['quantity' => ['required', 'integer', 'min:0', 'max:'.$carts->maxQuantity()]]);

        $requested = (int) $data['quantity'];
        $saved = $carts->update($item, $requested);

        // Siempre se avisa qué pasó, para que el cliente sepa que el cambio se guardó.
        $message = match (true) {
            $saved === 0 => __('Producto quitado del carrito.'),
            $saved < $requested => trans_choice('Solo hay :count unidad disponible; ajustamos tu carrito.|Solo hay :count unidades disponibles; ajustamos tu carrito.', $saved, ['count' => $saved]),
            default => __('Cantidad actualizada.'),
        };

        return to_route('cart.show')->with('status', $message);
    }

    public function destroy(CartItem $item, CartManager $carts): RedirectResponse
    {
        $this->authorizeItem($item, $carts);
        $item->delete();

        return to_route('cart.show')->with('status', __('Producto quitado del carrito.'));
    }

    public function applyCoupon(Request $request, CartManager $carts, CouponService $coupons, CheckoutService $checkout): RedirectResponse
    {
        $data = $request->validate(['code' => ['required', 'string', 'max:40']]);
        $cart = $carts->current();
        if ($cart === null || ! $cart->items()->exists()) {
            return to_route('cart.show');
        }

        $coupon = $coupons->find($data['code']);
        $problem = $coupon === null
            ? __('No encontramos ese cupón.')
            : $coupons->problem($coupon, $checkout->totals($cart)['subtotal'], $request->user()?->email);
        if ($problem !== null) {
            return to_route('cart.show')->withInput()->withErrors(['coupon' => $problem]);
        }

        $cart->update(['coupon_id' => $coupon->id]);

        return to_route('cart.show')->with('status', __('Cupón aplicado.'));
    }

    public function removeCoupon(CartManager $carts): RedirectResponse
    {
        $carts->current()?->update(['coupon_id' => null]);

        return to_route('cart.show')->with('status', __('Cupón quitado.'));
    }

    /** Enlace del correo de recordatorio: el cliente deja de recibirlos (no pide iniciar sesión). */
    public function stopReminders(User $user): RedirectResponse
    {
        $user->forceFill(['cart_reminders' => false])->save();

        return to_route('home')->with('status', __('Listo, ya no te enviaremos recordatorios del carrito.'));
    }

    private function authorizeItem(CartItem $item, CartManager $carts): void
    {
        abort_unless($carts->current()?->id === $item->cart_id, 404);
    }
}
