<?php

namespace App\Services\Shop;

use App\Models\Cart;
use App\Models\Coupon;
use App\Models\Order;
use App\Notifications\CartReminder;
use App\Support\Settings;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Carritos abandonados: clientes con sesión iniciada que dejaron productos sin comprar.
 * Se manda un primer correo a las N horas y un segundo (con cupón opcional) a las M horas.
 * Los invitados no reciben nada porque no sabemos su correo hasta que compran.
 */
class CartReminders
{
    public const MAX = 2;

    public function __construct(
        private readonly Settings $settings,
        private readonly CouponService $coupons,
    ) {}

    public function enabled(): bool
    {
        return (bool) $this->settings->get('cart_reminders.enabled');
    }

    /** Horas sin tocar el carrito antes del recordatorio 1 o 2. */
    public function hoursFor(int $stage): int
    {
        return max(1, (int) $this->settings->get($stage === 1 ? 'cart_reminders.first_hours' : 'cart_reminders.second_hours'));
    }

    /** Carritos con productos que nadie toca desde hace al menos $hours horas. */
    public function abandonedQuery(int $hours): Builder
    {
        return Cart::query()->whereHas('items')->where('updated_at', '<=', now()->subHours($hours));
    }

    /**
     * Carritos a los que les toca un recordatorio ahora.
     *
     * @return Collection<int, Cart>
     */
    public function due(): Collection
    {
        $first = $this->hoursFor(1);
        $second = max($first + 1, $this->hoursFor(2));

        return $this->abandonedQuery($first)
            ->whereHas('user', fn ($query) => $query->where('cart_reminders', true)->where('active', true)->whereNotNull('email_verified_at'))
            ->where(fn ($query) => $query->where('reminders_sent', 0)
                ->orWhere(fn ($query) => $query->where('reminders_sent', 1)->where('updated_at', '<=', now()->subHours($second))))
            // Que no se acumulen recordatorios viejos: más de una semana sin tocar ya no se recuerda.
            ->where('updated_at', '>=', now()->subDays(7))
            ->with('user')
            ->get();
    }

    /** ¿Se le puede mandar un recordatorio a mano a este carrito? */
    public function canRemind(Cart $cart): bool
    {
        return $cart->user !== null && $cart->user->cart_reminders && $cart->reminders_sent < self::MAX
            && $cart->items()->exists();
    }

    /** Manda el recordatorio que toca. Devuelve false si el carrito ya no tiene nada que comprar. */
    public function send(Cart $cart): bool
    {
        $items = $cart->items()->with('variant.product.category', 'variant.optionValues')->get()
            ->filter(fn ($item) => $item->variant !== null && CartManager::isPurchasable($item->variant))
            ->values();
        if ($items->isEmpty() || $cart->user === null) {
            return false;
        }

        $stage = $cart->reminders_sent + 1;
        $coupon = $stage === self::MAX ? $this->coupon((float) $items->sum(fn ($item) => (float) $item->lineTotal()), $cart->user->email) : null;
        $cart->user->notify(new CartReminder($items, $stage, $coupon));
        $cart->markReminded();

        return true;
    }

    /** Cupón del segundo correo, solo si sigue vigente y le sirve a este cliente. */
    public function coupon(float $subtotal, ?string $email): ?Coupon
    {
        $code = (string) $this->settings->get('cart_reminders.coupon_code');
        $coupon = $code === '' ? null : $this->coupons->find($code);

        return $coupon !== null && $this->coupons->problem($coupon, $subtotal, $email) === null ? $coupon : null;
    }

    /**
     * Cuántos carritos se recuperaron (pedidos hechos después de un recordatorio) en los últimos $days días.
     *
     * @return array{orders: int, total: float}
     */
    public function recovered(int $days = 30): array
    {
        $query = Order::query()->where('recovered_cart', true)->where('created_at', '>=', now()->subDays($days));

        return ['orders' => (clone $query)->count(), 'total' => (float) $query->sum('total')];
    }
}
