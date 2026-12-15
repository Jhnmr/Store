<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\SupportTicket;
use App\Services\Support\SupportDesk;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** Soporte para clientes (con o sin cuenta) y para el personal. */
class SupportController extends Controller
{
    public function create(Request $request): View
    {
        $user = $request->user();

        return view('support.create', [
            'categories' => SupportTicket::CATEGORIES,
            'category' => array_key_exists((string) $request->query('tema'), SupportTicket::CATEGORIES) ? $request->query('tema') : null,
            'orderReference' => $request->query('pedido'),
            'orders' => $user ? Order::query()->where('user_id', $user->id)->latest('id')->limit(10)->pluck('reference') : collect(),
        ]);
    }

    public function store(Request $request, SupportDesk $desk): RedirectResponse
    {
        if (filled($request->input('website'))) {
            throw ValidationException::withMessages(['body' => __('No pudimos enviar el formulario. Inténtalo de nuevo.')]);
        }

        $user = $request->user();
        $data = $request->validate([
            'name' => [$user ? 'nullable' : 'required', 'string', 'max:120'],
            'email' => [$user ? 'nullable' : 'required', 'email:rfc', 'max:191'],
            'category' => ['required', Rule::in(array_keys(SupportTicket::CATEGORIES))],
            'subject' => ['required', 'string', 'max:150'],
            'order_reference' => ['nullable', 'string', 'max:30'],
            'body' => ['required', 'string', 'min:10', 'max:5000'],
        ], [], [
            'name' => __('nombre'), 'email' => __('correo electrónico'), 'category' => __('tema'),
            'subject' => __('asunto'), 'body' => __('mensaje'),
        ]);

        $ticket = $desk->open($data, $user);

        return redirect(SupportDesk::link($ticket))
            ->with('status', __('Recibimos tu solicitud :reference. Te avisaremos por correo cuando respondamos.', ['reference' => $ticket->reference]));
    }

    public function show(Request $request, SupportTicket $ticket): View
    {
        $this->authorizeAccess($request, $ticket);

        return view('support.show', [
            'ticket' => $ticket->load('messages.user'),
            'key' => $request->query('clave'),
        ]);
    }

    public function reply(Request $request, SupportTicket $ticket, SupportDesk $desk): RedirectResponse
    {
        $this->authorizeAccess($request, $ticket);
        $data = $request->validate(['body' => ['required', 'string', 'min:2', 'max:5000']], [], ['body' => __('mensaje')]);

        $desk->customerReply($ticket, $data['body'], $request->user());

        return redirect(SupportDesk::link($ticket))->with('status', __('Mensaje enviado.'));
    }

    /** Solo el dueño de la solicitud (con su cuenta o con la clave del correo) puede verla. */
    private function authorizeAccess(Request $request, SupportTicket $ticket): void
    {
        $owner = $ticket->user_id !== null && $request->user()?->id === $ticket->user_id;
        $key = $request->query('clave', $request->input('clave'));
        $hasKey = is_string($key) && hash_equals($ticket->access_token, $key);

        abort_unless($owner || $hasKey, 404);
    }
}
