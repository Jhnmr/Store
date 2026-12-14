@extends('layouts.admin')

@section('title', __('Cupones'))

@section('actions')
    <a href="{{ route('admin.coupons.create') }}" class="btn btn-primary btn-sm">{{ __('Crear cupón') }}</a>
@endsection

@section('content')
@php($tz = \App\Models\Booking::timezone())
<div class="card"><div class="table-responsive">
<table class="table align-middle mb-0">
    <thead><tr><th>{{ __('Código') }}</th><th>{{ __('Descuento') }}</th><th>{{ __('Vigencia') }}</th><th class="text-end">{{ __('Usos') }}</th><th class="text-end">{{ __('Descontado') }}</th><th></th></tr></thead>
    <tbody>
    @forelse ($coupons as $coupon)
        <tr>
            <td class="fw-semibold font-monospace">{{ $coupon->code }}
                @unless ($coupon->active)<span class="badge text-bg-secondary">{{ __('Inactivo') }}</span>@endunless
                @if ($coupon->note)<div class="small text-body-secondary fw-normal font-sans-serif">{{ $coupon->note }}</div>@endif</td>
            <td class="small">{{ $coupon->typeLabel() }}@if ($coupon->type === 'percent') · {{ rtrim(rtrim((string) $coupon->value, '0'), '.') }} %@elseif ($coupon->type === 'fixed') · @price($coupon->value)@endif
                @if ($coupon->min_subtotal)<div class="text-body-secondary">{{ __('Compra mínima') }}: @price($coupon->min_subtotal)</div>@endif</td>
            <td class="small">{{ $coupon->starts_at?->setTimezone($tz)->format('d/m/Y') ?? '—' }} → {{ $coupon->ends_at?->setTimezone($tz)->format('d/m/Y') ?? __('sin fin') }}</td>
            <td class="text-end small">{{ $coupon->used_count }}{{ $coupon->max_uses ? ' / '.$coupon->max_uses : '' }}</td>
            <td class="text-end small text-nowrap">@price($coupon->redemptions_sum_discount ?? 0)</td>
            <td class="text-end"><a href="{{ route('admin.coupons.edit', $coupon) }}" class="btn btn-sm btn-outline-secondary">{{ __('Editar') }}</a></td>
        </tr>
    @empty
        <tr><td colspan="6" class="text-body-secondary">{{ __('Todavía no hay cupones.') }}</td></tr>
    @endforelse
    </tbody>
</table>
</div></div>
<div class="mt-3">{{ $coupons->links('pagination::bootstrap-5') }}</div>
@endsection
