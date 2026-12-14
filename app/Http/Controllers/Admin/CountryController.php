<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Country;
use App\Models\Currency;
use App\Models\Language;
use App\Support\ActivityLogger;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class CountryController extends Controller
{
    public function index(): View
    {
        return view('admin.countries.index', [
            'countries' => Country::query()->with('currency')->orderBy('sort')->get(),
        ]);
    }

    public function create(): View
    {
        return view('admin.countries.form', $this->formData(new Country([
            'active' => true, 'tax_rate' => 0, 'tax_name' => 'IVA', 'prices_include_tax' => true,
            'timezone' => 'America/Managua', 'default_locale' => 'es',
        ])));
    }

    public function store(Request $request, ActivityLogger $logger): RedirectResponse
    {
        $country = new Country;
        $this->save($request, $country);
        $logger->log('country.created', "País {$country->code} creado", $country);

        return to_route('admin.countries.index')->with('status', __('País guardado.'));
    }

    public function edit(Country $country): View
    {
        return view('admin.countries.form', $this->formData($country));
    }

    public function update(Request $request, Country $country, ActivityLogger $logger): RedirectResponse
    {
        $before = $country->only(['active', 'is_default', 'tax_rate', 'currency_id']);
        $this->save($request, $country);
        $logger->log('country.updated', "País {$country->code} actualizado", $country, [
            'before' => $before,
            'after' => $country->only(array_keys($before)),
        ]);

        return to_route('admin.countries.index')->with('status', __('País guardado.'));
    }

    /** @return array<string, mixed> */
    private function formData(Country $country): array
    {
        return [
            'country' => $country,
            'currencies' => Currency::query()->orderBy('code')->get(),
            'languages' => Language::query()->orderBy('sort')->get(),
            'timezones' => timezone_identifiers_list(\DateTimeZone::AMERICA | \DateTimeZone::ASIA | \DateTimeZone::EUROPE),
        ];
    }

    private function save(Request $request, Country $country): void
    {
        $languageCodes = Language::query()->pluck('code')->all();

        $data = $request->validate([
            'code' => ['required', 'string', 'size:2', 'alpha', Rule::unique('countries', 'code')->ignore($country->id)],
            'name' => ['required', 'array'],
            'name.*' => ['nullable', 'string', 'max:80'],
            'name.'.config('app.fallback_locale') => ['required', 'string', 'max:80'],
            'currency_id' => ['required', 'exists:currencies,id'],
            'default_locale' => ['required', Rule::in($languageCodes)],
            'timezone' => ['required', 'timezone:all'],
            'tax_name' => ['required', 'string', 'max:20'],
            'tax_rate' => ['required', 'numeric', 'min:0', 'max:100'],
            'sort' => ['nullable', 'integer', 'min:0', 'max:9999'],
        ]);

        $active = $request->boolean('active');
        $isDefault = $request->boolean('is_default');

        if ($isDefault && ! $active) {
            throw ValidationException::withMessages(['active' => __('El país predeterminado debe estar activo.')]);
        }

        if ($country->exists && $country->is_default && ! $isDefault) {
            throw ValidationException::withMessages(['is_default' => __('Marca otro país como predeterminado en lugar de quitar esta marca.')]);
        }

        DB::transaction(function () use ($country, $data, $request, $active, $isDefault, $languageCodes) {
            if ($isDefault) {
                Country::query()->whereKeyNot($country->id ?? 0)->update(['is_default' => false]);
            }

            $country->fill([
                'code' => strtoupper($data['code']),
                'name' => array_filter(array_intersect_key($data['name'], array_flip($languageCodes))),
                'currency_id' => $data['currency_id'],
                'default_locale' => $data['default_locale'],
                'timezone' => $data['timezone'],
                'tax_name' => $data['tax_name'],
                'tax_rate' => $data['tax_rate'],
                'prices_include_tax' => $request->boolean('prices_include_tax'),
                'active' => $active,
                'is_default' => $isDefault,
                'sort' => $data['sort'] ?? 0,
            ])->save();
        });
    }
}
