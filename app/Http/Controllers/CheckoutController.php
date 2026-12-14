<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Page;
use App\Models\Region;
use App\Notifications\OrderPlaced;
use App\Notifications\StaffAlert;
use App\Services\Catalog\InsufficientStockException;
use App\Services\Currency\PriceFormatter;
use App\Services\Payments\PaymentRegistry;
use App\Services\Shipping\ShippingOption;
use App\Services\Shop\CartManager;
use App\Services\Shop\CheckoutService;
use App\Services\Shop\CouponException;
use App\Services\Shop\EmptyCartException;
use App\Support\ActivityLogger;
use App\Support\Notifier;
use App\Support\OrderAccess;
use App\Support\StoreContext;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use RuntimeException;

class CheckoutController extends Controller
{
    public function show(Request $request, CartManager $carts, CheckoutService $checkout, StoreContext $context, PriceFormatter $prices, PaymentRegistry $payments): View|RedirectResponse
    {
        $cart = $carts->current();
        $notices = $cart ? $carts->refresh($cart) : [];
        if ($cart === null || ! $cart->items()->exists()) {
            return to_route('cart.show')->with('status', $notices[0] ?? __('Tu carrito está vacío.'));
        }
        if ($notices !== []) {
            return to_route('cart.show');
        }

        $country = $context->country();
        $regions = Region::query()->where('country_id', $country->id)->orderBy('sort')->orderBy('name')->get();
        $regionId = (int) $request->old('region_id', 0) ?: null;
        $region = $regionId ? $regions->firstWhere('id', $regionId) : null;

        return view('checkout.show', [
            'items' => $cart->items()->with(['variant.product', 'variant.optionValues'])->get(),
            'totals' => $checkout->totals($cart),
            'country' => $country,
            'regions' => $regions,
            'options' => $this->present($checkout->shippingOptions($cart, $country, $region), $prices, $context),
            'payments' => $payments->availableFor($country),
            'user' => $request->user(),
            'terms' => Page::query()->published()->where('slug', 'terminos')->first(),
        ]);
    }

    /** Opciones de envío para el departamento/provincia elegido (lo usa el formulario al cambiar). */
    public function shipping(Request $request, CartManager $carts, CheckoutService $checkout, StoreContext $context, PriceFormatter $prices): JsonResponse
    {
        $cart = $carts->current();
        $country = $context->country();
        $region = Region::query()->where('country_id', $country->id)->find($request->integer('region'));

        return response()->json([
            'options' => $cart ? $this->present($checkout->shippingOptions($cart, $country, $region), $prices, $context) : [],
        ]);
    }

    public function store(Request $request, CartManager $carts, CheckoutService $checkout, StoreContext $context, PaymentRegistry $payments, OrderAccess $access, Notifier $notifier, ActivityLogger $logger): RedirectResponse
    {
        $cart = $carts->current();
        if ($cart === null) {
            return to_route('cart.show');
        }
        $country = $context->country();
        $available = array_keys($payments->availableFor($country));

        $data = $request->validate([
            // Si no hay ningún método activo, el pago se coordina con la tienda.
            'payment' => [$available === [] ? 'nullable' : 'required', Rule::in($available)],
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:150'],
            'phone' => ['required', 'string', 'max:30'],
            'shipping' => ['required', 'string', 'max:40'],
            // La dirección solo se pide si la forma de envío es a domicilio.
            'region_id' => ['required_unless:shipping,pickup', 'nullable', 'integer', Rule::exists('regions', 'id')->where('country_id', $country->id)],
            'city' => ['required_unless:shipping,pickup', 'nullable', 'string', 'max:80'],
            'address' => ['required_unless:shipping,pickup', 'nullable', 'string', 'max:255'],
            'address_reference' => ['nullable', 'string', 'max:255'],
            'customer_note' => ['nullable', 'string', 'max:1000'],
        ]);

        $region = isset($data['region_id']) ? Region::query()->find($data['region_id']) : null;

        if ($notices = $carts->refresh($cart)) {
            return to_route('cart.show')->withErrors(['cart' => $notices[0]]);
        }

        try {
            $order = $checkout->placeOrder($cart, $country, $region, $data['shipping'], $data, $request->user(), app()->getLocale(), $payments->find($data['payment'] ?? null));
        } catch (EmptyCartException) {
            return to_route('cart.show');
        } catch (InsufficientStockException) {
            $carts->refresh($cart);

            return to_route('cart.show')->withErrors(['cart' => __('Alguien compró las últimas unidades de un producto de tu carrito. Revisa las cantidades.')]);
        } catch (CouponException $e) {
            $cart->update(['coupon_id' => null]);

            return to_route('cart.show')->withErrors(['coupon' => $e->getMessage().' '.__('Quitamos el cupón; revisa el total antes de continuar.')]);
        } catch (RuntimeException) {
            return back()->withInput()->withErrors(['shipping' => __('Esa forma de envío ya no está disponible. Elige otra.')]);
        }

        $logger->log('order.placed', "Pedido {$order->reference}", $order);
        $notifier->customer($order->email, $order->locale, new OrderPlaced($order));
        $notifier->staff(new StaffAlert(
            __('Nuevo pedido :reference', ['reference' => $order->reference]),
            [$order->name.' · '.$order->phone, __('Total: :total', ['total' => $order->money($order->total)]), $order->shipping_label],
            route('admin.orders.show', $order),
        ));

        // El invitado puede ver su pedido desde esta sesión (y con el enlace firmado del correo).
        $access->grant($order);

        return to_route('checkout.done', $order);
    }

    public function done(Order $order, OrderAccess $access): View
    {
        abort_unless($access->allows($order), 404);

        return view('checkout.done', ['order' => $order->load(['items', 'paymentProofs'])]);
    }

    /**
     * @param  list<ShippingOption>  $options
     * @return list<array{key: string, label: string, price: string, delivery_time: ?string, needs_address: bool}>
     */
    private function present(array $options, PriceFormatter $prices, StoreContext $context): array
    {
        return array_map(fn (ShippingOption $option) => [
            'key' => $option->key,
            'label' => $option->label,
            'price' => $option->cost > 0 ? $prices->display($option->cost, $context->country()) : __('Gratis'),
            'delivery_time' => $option->deliveryTime,
            'needs_address' => $option->needsAddress,
        ], $options);
    }
}
