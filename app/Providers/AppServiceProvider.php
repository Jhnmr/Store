<?php

namespace App\Providers;

use App\Services\Currency\ExchangeRateProvider;
use App\Services\Currency\OpenExchangeRateApiProvider;
use App\Services\Currency\PriceFormatter;
use App\Support\Settings;
use App\Support\StoreContext;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Una instancia por petición: los ajustes y el país se leen una sola vez.
        $this->app->scoped(Settings::class);
        $this->app->scoped(StoreContext::class, fn ($app) => new StoreContext($app['session.store']));
        $this->app->scoped(PriceFormatter::class);

        $this->app->bind(ExchangeRateProvider::class, fn () => new OpenExchangeRateApiProvider(
            baseUrl: (string) config('store.exchange_rates.provider_url'),
            timeout: (int) config('store.exchange_rates.timeout', 10),
        ));
    }

    public function boot(): void
    {
        // @price($montoEnMonedaBase) muestra el precio en la moneda del país actual.
        Blade::directive('price', fn (string $expression) => "<?php echo e(app(\App\Services\Currency\PriceFormatter::class)->display({$expression}, app(\App\Support\StoreContext::class)->country())); ?>");
    }
}
