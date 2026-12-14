{{-- Ventas por día: una serie, barras con el color principal de la tienda. Pasa el cursor o el foco para ver el detalle. --}}
@php($count = count($daily))
<figure class="mb-0" aria-labelledby="sales-chart-title">
    <div class="d-flex justify-content-between align-items-baseline mb-2">
        <figcaption id="sales-chart-title" class="h6 mb-0">{{ __('Ventas por día') }}</figcaption>
        <span class="small text-body-secondary">{{ __('Máximo: :amount', ['amount' => $money($maxDaily)]) }}</span>
    </div>
    <div class="sales-chart" role="list">
        @foreach ($daily as $day)
            @php($height = $maxDaily > 0 ? max($day['revenue'] > 0 ? 2 : 0, round($day['revenue'] / $maxDaily * 100, 1)) : 0)
            @php($label = \Illuminate\Support\Carbon::parse($day['date'])->format('d/m').' · '.$money($day['revenue']).' · '.trans_choice(':count pedido|:count pedidos', $day['orders'], ['count' => $day['orders']]))
            <div class="sales-chart-slot" role="listitem" tabindex="0" aria-label="{{ $label }}" data-tip="{{ $label }}">
                <div class="sales-chart-bar" style="height: {{ $height }}%"></div>
            </div>
        @endforeach
    </div>
    <div class="d-flex justify-content-between small text-body-secondary mt-1">
        <span>{{ \Illuminate\Support\Carbon::parse($daily[0]['date'])->format('d/m/Y') }}</span>
        @if ($count > 1)<span>{{ \Illuminate\Support\Carbon::parse($daily[$count - 1]['date'])->format('d/m/Y') }}</span>@endif
    </div>
    <details class="mt-2 small">
        <summary>{{ __('Ver como tabla') }}</summary>
        <table class="table table-sm mt-2 mb-0">
            <thead><tr><th>{{ __('Fecha') }}</th><th class="text-end">{{ __('Pedidos') }}</th><th class="text-end">{{ __('Ventas') }}</th></tr></thead>
            <tbody>
                @foreach ($daily as $day)
                    <tr><td>{{ \Illuminate\Support\Carbon::parse($day['date'])->format('d/m/Y') }}</td><td class="text-end">{{ $day['orders'] }}</td><td class="text-end">{{ $money($day['revenue']) }}</td></tr>
                @endforeach
            </tbody>
        </table>
    </details>
</figure>
