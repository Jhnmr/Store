<?php

namespace App\Http\Controllers;

use App\Models\CartItem;
use App\Models\ProductVariant;
use App\Services\Shop\CartManager;
use App\Services\Shop\CheckoutService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CartController extends Controller
{
    public function show(CartManager $carts, CheckoutService $checkout): View
    {
        $cart = $carts->current();
        $notices = $cart ? $carts->refresh($cart) : [];

        return view('cart.show', [
            'items' => $cart ? $cart->items()->with(['variant.product.images', 'variant.optionValues'])->get() : collect(),
            'totals' => $cart ? $checkout->totals($cart) : ['subtotal' => 0, 'weight' => 0, 'count' => 0],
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

        $carts->update($item, (int) $data['quantity']);

        return to_route('cart.show');
    }

    public function destroy(CartItem $item, CartManager $carts): RedirectResponse
    {
        $this->authorizeItem($item, $carts);
        $item->delete();

        return to_route('cart.show')->with('status', __('Producto quitado del carrito.'));
    }

    private function authorizeItem(CartItem $item, CartManager $carts): void
    {
        abort_unless($carts->current()?->id === $item->cart_id, 404);
    }
}
