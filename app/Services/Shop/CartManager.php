<?php

namespace App\Services\Shop;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\ProductVariant;
use App\Models\User;
use App\Support\Settings;
use Illuminate\Contracts\Session\Session;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Carrito del visitante. Los invitados se identifican con un código guardado en su
 * sesión; al iniciar sesión, ese carrito se une al de su cuenta.
 */
class CartManager
{
    public const SESSION_KEY = 'cart.token';

    private ?Cart $cart = null;

    /** De quién es el carrito guardado en $cart (usuario o código de sesión). */
    private ?string $cartOwner = null;

    public function __construct(private readonly Session $session, private readonly Settings $settings) {}

    public function current(): ?Cart
    {
        $user = Auth::user();
        $token = $this->session->get(self::SESSION_KEY);
        $owner = $user !== null ? 'user:'.$user->id : (is_string($token) ? 'token:'.$token : null);

        if ($owner === null) {
            return $this->cart = null;
        }
        if ($this->cart !== null && $this->cartOwner === $owner) {
            return $this->cart;
        }

        $this->cartOwner = $owner;

        return $this->cart = $user !== null
            ? Cart::query()->where('user_id', $user->id)->latest('id')->first()
            : Cart::query()->where('token', $token)->whereNull('user_id')->first();
    }

    public function currentOrCreate(): Cart
    {
        if ($cart = $this->current()) {
            return $cart;
        }

        $token = Str::random(48);
        $this->session->put(self::SESSION_KEY, $token);

        $this->cartOwner = Auth::id() !== null ? 'user:'.Auth::id() : 'token:'.$token;

        return $this->cart = Cart::query()->create(['token' => $token, 'user_id' => Auth::id()]);
    }

    public function maxQuantity(): int
    {
        return max(1, (int) $this->settings->get('max_quantity_per_item', 20));
    }

    /** Agrega unidades sin pasar del máximo ni del stock. Devuelve la cantidad que quedó en el carrito. */
    public function add(ProductVariant $variant, int $quantity): int
    {
        $cart = $this->currentOrCreate();
        $item = $cart->items()->firstOrNew(['product_variant_id' => $variant->id]);
        $item->quantity = $this->clamp($variant, ($item->exists ? $item->quantity : 0) + $quantity);
        $item->save();
        $cart->touch();

        return $item->quantity;
    }

    public function update(CartItem $item, int $quantity): int
    {
        if ($quantity <= 0) {
            $item->delete();

            return 0;
        }

        $item->quantity = $this->clamp($item->variant, $quantity);
        $item->save();

        return $item->quantity;
    }

    public function count(): int
    {
        return (int) ($this->current()?->items()->sum('quantity') ?? 0);
    }

    public function clear(Cart $cart): void
    {
        $cart->items()->delete();
    }

    /** ¿Se puede vender esta variante en línea? */
    public static function isPurchasable(ProductVariant $variant): bool
    {
        $product = $variant->product;

        return $variant->active
            && $product !== null && ! $product->trashed() && $product->active
            && ! $product->isService()
            && $product->category?->active === true;
    }

    /**
     * Revisa el carrito antes de mostrarlo o pagar: quita lo que ya no se vende y baja
     * cantidades al stock disponible. Devuelve avisos para el cliente.
     *
     * @return list<string>
     */
    public function refresh(Cart $cart): array
    {
        $notices = [];

        foreach ($cart->items()->with('variant.product.category', 'variant.optionValues')->get() as $item) {
            $variant = $item->variant;
            $name = $variant?->product?->translate('name') ?? __('Un producto');

            if ($variant === null || ! self::isPurchasable($variant)) {
                $item->delete();
                $notices[] = __(':product ya no está disponible y lo quitamos del carrito.', ['product' => $name]);

                continue;
            }

            $allowed = $this->clamp($variant, $item->quantity);
            if ($allowed === 0) {
                $item->delete();
                $notices[] = __(':product se agotó y lo quitamos del carrito.', ['product' => $name]);
            } elseif ($allowed < $item->quantity) {
                $item->update(['quantity' => $allowed]);
                $notices[] = __('Solo quedan :count unidades de :product.', ['count' => $allowed, 'product' => $name]);
            }
        }

        $cart->unsetRelation('items');

        return $notices;
    }

    /** Al iniciar sesión: une el carrito de invitado con el de la cuenta. */
    public function mergeGuestCart(User $user): void
    {
        $token = $this->session->get(self::SESSION_KEY);
        $guest = is_string($token) ? Cart::query()->where('token', $token)->whereNull('user_id')->first() : null;
        if ($guest === null) {
            return;
        }

        DB::transaction(function () use ($guest, $user) {
            $userCart = Cart::query()->where('user_id', $user->id)->latest('id')->first();

            if ($userCart === null) {
                $guest->update(['user_id' => $user->id]);

                return;
            }

            foreach ($guest->items()->with('variant')->get() as $item) {
                $existing = $userCart->items()->firstOrNew(['product_variant_id' => $item->product_variant_id]);
                $existing->quantity = $this->clamp($item->variant, ($existing->exists ? $existing->quantity : 0) + $item->quantity);
                if ($existing->quantity > 0) {
                    $existing->save();
                }
            }
            if ($guest->coupon_id && ! $userCart->coupon_id) {
                $userCart->update(['coupon_id' => $guest->coupon_id]);
            }
            $guest->delete();
        });

        $this->session->forget(self::SESSION_KEY);
        $this->cart = null;
    }

    private function clamp(ProductVariant $variant, int $quantity): int
    {
        $quantity = min(max(0, $quantity), $this->maxQuantity());

        return $variant->product?->track_inventory ? min($quantity, max(0, $variant->stock)) : $quantity;
    }
}
