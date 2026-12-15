@extends('layouts.admin')

@section('title', $ticket->subject)

@section('actions')
    <form method="POST" action="{{ route('admin.support.update', $ticket) }}">
        @csrf
        @method('PATCH')
        @if ($ticket->status === 'closed')
            <input type="hidden" name="status" value="open">
            <button class="btn btn-sm btn-outline-secondary">{{ __('Reabrir') }}</button>
        @else
            <input type="hidden" name="status" value="closed">
            <button class="btn btn-sm btn-outline-success">{{ __('Marcar como resuelta') }}</button>
        @endif
    </form>
@endsection

@section('content')
<div class="row g-4">
    <div class="col-lg-8 order-2 order-lg-1">
        @include('support._conversation', ['ticket' => $ticket, 'staffView' => true])

        <form method="POST" action="{{ route('admin.support.reply', $ticket) }}" class="card card-body mt-4">
            @csrf
            <label for="body" class="form-label">{{ __('Responder al cliente (le llega por correo)') }}</label>
            <textarea id="body" name="body" rows="5" maxlength="5000" required class="form-control mb-2 @error('body') is-invalid @enderror">{{ old('body') }}</textarea>
            @error('body')<div class="invalid-feedback d-block mb-2">{{ $message }}</div>@enderror
            <x-check name="close" :label="__('Marcar como resuelta al enviar')" />
            <div><button type="submit" class="btn btn-primary">{{ __('Enviar respuesta') }}</button></div>
        </form>
    </div>
    <div class="col-lg-4 order-1 order-lg-2">
        <div class="card card-body small">
            <dl class="mb-0">
                <dt>{{ __('Estado') }}</dt><dd><span class="badge text-bg-{{ $ticket->statusColor() }}">{{ $ticket->statusLabel() }}</span></dd>
                <dt>{{ __('Código') }}</dt><dd>{{ $ticket->reference }}</dd>
                <dt>{{ __('Cliente') }}</dt><dd>{{ $ticket->name }}<br><a href="mailto:{{ $ticket->email }}">{{ $ticket->email }}</a>@if ($ticket->user)<br><span class="text-body-secondary">{{ __('Con cuenta') }}</span>@endif</dd>
                <dt>{{ __('Tema') }}</dt><dd>{{ $ticket->categoryLabel() }} @if ($ticket->internal)<span class="badge text-bg-secondary">{{ __('Interno') }}</span>@endif</dd>
                @if ($ticket->order_reference)
                    @php($relatedOrder = \App\Models\Order::query()->where('reference', $ticket->order_reference)->first())
                    <dt>{{ __('Pedido') }}</dt>
                    <dd>@if ($relatedOrder)<a href="{{ route('admin.orders.show', $relatedOrder) }}">{{ $ticket->order_reference }}</a>@else{{ $ticket->order_reference }}@endif</dd>
                @endif
                <dt>{{ __('Abierta') }}</dt><dd class="mb-0">{{ $ticket->created_at->setTimezone(\App\Models\Booking::timezone())->format('d/m/Y H:i') }}</dd>
            </dl>
        </div>
    </div>
</div>
@endsection
