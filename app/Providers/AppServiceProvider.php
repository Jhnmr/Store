<?php

namespace App\Providers;

use App\Models\User;
use App\Services\Currency\ExchangeRateProvider;
use App\Services\Currency\OpenExchangeRateApiProvider;
use App\Services\Currency\PriceFormatter;
use App\Services\Payments\PaymentRegistry;
use App\Services\Shop\CartManager;
use App\Support\OrderAccess;
use App\Support\Permissions;
use App\Support\Settings;
use App\Support\StoreContext;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Una instancia por petición: los ajustes y el país se leen una sola vez.
        $this->app->scoped(Settings::class);
        $this->app->scoped(StoreContext::class, fn ($app) => new StoreContext($app['session.store']));
        $this->app->scoped(PriceFormatter::class);
        $this->app->scoped(PaymentRegistry::class);
        $this->app->scoped(OrderAccess::class, fn ($app) => new OrderAccess($app['session.store']));
        $this->app->scoped(CartManager::class, fn ($app) => new CartManager($app['session.store'], $app->make(Settings::class)));

        $this->app->bind(ExchangeRateProvider::class, fn () => new OpenExchangeRateApiProvider(
            baseUrl: (string) config('store.exchange_rates.provider_url'),
            timeout: (int) config('store.exchange_rates.timeout', 10),
        ));
    }

    public function boot(): void
    {
        // El rol administrador tiene siempre todos los permisos, también los que se agreguen después.
        Gate::before(fn (User $user) => $user->hasRole(Permissions::ROLE_ADMIN) ? true : null);

        // Contraseñas: mínimo 10 caracteres con letras y números.
        Password::defaults(fn () => Password::min(10)->letters()->numbers());

        // @price($montoEnMonedaBase) muestra el precio en la moneda del país actual.
        Blade::directive('price', fn (string $expression) => "<?php echo e(app(\App\Services\Currency\PriceFormatter::class)->display({$expression}, app(\App\Support\StoreContext::class)->country())); ?>");
    }
}
