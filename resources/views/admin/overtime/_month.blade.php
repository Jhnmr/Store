{{-- Cambiar de mes: anterior, selector y siguiente. --}}
<form method="GET" class="d-flex flex-wrap align-items-center gap-2 mb-3">
    @foreach (request()->except(['mes', 'page']) as $key => $value)
        @if (is_string($value))<input type="hidden" name="{{ $key }}" value="{{ $value }}">@endif
    @endforeach
    <a href="{{ request()->fullUrlWithQuery(['mes' => $month->subMonth()->format('Y-m'), 'page' => null]) }}" class="btn btn-sm btn-outline-secondary" aria-label="{{ __('Mes anterior') }}">‹</a>
    <label for="mes" class="visually-hidden">{{ __('Mes') }}</label>
    <input type="month" id="mes" name="mes" value="{{ $month->format('Y-m') }}" class="form-control form-control-sm" style="max-width: 11rem" onchange="this.form.submit()">
    <a href="{{ request()->fullUrlWithQuery(['mes' => $month->addMonth()->format('Y-m'), 'page' => null]) }}" class="btn btn-sm btn-outline-secondary" aria-label="{{ __('Mes siguiente') }}">›</a>
    <noscript><button type="submit" class="btn btn-sm btn-outline-secondary">{{ __('Ver') }}</button></noscript>
</form>
