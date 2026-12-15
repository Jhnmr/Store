<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SupportTicket;
use App\Services\Support\SupportDesk;
use App\Support\ActivityLogger;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Bandeja de soporte del panel: responder, cerrar y reabrir solicitudes. */
class SupportController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->query('estado', 'open');
        $status = array_key_exists($status, SupportTicket::STATUSES) || $status === 'todas' ? $status : 'open';

        return view('admin.support.index', [
            'tickets' => SupportTicket::query()
                ->when($status !== 'todas', fn ($query) => $query->where('status', $status))
                ->when($request->filled('q'), fn ($query) => $query->where(fn ($q) => $q
                    ->where('reference', 'like', '%'.$request->query('q').'%')
                    ->orWhere('email', 'like', '%'.$request->query('q').'%')
                    ->orWhere('subject', 'like', '%'.$request->query('q').'%')))
                ->orderByDesc('last_message_at')->paginate(25)->withQueryString(),
            'status' => $status,
            'counts' => SupportTicket::query()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status'),
        ]);
    }

    public function show(SupportTicket $ticket): View
    {
        return view('admin.support.show', ['ticket' => $ticket->load('messages.user', 'user')]);
    }

    public function reply(Request $request, SupportTicket $ticket, SupportDesk $desk, ActivityLogger $logger): RedirectResponse
    {
        $data = $request->validate([
            'body' => ['required', 'string', 'min:2', 'max:5000'],
            'close' => ['nullable', 'boolean'],
        ], [], ['body' => __('mensaje')]);

        $desk->staffReply($ticket, $data['body'], $request->user(), $request->boolean('close'));
        $logger->log('support.replied', "Respuesta a la solicitud {$ticket->reference}", $ticket);

        return to_route('admin.support.show', $ticket)->with('status', __('Respuesta enviada al cliente.'));
    }

    public function update(Request $request, SupportTicket $ticket): RedirectResponse
    {
        $data = $request->validate(['status' => ['required', Rule::in(array_keys(SupportTicket::STATUSES))]]);
        $ticket->forceFill(['status' => $data['status']])->save();

        return back()->with('status', __('Estado actualizado.'));
    }
}
