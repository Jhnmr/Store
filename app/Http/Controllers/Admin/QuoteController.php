<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\QuoteRequest;
use App\Notifications\QuoteAnswered;
use App\Support\ActivityLogger;
use App\Support\Notifier;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class QuoteController extends Controller
{
    public function index(Request $request): View
    {
        $status = array_key_exists((string) $request->query('estado'), QuoteRequest::STATUSES) ? $request->query('estado') : null;
        $search = trim((string) $request->query('q'));

        $quotes = QuoteRequest::query()
            ->with('product')
            ->when($status, fn ($query) => $query->where('status', $status))
            ->when($search !== '', fn ($query) => $query->where(fn ($query) => $query
                ->where('reference', $search)
                ->orWhere('email', $search)
                ->orWhere('name', 'like', '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search).'%')))
            ->latest('id')
            ->paginate(25)
            ->withQueryString();

        return view('admin.quotes.index', [
            'quotes' => $quotes,
            'status' => $status,
            'search' => $search,
            'statuses' => QuoteRequest::STATUSES,
        ]);
    }

    public function show(QuoteRequest $quote): View
    {
        return view('admin.quotes.show', [
            'quote' => $quote->load(['product', 'user']),
            'statuses' => QuoteRequest::STATUSES,
        ]);
    }

    public function update(Request $request, QuoteRequest $quote, Notifier $notifier, ActivityLogger $logger): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(array_keys(QuoteRequest::STATUSES))],
            'quoted_amount' => ['nullable', 'numeric', 'min:0', 'max:9999999', 'required_if:send,1'],
            'quote_message' => ['nullable', 'string', 'max:5000'],
        ]);

        $send = $request->boolean('send');
        $old = $quote->only(['status', 'quoted_amount']);

        $quote->fill($data);
        if ($send) {
            $quote->status = 'quoted';
            $quote->quoted_at = now();
        }
        $quote->save();

        $logger->log('quote.updated', "Cotización {$quote->reference} actualizada", $quote, [
            'old' => $old, 'new' => $quote->only(['status', 'quoted_amount']), 'sent' => $send,
        ]);

        if ($send) {
            $notifier->customer($quote->email, $quote->locale, new QuoteAnswered($quote));

            return to_route('admin.quotes.show', $quote)->with('status', __('Cotización enviada al cliente.'));
        }

        return to_route('admin.quotes.show', $quote)->with('status', __('Cambios guardados.'));
    }

    /** Muestra una foto del disco privado; solo para el personal con permiso. */
    public function photo(QuoteRequest $quote, int $index): StreamedResponse
    {
        $path = $quote->photos[$index] ?? null;
        abort_if($path === null || ! Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path, headers: ['Cache-Control' => 'private, max-age=3600']);
    }
}
