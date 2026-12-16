<?php

namespace App\Models;

use App\Services\Payments\PaymentRegistry;
use App\Support\Settings;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'reference', 'user_id', 'courier_id', 'recovered_cart', 'courier_assigned_at', 'status', 'payment_method', 'payment_label', 'payment_instructions', 'payment_status', 'paid_at', 'name', 'email', 'phone', 'locale', 'country_code', 'currency_code',
    'exchange_rate', 'shipping_method', 'shipping_label', 'region_id', 'region_name', 'city', 'address',
    'address_reference', 'tracking_number', 'rastreo_code', 'rastreo_url', 'rastreo_status', 'subtotal', 'coupon_code', 'discount_amount', 'shipping_cost', 'tax_rate', 'tax_amount',
    'tax_included', 'total', 'weight_grams', 'customer_note', 'admin_note',
])]
class Order extends Model
{
    public const STATUSES = [
        'pending' => 'Pendiente de pago',
        'paid' => 'Pagado',
        'preparing' => 'En preparación',
        'shipped' => 'Enviado',
        'delivered' => 'Entregado',
        'cancelled' => 'Cancelado',
    ];

    /** Estados que avisa Rastreo (app de entregas), para mostrarlos en el panel. */
    public const RASTREO_STATUSES = [
        'received' => 'Recibido',
        'assigned' => 'Asignado',
        'on_the_way' => 'En camino',
        'failed' => 'Intento de entrega fallido',
        'returned' => 'Devuelto a la bodega',
        'delivered' => 'Entregado',
        'cancelled' => 'Cancelado',
    ];

    public const PAYMENT_STATUSES = [
        'unpaid' => 'Sin pagar',
        'under_review' => 'Comprobante por revisar',
        'paid' => 'Pagado',
        'rejected' => 'Comprobante rechazado',
    ];

    /** A qué estados se puede pasar desde cada estado. Cancelado y entregado son finales. */
    public const TRANSITIONS = [
        'pending' => ['paid', 'preparing', 'cancelled'],
        'paid' => ['preparing', 'shipped', 'delivered', 'cancelled'],
        'preparing' => ['shipped', 'delivered', 'cancelled'],
        'shipped' => ['delivered', 'cancelled'],
        'delivered' => [],
        'cancelled' => [],
    ];

    protected function casts(): array
    {
        return [
            'exchange_rate' => 'decimal:6',
            'recovered_cart' => 'boolean',
            'subtotal' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'shipping_cost' => 'decimal:2',
            'tax_rate' => 'decimal:2',
            'tax_amount' => 'decimal:2',
            'tax_included' => 'boolean',
            'total' => 'decimal:2',
            'weight_grams' => 'integer',
            'paid_at' => 'datetime',
            'courier_assigned_at' => 'datetime',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'reference';
    }

    /** @return HasMany<OrderItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class)->orderBy('id');
    }

    /** @return HasMany<OrderStatusChange, $this> */
    public function statusChanges(): HasMany
    {
        return $this->hasMany(OrderStatusChange::class)->orderBy('id');
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<User, $this> Transportista que lleva el pedido. */
    public function courier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'courier_id');
    }

    /** ¿Va con un transportista? (no aplica al retiro en tienda) */
    public function isHomeDelivery(): bool
    {
        return $this->shipping_method !== 'pickup';
    }

    /** Monto que el transportista cobra al entregar, en la moneda del cliente; null si ya está pagado. */
    public function amountToCollect(): ?float
    {
        if ($this->payment_status === 'paid') {
            return null;
        }
        $decimals = self::currency($this->currency_code)?->decimals ?? 2;

        return round((float) $this->total * (float) $this->exchange_rate, $decimals);
    }

    /** Enlace de Google Maps que busca la dirección de entrega (sin API ni costo). */
    public function mapUrl(): ?string
    {
        if (! $this->address) {
            return null;
        }

        return 'https://www.google.com/maps/search/?api=1&query='.rawurlencode(implode(', ', array_filter([$this->address, $this->city, $this->region_name, $this->country_code])));
    }

    /** @return HasMany<PaymentProof, $this> */
    public function paymentProofs(): HasMany
    {
        return $this->hasMany(PaymentProof::class)->latest('id');
    }

    public function paymentStatusLabel(): string
    {
        return __(self::PAYMENT_STATUSES[$this->payment_status] ?? $this->payment_status);
    }

    /** ¿El cliente todavía puede subir un comprobante? */
    public function acceptsPaymentProof(): bool
    {
        return app(PaymentRegistry::class)->find($this->payment_method)?->requiresProof() === true
            && in_array($this->payment_status, ['unpaid', 'rejected', 'under_review'], true)
            && $this->status !== 'cancelled';
    }

    public function statusLabel(): string
    {
        return __(self::STATUSES[$this->status] ?? $this->status);
    }

    /** @return list<string> */
    public function allowedTransitions(): array
    {
        return self::TRANSITIONS[$this->status] ?? [];
    }

    /** @var array<string, Currency|null> */
    private static array $currencies = [];

    private static function currency(string $code): ?Currency
    {
        return self::$currencies[$code] ??= Currency::query()->where('code', $code)->first();
    }

    /**
     * Monto en la moneda del cliente con el tipo de cambio del día de la compra,
     * más el equivalente en la moneda base, p. ej. "C$ 1,830.85 · US$ 49.99".
     */
    public function money(float|string|null $amountInBase): string
    {
        $base = self::currency(strtoupper((string) app(Settings::class)->get('base_currency', 'USD')));
        $currency = self::currency($this->currency_code);
        $amount = (float) $amountInBase;

        if ($currency === null || $base === null) {
            return number_format($amount, 2);
        }

        $baseText = $base->symbol.' '.number_format($amount, $base->decimals, '.', ',');
        if ($currency->is($base)) {
            return $baseText;
        }

        $local = round($amount * (float) $this->exchange_rate, $currency->decimals);

        return $currency->symbol.' '.number_format($local, $currency->decimals, '.', ',').' · '.$baseText;
    }
}
