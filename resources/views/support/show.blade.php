@extends('layouts.app')

@section('title', __('Solicitud').' '.$ticket->reference)

@push('head')<meta name="robots" content="noindex">@endpush

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-8">
        @auth<a href="{{ route('account') }}#soporte" class="small">← {{ __('Mi cuenta') }}</a>@endauth
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 my-3">
            <div>
                <h1 class="h4 mb-0">{{ $ticket->subject }}</h1>
                <div class="small text-body-secondary">{{ $ticket->reference }} · {{ $ticket->categoryLabel() }}@if ($ticket->order_reference) · {{ __('Pedido') }} {{ $ticket->order_reference }}@endif</div>
            </div>
            <span class="badge text-bg-{{ $ticket->statusColor() }}">{{ $ticket->statusLabel() }}</span>
        </div>

        @include('support._conversation', ['ticket' => $ticket])

        <form method="POST" action="{{ route('support.reply', ['ticket' => $ticket, 'clave' => $key]) }}" class="card card-body mt-4">
            @csrf
            <label for="body" class="form-label">{{ $ticket->status === 'closed' ? __('¿Algo más? Si respondes, la solicitud se vuelve a abrir.') : __('Responder') }}</label>
            <textarea id="body" name="body" rows="4" maxlength="5000" required class="form-control mb-2 @error('body') is-invalid @enderror">{{ old('body') }}</textarea>
            @error('body')<div class="invalid-feedback d-block mb-2">{{ $message }}</div>@enderror
            <div><button type="submit" class="btn btn-primary">{{ __('Enviar') }}</button></div>
        </form>
    </div>
</div>
@endsection
