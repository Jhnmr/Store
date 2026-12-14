<?php

namespace App\Services\Shop;

use App\Models\Cart;
use App\Models\Country;
use App\Models\Order;
use App\Models\Region;
use App\Models\User;
use App\Services\Catalog\InsufficientStockException;
use App\Services\Catalog\InventoryService;
use App\Services\Payments\PaymentMethod;
use App\Services\Shipping\ShippingCalculator;
use App\Services\Shipping\ShippingOption;
use App\Services\Shipping\ShippingRequest;
use App\Support\Reference;
use App\Support\Settings;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Convierte el carrito en un pedido. Todo ocurre en una transacción: si un
 * artículo no tiene stock suficiente, no se crea el pedido ni se descuenta nada.
 */
class CheckoutService
{
    public function __construct(
        private readonly InventoryService $inventory,
        private readonly ShippingCalculator $shipping,
        private readonly Settings $settings,
    ) {}

    /** Peso y subtotal del carrito (moneda base). */
    public function totals(Cart $cart): array
    {
        $items = $cart->items()->with('variant.product')->get();

        return [
            'subtotal' => round($items->sum(fn ($item) => (float) $item->lineTotal()), 2),
            'weight' => (int) $items->sum(fn ($item) => ($item->variant->product->weight_grams ?? 0) * $item->quantity),
            'count' => (int) $items->sum('quantity'),
        ];
    }

    /** @return list<ShippingOption> */
    public function shippingOptions(Cart $cart, Country $country, ?Region $region): array
    {
        $totals = $this->totals($cart);

        return $this->shipping->options(new ShippingRequest($country, $region, $totals['weight'], $totals['subtotal']));
    }

    /**
     * @param  array{name: string, email: string, phone: string, city?: string|null, address?: string|null, address_reference?: string|null, customer_note?: string|null}  $contact
     *
     * @throws InsufficientStockException
     * @throws EmptyCartException
     * @throws RuntimeException si la forma de envío ya no está disponible
     */
    public function placeOrder(Cart $cart, Country $country, ?Region $region, string $shippingKey, array $contact, ?User $user, string $locale, ?PaymentMethod $payment = null): Order
    {
        return DB::transaction(function () use ($cart, $country, $region, $shippingKey, $contact, $user, $locale, $payment) {
            $items = $cart->items()->with(['variant.product', 'variant.optionValues'])->get();
            if ($items->isEmpty()) {
                throw new EmptyCartException;
            }

            $totals = $this->totals($cart);
            $option = $this->shipping->find(new ShippingRequest($country, $region, $totals['weight'], $totals['subtotal']), $shippingKey);
            if ($option === null) {
                throw new RuntimeException('Forma de envío no disponible.');
            }

            $subtotal = $totals['subtotal'];
            $shippingCost = round($option->cost, 2);
            $rate = (float) $country->tax_rate;
            $included = (bool) $country->prices_include_tax;
            $tax = $rate > 0
                ? round($included ? $subtotal * $rate / (100 + $rate) : $subtotal * $rate / 100, 2)
                : 0.0;
            $total = round($subtotal + $shippingCost + ($included ? 0 : $tax), 2);

            $currency = $country->currency;
            $baseCode = strtoupper((string) $this->settings->get('base_currency', 'USD'));

            $order = Order::query()->create([
                'reference' => Reference::unique('PED', Order::class),
                'user_id' => $user?->id,
                'status' => 'pending',
                'payment_method' => $payment?->key(),
                'payment_label' => $payment?->name(),
                'payment_instructions' => $payment?->instructions($locale),
                'payment_status' => 'unpaid',
                'name' => $contact['name'],
                'email' => $contact['email'],
                'phone' => $contact['phone'],
                'locale' => $locale,
                'country_code' => $country->code,
                'currency_code' => $currency?->code ?? $baseCode,
                'exchange_rate' => $currency && $currency->code !== $baseCode ? $currency->rate : 1,
                'shipping_method' => $option->key,
                'shipping_label' => $option->label,
                'region_id' => $option->needsAddress ? $region?->id : null,
                'region_name' => $option->needsAddress ? $region?->name : null,
                'city' => $option->needsAddress ? ($contact['city'] ?? null) : null,
                'address' => $option->needsAddress ? ($contact['address'] ?? null) : null,
                'address_reference' => $option->needsAddress ? ($contact['address_reference'] ?? null) : null,
                'subtotal' => $subtotal,
                'shipping_cost' => $shippingCost,
                'tax_rate' => $rate,
                'tax_amount' => $tax,
                'tax_included' => $included,
                'total' => $total,
                'weight_grams' => $totals['weight'],
                'customer_note' => $contact['customer_note'] ?? null,
            ]);

            foreach ($items as $item) {
                $variant = $item->variant;
                $product = $variant->product;

                $order->items()->create([
                    'product_id' => $product->id,
                    'product_variant_id' => $variant->id,
                    'name' => $product->translate('name', $locale),
                    'variant_label' => $variant->label($locale) ?: null,
                    'sku' => $variant->sku,
                    'unit_price' => $item->unitPrice(),
                    'quantity' => $item->quantity,
                    'line_total' => $item->lineTotal(),
                    'weight_grams' => ($product->weight_grams ?? 0) * $item->quantity,
                ]);

                if ($product->track_inventory) {
                    // Bloquea la fila y falla si otro cliente compró las últimas unidades.
                    $this->inventory->adjust($variant, -$item->quantity, 'sale', $order->reference, $user);
                }
            }

            $order->statusChanges()->create(['to_status' => 'pending', 'user_id' => $user?->id]);
            $cart->items()->delete();

            return $order;
        });
    }
}
