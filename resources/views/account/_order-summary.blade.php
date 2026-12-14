<div class="card"><div class="table-responsive">
    <table class="table mb-0 align-middle">
        <tbody>
        @foreach ($order->items as $item)
            <tr>
                <td>{{ $item->quantity }} × {{ $item->name }} @if ($item->variant_label)<span class="text-body-secondary small">({{ $item->variant_label }})</span>@endif</td>
                <td class="text-end small text-nowrap">{{ $order->money($item->line_total) }}</td>
            </tr>
        @endforeach
            <tr><td>{{ __('Subtotal') }}</td><td class="text-end small text-nowrap">{{ $order->money($order->subtotal) }}</td></tr>
            @if ((float) $order->discount_amount > 0)
                <tr><td>{{ __('Descuento (:code)', ['code' => $order->coupon_code]) }}</td><td class="text-end small text-nowrap text-success">-{{ $order->money($order->discount_amount) }}</td></tr>
            @endif
            <tr><td>{{ $order->shipping_label }}</td><td class="text-end small text-nowrap">{{ (float) $order->shipping_cost > 0 ? $order->money($order->shipping_cost) : __('Gratis') }}</td></tr>
            @if ((float) $order->tax_amount > 0)
                <tr><td>{{ $order->tax_included ? __('Impuesto incluido (:rate %)', ['rate' => $order->tax_rate]) : __('Impuesto (:rate %)', ['rate' => $order->tax_rate]) }}</td><td class="text-end small text-nowrap">{{ $order->money($order->tax_amount) }}</td></tr>
            @endif
            <tr class="fw-semibold"><td>{{ __('Total') }}</td><td class="text-end text-nowrap">{{ $order->money($order->total) }}</td></tr>
        </tbody>
    </table>
</div></div>
@if ($order->address)
    <p class="small text-body-secondary mt-2 mb-0">{{ __('Entrega en') }}: {{ $order->address }}, {{ $order->city }}, {{ $order->region_name }} @if ($order->address_reference) · {{ $order->address_reference }} @endif</p>
@endif
