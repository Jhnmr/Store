<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\Admin;
use App\Http\Controllers\CatalogController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\PreferencesController;
use App\Support\Permissions;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');

Route::get('/tienda', [CatalogController::class, 'index'])->name('catalog.index');
Route::get('/tienda/{category:slug}', [CatalogController::class, 'index'])->name('catalog.category');
Route::get('/producto/{product:slug}', [CatalogController::class, 'show'])->name('catalog.product');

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

        Route::get('actividad', Admin\ActivityController::class)
            ->middleware('can:'.Permissions::ACTIVITY_VIEW)->name('activity.index');
    });
