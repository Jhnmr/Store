<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\Admin;
use App\Http\Controllers\CatalogController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\PreferencesController;
use App\Http\Controllers\ServiceRequestController;
use App\Support\Permissions;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');

Route::get('/tienda', [CatalogController::class, 'index'])->name('catalog.index');
Route::get('/tienda/{category:slug}', [CatalogController::class, 'index'])->name('catalog.category');
Route::get('/producto/{product:slug}', [CatalogController::class, 'show'])->name('catalog.product');

// Servicios: cotizaciones y reservas (invitados o clientes con cuenta).
Route::get('/cotizar/{product:slug?}', [ServiceRequestController::class, 'quoteForm'])->name('services.quote');
Route::post('/cotizar', [ServiceRequestController::class, 'quoteStore'])->middleware('throttle:5,1')->name('services.quote.store');
Route::get('/reservar/{product:slug}', [ServiceRequestController::class, 'bookingForm'])->name('services.booking');
Route::post('/reservar/{product:slug}', [ServiceRequestController::class, 'bookingStore'])->middleware('throttle:5,1')->name('services.booking.store');
Route::get('/solicitud-enviada', [ServiceRequestController::class, 'thanks'])->name('services.thanks');
Route::post('/cuenta/reservas/{booking}/cancelar', [ServiceRequestController::class, 'cancelBooking'])
    ->middleware(['auth', 'verified'])->name('account.bookings.cancel');

Route::post('/preferencias', [PreferencesController::class, 'update'])
    ->middleware('throttle:30,1')
    ->name('preferences.update');

// Cuenta del cliente (el inicio de sesión, registro y contraseñas los maneja Laravel Fortify).
Route::get('/cuenta', AccountController::class)->middleware(['auth', 'verified'])->name('account');

// Panel de administración: cada sección pide su propio permiso.
Route::prefix('admin')
    ->name('admin.')
    ->middleware(['auth', 'verified', 'can:'.Permissions::ADMIN_ACCESS])
    ->group(function () {
        Route::get('/', Admin\DashboardController::class)->name('dashboard');

        Route::middleware('can:'.Permissions::SETTINGS_MANAGE)->group(function () {
            Route::get('ajustes', [Admin\SettingsController::class, 'edit'])->name('settings.edit');
            Route::put('ajustes', [Admin\SettingsController::class, 'update'])->name('settings.update');
            Route::get('diseno', [Admin\ThemeController::class, 'edit'])->name('theme.edit');
            Route::put('diseno', [Admin\ThemeController::class, 'update'])->name('theme.update');
        });

        Route::middleware('can:'.Permissions::LOCALIZATION_MANAGE)->group(function () {
            Route::resource('paises', Admin\CountryController::class)
                ->parameters(['paises' => 'country'])->names('countries')->except(['show', 'destroy']);
            Route::resource('idiomas', Admin\LanguageController::class)
                ->parameters(['idiomas' => 'language'])->names('languages')->except(['show', 'destroy']);
        });

        Route::middleware('can:'.Permissions::RATES_MANAGE)->group(function () {
            Route::resource('monedas', Admin\CurrencyController::class)
                ->parameters(['monedas' => 'currency'])->names('currencies')->except(['show', 'destroy']);
            Route::post('monedas/actualizar', [Admin\CurrencyController::class, 'refresh'])
                ->middleware('throttle:5,1')->name('currencies.refresh');
        });

        Route::middleware('can:'.Permissions::USERS_MANAGE)->group(function () {
            Route::get('usuarios', [Admin\UserController::class, 'index'])->name('users.index');
            Route::get('usuarios/{user}/editar', [Admin\UserController::class, 'edit'])->name('users.edit');
            Route::put('usuarios/{user}', [Admin\UserController::class, 'update'])->name('users.update');
        });

        Route::middleware('can:'.Permissions::ROLES_MANAGE)->group(function () {
            Route::resource('roles', Admin\RoleController::class)->except(['show']);
        });

        Route::middleware('can:'.Permissions::CATALOG_MANAGE)->group(function () {
            Route::resource('categorias', Admin\CategoryController::class)
                ->parameters(['categorias' => 'category'])->names('categories')->except(['show']);
            Route::resource('productos', Admin\ProductController::class)
                ->parameters(['productos' => 'product'])->names('products')->except(['show']);
            Route::put('productos/{product}/variantes', [Admin\ProductController::class, 'updateVariants'])->name('products.variants');
            Route::get('inventario', [Admin\InventoryController::class, 'index'])->name('inventory.index');
            Route::get('inventario/{variant}', [Admin\InventoryController::class, 'show'])->name('inventory.show');
            Route::post('inventario/{variant}', [Admin\InventoryController::class, 'store'])->name('inventory.store');
        });

        Route::middleware('can:'.Permissions::ORDERS_MANAGE)->group(function () {
            Route::get('cotizaciones', [Admin\QuoteController::class, 'index'])->name('quotes.index');
            Route::get('cotizaciones/{quote}', [Admin\QuoteController::class, 'show'])->name('quotes.show');
            Route::put('cotizaciones/{quote}', [Admin\QuoteController::class, 'update'])->name('quotes.update');
            Route::get('cotizaciones/{quote}/fotos/{index}', [Admin\QuoteController::class, 'photo'])->whereNumber('index')->name('quotes.photo');
            Route::get('reservas', [Admin\BookingController::class, 'index'])->name('bookings.index');
            Route::get('reservas/{booking}', [Admin\BookingController::class, 'show'])->name('bookings.show');
            Route::put('reservas/{booking}', [Admin\BookingController::class, 'update'])->name('bookings.update');
            Route::get('horario', [Admin\ScheduleController::class, 'edit'])->name('schedule.edit');
            Route::put('horario', [Admin\ScheduleController::class, 'update'])->name('schedule.update');
            Route::post('horario/bloqueos', [Admin\ScheduleController::class, 'block'])->name('schedule.block');
            Route::delete('horario/bloqueos/{blockedDate}', [Admin\ScheduleController::class, 'unblock'])->name('schedule.unblock');
        });

        Route::get('actividad', Admin\ActivityController::class)
            ->middleware('can:'.Permissions::ACTIVITY_VIEW)->name('activity.index');
    });
