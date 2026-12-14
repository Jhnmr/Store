<div class="card card-body mt-4">
    <div class="d-flex justify-content-between align-items-center gap-2 mb-2">
        <h2 class="h6 mb-0">{{ __('Pago') }}</h2>
        <span class="badge {{ $order->payment_status === 'paid' ? 'text-bg-success' : ($order->payment_status === 'rejected' ? 'text-bg-danger' : 'text-bg-light border') }}">{{ $order->paymentStatusLabel() }}</span>
    </div>
    @if ($order->payment_label)
        <p class="mb-2">{{ __('Forma de pago') }}: <strong>{{ $order->payment_label }}</strong></p>
    @endif

    @if ($order->payment_status !== 'paid' && $order->status !== 'cancelled')
        @if ($order->payment_instructions)
            <div class="bg-body-tertiary rounded p-3 small mb-3" style="white-space: pre-line">{{ $order->payment_instructions }}</div>
            <p class="small text-body-secondary">{{ __('Usa tu número de pedido :reference como referencia del pago.', ['reference' => $order->reference]) }}</p>
        @elseif (! $order->payment_method)
            <p class="small text-body-secondary">{{ __('Te contactaremos para coordinar el pago.') }}</p>
        @endif
    @endif

    @foreach ($order->paymentProofs as $proof)
        <p class="small mb-1">{{ __('Comprobante enviado el :date', ['date' => $proof->created_at->setTimezone(\App\Models\Booking::timezone())->format('d/m/Y H:i')]) }}: <strong>{{ $proof->statusLabel() }}</strong>
            @if ($proof->status === 'rejected' && $proof->review_note) — {{ $proof->review_note }} @endif</p>
    @endforeach

    @if ($order->acceptsPaymentProof())
        <form method="POST" action="{{ route('orders.proof', $order) }}" enctype="multipart/form-data" class="mt-2">
            @csrf
            <label for="proof" class="form-label small">{{ $order->payment_status === 'under_review' ? __('¿Te equivocaste de archivo? Sube otro comprobante') : __('Sube la foto o el PDF de tu comprobante de pago') }}</label>
            <div class="input-group">
                <input type="file" id="proof" name="proof" accept="image/jpeg,image/png,image/webp,application/pdf" class="form-control @error('proof') is-invalid @enderror" required>
                <button type="submit" class="btn btn-primary">{{ __('Enviar') }}</button>
            </div>
            @error('proof')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
            <div class="form-text">{{ __('JPG, PNG, WebP o PDF; máximo 5 MB.') }}</div>
        </form>
    @endif

    <div class="mt-3"><a href="{{ route('orders.receipt', $order) }}" class="btn btn-sm btn-outline-secondary">{{ __('Descargar comprobante del pedido (PDF)') }}</a></div>
</div>
