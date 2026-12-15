{{-- Mensajes de una solicitud de soporte. Variable: $ticket con messages.user cargado. $staffView invierte los lados. --}}
<div class="d-flex flex-column gap-3">
    @foreach ($ticket->messages as $message)
        @php($mine = ($staffView ?? false) ? $message->from_staff : ! $message->from_staff)
        <div @class(['d-flex', 'justify-content-end' => $mine])>
            <div @class(['card', 'border-primary-subtle bg-primary-subtle' => $mine]) style="max-width: 85%">
                <div class="card-body py-2">
                    <div class="small text-body-secondary mb-1">
                        {{ $message->from_staff ? ($message->user?->name ?? __('Equipo de la tienda')).' · '.__('Tienda') : ($message->user?->name ?? $ticket->name) }}
                        · {{ $message->created_at->setTimezone(\App\Models\Booking::timezone())->format('d/m/Y H:i') }}
                    </div>
                    <div style="white-space: pre-line">{{ $message->body }}</div>
                </div>
            </div>
        </div>
    @endforeach
</div>
