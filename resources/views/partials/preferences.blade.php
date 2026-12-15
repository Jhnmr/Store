@php($currentCountry = $storeContext->country())
<form method="POST" action="{{ route('preferences.update') }}" class="d-flex flex-wrap align-items-center gap-2" data-autosubmit>
    @csrf
    @if ($storeContext->countries()->count() > 1)
        <label class="visually-hidden" for="pref-country">{{ __('País') }}</label>
        <select id="pref-country" name="country" class="form-select form-select-sm w-auto">
            @foreach ($storeContext->countries() as $country)
                <option value="{{ $country->code }}" @selected($currentCountry?->is($country))>
                    {{ $country->localizedName() }} ({{ $country->currency->code }})
                </option>
            @endforeach
        </select>
    @endif

    @if ($storeContext->languages()->count() > 1)
        <label class="visually-hidden" for="pref-locale">{{ __('Idioma') }}</label>
        <select id="pref-locale" name="locale" class="form-select form-select-sm w-auto">
            @foreach ($storeContext->languages() as $language)
                <option value="{{ $language->code }}" @selected(app()->getLocale() === $language->code)>
                    {{ $language->native_name }}
                </option>
            @endforeach
        </select>
    @endif

    <noscript><button type="submit" class="btn btn-sm btn-outline-secondary">{{ __('Aplicar') }}</button></noscript>
</form>
