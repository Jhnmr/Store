<?php

namespace App\Services\Reports;

use App\Models\Booking;
use App\Models\Order;
use App\Models\OrderItem;
use Carbon\CarbonImmutable;
use Carbon\CarbonPeriod;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Ventas de un periodo en la moneda base. Cuenta los pedidos no cancelados; "cobrado" son
 * los que ya tienen el pago confirmado. Los días se cuentan en la zona horaria de la tienda.
 */
class SalesReport
{
    public readonly CarbonImmutable $from;

    public readonly CarbonImmutable $to;

    public readonly string $timezone;

    public function __construct(CarbonImmutable $from, CarbonImmutable $to)
    {
        $this->timezone = Booking::timezone();
        $this->from = $from->setTimezone($this->timezone)->startOfDay();
        $this->to = $to->setTimezone($this->timezone)->endOfDay();
    }

    /** Desde fechas "Y-m-d" del formulario; por defecto, los últimos 30 días. */
    public static function fromInput(?string $from, ?string $to): self
    {
        $tz = Booking::timezone();
        $end = self::parse($to, $tz) ?? CarbonImmutable::now($tz);
        $start = self::parse($from, $tz) ?? $end->subDays(29);
        if ($start->greaterThan($end)) {
            [$start, $end] = [$end, $start];
        }
        // Como máximo un año por reporte.
        if ($start->diffInDays($end) > 366) {
            $start = $end->subDays(366);
        }

        return new self($start, $end);
    }

    private static function parse(?string $value, string $tz): ?CarbonImmutable
    {
        if (! is_string($value) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return null;
        }
        try {
            return CarbonImmutable::createFromFormat('Y-m-d', $value, $tz) ?: null;
        } catch (\Throwable) {
            return null;
        }
    }

    /** @return Builder<Order> */
    public function orders(): Builder
    {
        return Order::query()
            ->where('status', '!=', 'cancelled')
            ->whereBetween('created_at', [$this->from->utc(), $this->to->utc()]);
    }

    /** @return array{orders: int, revenue: float, collected: float, average: float, discounts: float, shipping: float, cancelled: int} */
    public function summary(): array
    {
        $row = $this->orders()->selectRaw('count(*) as orders, coalesce(sum(total), 0) as revenue, coalesce(sum(discount_amount), 0) as discounts, coalesce(sum(shipping_cost), 0) as shipping')->first();
        $orders = (int) $row->orders;

        return [
            'orders' => $orders,
            'revenue' => round((float) $row->revenue, 2),
            'collected' => round((float) $this->orders()->where('payment_status', 'paid')->sum('total'), 2),
            'average' => $orders > 0 ? round((float) $row->revenue / $orders, 2) : 0.0,
            'discounts' => round((float) $row->discounts, 2),
            'shipping' => round((float) $row->shipping, 2),
            'cancelled' => Order::query()->where('status', 'cancelled')->whereBetween('created_at', [$this->from->utc(), $this->to->utc()])->count(),
        ];
    }

    /**
     * Un registro por día del periodo, incluidos los días sin ventas.
     *
     * @return list<array{date: string, orders: int, revenue: float}>
     */
    public function daily(): array
    {
        $totals = [];
        foreach ($this->orders()->get(['created_at', 'total']) as $order) {
            $day = $order->created_at->setTimezone($this->timezone)->format('Y-m-d');
            $totals[$day]['orders'] = ($totals[$day]['orders'] ?? 0) + 1;
            $totals[$day]['revenue'] = ($totals[$day]['revenue'] ?? 0) + (float) $order->total;
        }

        $days = [];
        foreach (CarbonPeriod::create($this->from->toDateString(), $this->to->toDateString()) as $date) {
            $key = $date->format('Y-m-d');
            $days[] = ['date' => $key, 'orders' => $totals[$key]['orders'] ?? 0, 'revenue' => round($totals[$key]['revenue'] ?? 0, 2)];
        }

        return $days;
    }

    /** @return Collection<int, object{name: string, sku: ?string, quantity: int, revenue: float}> */
    public function topProducts(int $limit = 10): Collection
    {
        return OrderItem::query()
            ->whereIn('order_id', $this->orders()->select('id'))
            ->selectRaw('name, sku, sum(quantity) as quantity, sum(line_total) as revenue')
            ->groupBy('name', 'sku')
            ->orderByDesc('revenue')
            ->limit($limit)
            ->get()
            ->map(fn ($row) => (object) ['name' => $row->name, 'sku' => $row->sku, 'quantity' => (int) $row->quantity, 'revenue' => round((float) $row->revenue, 2)]);
    }

    /** @return Collection<int, object{label: string, orders: int, revenue: float}> */
    public function byPaymentMethod(): Collection
    {
        return $this->orders()
            ->selectRaw('payment_label, count(*) as orders, sum(total) as revenue')
            ->groupBy('payment_label')
            ->orderByDesc('revenue')
            ->get()
            ->map(fn ($row) => (object) ['label' => $row->payment_label ?? __('Por coordinar'), 'orders' => (int) $row->orders, 'revenue' => round((float) $row->revenue, 2)]);
    }

    /** @return Collection<int, object{label: string, orders: int, revenue: float}> */
    public function byCountry(): Collection
    {
        return $this->orders()
            ->selectRaw('country_code, count(*) as orders, sum(total) as revenue')
            ->groupBy('country_code')
            ->orderByDesc('revenue')
            ->get()
            ->map(fn ($row) => (object) ['label' => $row->country_code, 'orders' => (int) $row->orders, 'revenue' => round((float) $row->revenue, 2)]);
    }

    /** @return Collection<int, Order> */
    public function orderList(): Collection
    {
        return $this->orders()->oldest('id')->get();
    }
}
