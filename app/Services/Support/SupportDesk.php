<?php

namespace App\Services\Support;

use App\Models\SupportTicket;
use App\Models\User;
use App\Notifications\SupportReplied;
use App\Notifications\SupportTicketUpdated;
use App\Support\Notifier;
use App\Support\Permissions;
use App\Support\Reference;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Abre solicitudes de soporte, agrega respuestas y avisa por correo a quien corresponde. */
class SupportDesk
{
    public function __construct(private readonly Notifier $notifier) {}

    /** @param  array{name: string, email: string, category: string, subject: string, body: string, order_reference?: ?string}  $data */
    public function open(array $data, ?User $user): SupportTicket
    {
        $ticket = DB::transaction(function () use ($data, $user) {
            $ticket = SupportTicket::query()->create([
                'reference' => Reference::unique('SOP', SupportTicket::class),
                'user_id' => $user?->id,
                'name' => $user?->name ?? $data['name'],
                'email' => mb_strtolower($user?->email ?? $data['email']),
                'locale' => app()->getLocale(),
                'category' => $data['category'],
                'subject' => $data['subject'],
                'order_reference' => $data['order_reference'] ?? null,
                'status' => 'open',
                // Lo que pide el personal desde el panel se marca como interno.
                'internal' => $user?->can(Permissions::ADMIN_ACCESS) ?? false,
                'access_token' => Str::random(40),
                'last_message_at' => now(),
            ]);
            $ticket->messages()->create(['user_id' => $user?->id, 'from_staff' => false, 'body' => $data['body']]);

            return $ticket;
        });

        $this->notifier->staff(new SupportTicketUpdated($ticket, isNew: true));

        return $ticket;
    }

    /** Respuesta del cliente: la solicitud vuelve a esperar a la tienda. */
    public function customerReply(SupportTicket $ticket, string $body, ?User $user): void
    {
        $ticket->messages()->create(['user_id' => $user?->id, 'from_staff' => false, 'body' => $body]);
        $ticket->forceFill(['status' => 'open', 'last_message_at' => now()])->save();

        $this->notifier->staff(new SupportTicketUpdated($ticket, isNew: false));
    }

    /** Respuesta del personal: se avisa al cliente con el enlace para seguir la conversación. */
    public function staffReply(SupportTicket $ticket, string $body, User $staff, bool $close = false): void
    {
        $ticket->messages()->create(['user_id' => $staff->id, 'from_staff' => true, 'body' => $body]);
        $ticket->forceFill(['status' => $close ? 'closed' : 'answered', 'last_message_at' => now()])->save();

        $this->notifier->customer($ticket->email, $ticket->locale ?: (string) config('app.locale'), new SupportReplied($ticket));
    }

    /** Enlace para ver la solicitud: con cuenta basta iniciar sesión; sin cuenta lleva una clave privada. */
    public static function link(SupportTicket $ticket): string
    {
        return $ticket->user_id
            ? route('support.show', $ticket)
            : route('support.show', ['ticket' => $ticket, 'clave' => $ticket->access_token]);
    }
}
