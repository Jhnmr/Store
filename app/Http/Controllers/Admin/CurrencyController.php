<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Currency;
use App\Services\Currency\ExchangeRateException;
use App\Services\Currency\ExchangeRateUpdater;
use App\Services\Currency\PriceFormatter;
use App\Support\ActivityLogger;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CurrencyController extends Controller
{
    public function index(PriceFormatter $formatter): View
    {
        return view('admin.currencies.index', [
            'currencies' => Currency::query()->orderBy('code')->get(),
            'baseCode' => $formatter->baseCurrencyCode(),
        ]);
    }

    public function create(PriceFormatter $formatter): View
    {
        return view('admin.currencies.form', [
            'currency' => new Currency(['decimals' => 2, 'rate' => 1, 'auto_update' => true]),
            'baseCode' => $formatter->baseCurrencyCode(),
        ]);
    }

    public function store(Request $request, PriceFormatter $formatter, ActivityLogger $logger): RedirectResponse
    {
        $currency = new Currency;
        $this->save($request, $currency, $formatter->baseCurrencyCode());
        $logger->log('currency.created', "Moneda {$currency->code} creada", $currency);

        return to_route('admin.currencies.index')->with('status', __('Moneda guardada.'));
    }

    public function edit(Currency $currency, PriceFormatter $formatter): View
    {
        return view('admin.currencies.form', [
            'currency' => $currency,
            'baseCode' => $formatter->baseCurrencyCode(),
        ]);
    }

    public function update(Request $request, Currency $currency, PriceFormatter $formatter, ActivityLogger $logger): RedirectResponse
    {
        $oldRate = (string) $currency->rate;
        $this->save($request, $currency, $formatter->baseCurrencyCode());
        $logger->log('currency.updated', "Moneda {$currency->code} actualizada", $currency, [
            'rate' => ['old' => $oldRate, 'new' => (string) $currency->rate],
            'auto_update' => $currency->auto_update,
        ]);

        return to_route('admin.currencies.index')->with('status', __('Moneda guardada.'));
    }

    /** Actualiza ahora los tipos de cambio automáticos. */
    public function refresh(ExchangeRateUpdater $updater, ActivityLogger $logger): RedirectResponse
    {
        try {
            $result = $updater->update();
        } catch (ExchangeRateException $e) {
            report($e);

            return back()->withErrors(['rates' => __('No se pudo obtener el tipo de cambio. Se mantienen los valores anteriores.')]);
        }

        $logger->log('currency.rates_refreshed', 'Tipos de cambio actualizados', properties: $result);

        return back()->with('status', __('Tipos de cambio actualizados: :count.', ['count' => count($result['updated'])]));
    }

    private function save(Request $request, Currency $currency, string $baseCode): void
    {
        $isBase = $currency->exists && $currency->code === $baseCode;

        $data = $request->validate([
            'code' => $isBase ? ['prohibited'] : ['required', 'string', 'size:3', 'alpha', Rule::unique('currencies', 'code')->ignore($currency->id)],
            'name' => ['required', 'string', 'max:60'],
            'symbol' => ['required', 'string', 'max:8'],
            'decimals' => ['required', 'integer', 'min:0', 'max:4'],
            'rate' => $isBase ? ['prohibited'] : ['required', 'numeric', 'gt:0', 'max:999999999'],
        ]);

        $currency->fill([
            'name' => $data['name'],
            'symbol' => $data['symbol'],
            'decimals' => $data['decimals'],
        ]);

        if ($isBase) {
            $currency->save();

            return;
        }

        $currency->code = strtoupper($data['code']);
        $autoUpdate = $request->boolean('auto_update');
        $rateChanged = ! $currency->exists || (float) $currency->rate !== (float) $data['rate'];

        $currency->auto_update = $autoUpdate;

        if ($rateChanged) {
            // Un tipo de cambio escrito a mano se marca como manual.
            $currency->forceFill([
                'rate' => $data['rate'],
                'rate_source' => 'manual',
                'rate_updated_at' => now(),
            ]);
        }

        $currency->save();
    }
}
