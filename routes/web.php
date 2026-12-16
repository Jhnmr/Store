<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\AccountOrderController;
use App\Http\Controllers\Admin;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CatalogController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\HelpController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\LocationController;
use App\Http\Controllers\OrderPaymentController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\PreferencesController;
use App\Http\Controllers\ProductReviewController;
use App\Http\Controllers\PwaController;
use App\Http\Controllers\SeoController;
use App\Http\Controllers\ServiceRequestController;
use App\Http\Controllers\StockAlertController;
use App\Http\Controllers\SupportController;
use App\Http\Controllers\TrackingController;
use App\Http\Controllers\WishlistController;
use App\Support\Permissions;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');

// App instalable (PWA): manifiesto, íconos, service worker y página sin conexión.
Route::get('/manifest.webmanifest', [PwaController::class, 'manifest'])->name('pwa.manifest');
Route::get('/app-icono/{size}.png', [PwaController::class, 'icon'])->whereNumber('size')->name('pwa.icon');
Route::get('/sw.js', [PwaController::class, 'serviceWorker'])->name('pwa.sw');
Route::get('/sin-conexion', [PwaController::class, 'offline'])->name('pwa.offline');

Route::get('/tienda', [CatalogController::class, 'index'])->name('catalog.index');
Route::get('/tienda/{category:slug}', [CatalogController::class, 'index'])->name('catalog.category');
Route::get('/producto/{product:slug}', [CatalogController::class, 'show'])->name('catalog.product');
Route::get('/producto/{product:slug}/stock', [CatalogController::class, 'stock'])
    ->middleware(['auth', 'throttle:30,1'])->name('catalog.stock');
Route::post('/producto/{product:slug}/opiniones', [ProductReviewController::class, 'store'])
    ->middleware(['auth', 'verified', 'throttle:5,1'])->name('reviews.store');

Route::get('/robots.txt', [SeoController::class, 'robots'])->name('robots');
Route::get('/sitemap.xml', [SeoController::class, 'sitemap'])->name('sitemap');

// Páginas de contenido (términos, privacidad, devoluciones...).
Route::get('/p/{page}', [PageController::class, 'show'])->name('pages.show');

// Carrito y compra (invitados o clientes con cuenta).
Route::get('/carrito', [CartController::class, 'show'])->name('cart.show');
Route::post('/carrito', [CartController::class, 'store'])->middleware('throttle:60,1')->name('cart.store');
Route::post('/carrito/cupon', [CartController::class, 'applyCoupon'])->middleware('throttle:10,1')->name('cart.coupon');
Route::delete('/carrito/cupon', [CartController::class, 'removeCoupon'])->name('cart.coupon.destroy');
Route::get('/carrito/recordatorios/{user}/no-enviar', [CartController::class, 'stopReminders'])->middleware(['signed', 'throttle:10,1'])->name('cart-reminders.unsubscribe');
Route::patch('/carrito/{item}', [CartController::class, 'update'])->name('cart.update');
Route::delete('/carrito/{item}', [CartController::class, 'destroy'])->name('cart.destroy');
Route::get('/checkout', [CheckoutController::class, 'show'])->name('checkout.show');
Route::get('/checkout/envio', [CheckoutController::class, 'shipping'])->middleware('throttle:60,1')->name('checkout.shipping');
Route::post('/checkout', [CheckoutController::class, 'store'])->middleware('throttle:10,1')->name('checkout.store');
Route::get('/pedido/{order}/gracias', [CheckoutController::class, 'done'])->name('checkout.done');
Route::get('/pedido/{order}/pago', [OrderPaymentController::class, 'access'])->middleware('signed')->name('orders.access');
Route::post('/pedido/{order}/comprobante', [OrderPaymentController::class, 'uploadProof'])->middleware('throttle:10,1')->name('orders.proof');
Route::get('/pedido/{order}/comprobante.pdf', [OrderPaymentController::class, 'receipt'])->middleware('throttle:20,1')->name('orders.receipt');
Route::get('/cuenta/pedidos/{order}', [AccountOrderController::class, 'show'])->middleware(['auth', 'verified'])->name('account.orders.show');

// Seguimiento público del pedido con su código (sin iniciar sesión).
Route::get('/seguimiento', [TrackingController::class, 'index'])->middleware('throttle:20,1')->name('tracking.index');
Route::get('/seguimiento/{code}', [TrackingController::class, 'show'])->middleware('throttle:30,1')->name('tracking.show');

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
Route::middleware(['auth', 'verified'])->group(function () {
    Route::post('/cuenta/foto', [AccountController::class, 'updateAvatar'])->middleware('throttle:10,1')->name('account.avatar');
    Route::delete('/cuenta/foto', [AccountController::class, 'destroyAvatar'])->name('account.avatar.destroy');
    Route::delete('/cuenta/avisos/{alert}', [StockAlertController::class, 'destroy'])->name('account.stock-alerts.destroy');
});

// Lista de deseos (con cuenta) y "avísame cuando haya stock" (invitados o con cuenta).
Route::post('/deseos/{product:slug}', [WishlistController::class, 'toggle'])->middleware(['auth', 'throttle:60,1'])->name('wishlist.toggle');
Route::post('/avisos-de-stock', [StockAlertController::class, 'store'])->middleware('throttle:5,1')->name('stock-alerts.store');

// Ayuda y soporte para compradores (y para el personal, que entra desde "Pedir ayuda" en el panel).
Route::get('/ayuda', [HelpController::class, 'index'])->name('help.index');
Route::get('/ayuda/{slug}', [HelpController::class, 'show'])->name('help.show');
Route::get('/sucursales', [LocationController::class, 'index'])->name('locations.index');
Route::get('/soporte', [SupportController::class, 'create'])->name('support.create');
Route::post('/soporte', [SupportController::class, 'store'])->middleware('throttle:5,1')->name('support.store');
Route::get('/soporte/{ticket}', [SupportController::class, 'show'])->middleware('throttle:30,1')->name('support.show');
Route::post('/soporte/{ticket}/responder', [SupportController::class, 'reply'])->middleware('throttle:10,1')->name('support.reply');

// Panel de administración: cada sección pide su propio permiso.
Route::prefix('admin')
    ->name('admin.')
    ->middleware(['auth', 'verified', 'can:'.Permissions::ADMIN_ACCESS])
    ->group(function () {
        Route::get('/', Admin\DashboardController::class)->name('dashboard');

        // Historial de cambios: cada área pide su propio permiso (ver RevisionRecorder::AREAS).
        Route::get('historial/{area}/{id?}', [Admin\HistoryController::class, 'index'])->whereAlpha('area')->whereNumber('id')->name('history.index');
        Route::post('historial/versiones/{revision}', [Admin\HistoryController::class, 'restore'])->name('history.restore');

        Route::get('ayuda', [Admin\HelpController::class, 'index'])->name('help.index');
        Route::get('ayuda/pedir', [Admin\HelpController::class, 'ask'])->name('help.ask');
        Route::get('ayuda/{slug}', [Admin\HelpController::class, 'show'])->name('help.show');

        Route::middleware('can:'.Permissions::SUPPORT_MANAGE)->group(function () {
            Route::get('soporte', [Admin\SupportController::class, 'index'])->name('support.index');
            Route::get('soporte/{ticket}', [Admin\SupportController::class, 'show'])->name('support.show');
            Route::post('soporte/{ticket}/responder', [Admin\SupportController::class, 'reply'])->name('support.reply');
            Route::patch('soporte/{ticket}', [Admin\SupportController::class, 'update'])->name('support.update');
        });

        Route::middleware('can:'.Permissions::SETTINGS_MANAGE)->group(function () {
            Route::get('ajustes', [Admin\SettingsController::class, 'edit'])->name('settings.edit');
            Route::put('ajustes', [Admin\SettingsController::class, 'update'])->name('settings.update');
            Route::get('diseno', [Admin\ThemeController::class, 'edit'])->name('theme.edit');
            Route::put('diseno', [Admin\ThemeController::class, 'update'])->name('theme.update');
            Route::get('pagos', [Admin\PaymentMethodController::class, 'edit'])->name('payments.edit');
            Route::put('pagos', [Admin\PaymentMethodController::class, 'update'])->name('payments.update');
            Route::get('perfil', [Admin\StoreProfileController::class, 'edit'])->name('profile.edit');
            Route::get('perfil/exportar', [Admin\StoreProfileController::class, 'export'])->name('profile.export');
            Route::post('perfil/importar', [Admin\StoreProfileController::class, 'import'])->name('profile.import');
            Route::get('editor', [Admin\LayoutEditorController::class, 'index'])->name('editor.index');
            Route::put('editor/borrador', [Admin\LayoutEditorController::class, 'draft'])->name('editor.draft');
            Route::delete('editor/borrador', [Admin\LayoutEditorController::class, 'discard'])->name('editor.discard');
            Route::post('editor/publicar', [Admin\LayoutEditorController::class, 'publish'])->name('editor.publish');
            Route::get('plantillas', [Admin\TemplateController::class, 'index'])->name('templates.index');
            Route::post('plantillas/{key}', [Admin\TemplateController::class, 'apply'])->name('templates.apply');
            Route::post('editor/imagen', [Admin\LayoutEditorController::class, 'image'])->middleware('throttle:30,1')->name('editor.image');
            Route::resource('sucursales', Admin\LocationController::class)
                ->except(['show'])->parameters(['sucursales' => 'location'])->names('locations');
            Route::resource('cupones', Admin\CouponController::class)
                ->except(['show'])->parameters(['cupones' => 'coupon'])->names('coupons');
        });

        Route::middleware('can:'.Permissions::ORDERS_MANAGE)->group(function () {
            Route::get('carritos', [Admin\AbandonedCartController::class, 'index'])->name('carts.index');
            Route::put('carritos/ajustes', [Admin\AbandonedCartController::class, 'settings'])->name('carts.settings');
            Route::post('carritos/{cart}/recordar', [Admin\AbandonedCartController::class, 'remind'])->middleware('throttle:20,1')->name('carts.remind');
        });

        Route::middleware('can:'.Permissions::BACKUPS_MANAGE)->group(function () {
            Route::get('copias', [Admin\BackupController::class, 'index'])->name('backups.index');
            Route::post('copias', [Admin\BackupController::class, 'store'])->middleware('throttle:3,10')->name('backups.store');
            Route::put('copias/ajustes', [Admin\BackupController::class, 'settings'])->name('backups.settings');
            Route::get('copias/{name}', [Admin\BackupController::class, 'download'])->middleware('throttle:10,1')->name('backups.download');
            Route::delete('copias/{name}', [Admin\BackupController::class, 'destroy'])->name('backups.destroy');
        });

        Route::middleware('can:'.Permissions::CONTENT_MANAGE)->group(function () {
            Route::resource('paginas', Admin\PageController::class)
                ->except(['show'])->parameters(['paginas' => 'page'])->names('pages');
            Route::get('resenas', [Admin\ReviewController::class, 'index'])->name('reviews.index');
            Route::put('resenas/{review}', [Admin\ReviewController::class, 'update'])->name('reviews.update');
            Route::delete('resenas/{review}', [Admin\ReviewController::class, 'destroy'])->name('reviews.destroy');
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
        });

        Route::middleware('can:'.Permissions::MANAGE_INVENTORY)->group(function () {
            Route::get('inventario', [Admin\InventoryController::class, 'index'])->name('inventory.index');
            Route::get('inventario/{variant}', [Admin\InventoryController::class, 'show'])->name('inventory.show');
            Route::post('inventario/{variant}', [Admin\InventoryController::class, 'store'])->name('inventory.store');
        });

        // Ver pedidos y reportes: también el contador (solo lectura).
        Route::middleware('can:'.Permissions::VIEW_ORDERS)->group(function () {
            Route::get('pedidos', [Admin\OrderController::class, 'index'])->name('orders.index');
            Route::get('reportes', [Admin\ReportController::class, 'index'])->name('reports.index');
            Route::get('reportes/pdf', [Admin\ReportController::class, 'pdf'])->name('reports.pdf');
            Route::get('reportes/excel', [Admin\ReportController::class, 'excel'])->name('reports.excel');
            Route::get('pedidos/{order}', [Admin\OrderController::class, 'show'])->name('orders.show');
            Route::get('pedidos/{order}/pdf', [Admin\OrderController::class, 'receipt'])->name('orders.receipt');
            Route::get('pedidos/{order}/comprobantes/{proof}', [Admin\OrderController::class, 'proof'])->name('orders.proof');
            Route::get('pedidos/{order}/entregas/{attempt}/{kind}', [Admin\OrderController::class, 'deliveryFile'])->whereIn('kind', ['foto', 'firma'])->name('orders.delivery-file');
        });

        Route::middleware('can:'.Permissions::DELIVERIES_MANAGE)->group(function () {
            Route::get('entregas', [Admin\DeliveryController::class, 'index'])->name('deliveries.index');
            Route::get('entregas/{order}', [Admin\DeliveryController::class, 'show'])->name('deliveries.show');
            Route::put('entregas/{order}', [Admin\DeliveryController::class, 'update'])->name('deliveries.update');
            Route::post('entregas/{order}/entregado', [Admin\DeliveryController::class, 'deliver'])->middleware('throttle:20,1')->name('deliveries.deliver');
            Route::post('entregas/{order}/fallido', [Admin\DeliveryController::class, 'fail'])->middleware('throttle:20,1')->name('deliveries.fail');
        });

        Route::middleware('can:'.Permissions::OVERTIME_LOG)->group(function () {
            Route::get('horas-extra', [Admin\OvertimeController::class, 'index'])->name('overtime.index');
            Route::post('horas-extra', [Admin\OvertimeController::class, 'store'])->name('overtime.store');
            Route::delete('horas-extra/{entry}', [Admin\OvertimeController::class, 'destroy'])->name('overtime.destroy');
        });

        Route::middleware('can:'.Permissions::OVERTIME_APPROVE)->group(function () {
            Route::get('horas-extra-equipo', [Admin\OvertimeReviewController::class, 'index'])->name('overtime-review.index');
            Route::get('horas-extra-equipo/excel', [Admin\OvertimeReviewController::class, 'excel'])->name('overtime-review.excel');
            Route::put('horas-extra-equipo/{entry}', [Admin\OvertimeReviewController::class, 'update'])->name('overtime-review.update');
        });

        Route::middleware('can:'.Permissions::ORDERS_MANAGE)->group(function () {
            Route::put('pedidos/{order}', [Admin\OrderController::class, 'update'])->name('orders.update');
            Route::post('pedidos/{order}/comprobantes/{proof}/revisar', [Admin\OrderController::class, 'review'])->name('orders.review');
            Route::get('envios', [Admin\ShippingZoneController::class, 'index'])->name('shipping.index');
            Route::put('envios/retiro', [Admin\ShippingZoneController::class, 'pickup'])->name('shipping.pickup');
            Route::put('envios/entregas', [Admin\ShippingZoneController::class, 'delivery'])->name('shipping.delivery');
            Route::get('envios/zonas/crear', [Admin\ShippingZoneController::class, 'create'])->name('shipping.create');
            Route::post('envios/zonas', [Admin\ShippingZoneController::class, 'store'])->name('shipping.store');
            Route::get('envios/zonas/{zone}/editar', [Admin\ShippingZoneController::class, 'edit'])->name('shipping.edit');
            Route::put('envios/zonas/{zone}', [Admin\ShippingZoneController::class, 'update'])->name('shipping.update');
            Route::delete('envios/zonas/{zone}', [Admin\ShippingZoneController::class, 'destroy'])->name('shipping.destroy');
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
            Route::delete('horario/bloqueos/rango', [Admin\ScheduleController::class, 'unblockRange'])->name('schedule.unblock-range');
            Route::delete('horario/bloqueos/{blockedDate}', [Admin\ScheduleController::class, 'unblock'])->name('schedule.unblock');
        });

        Route::get('actividad', Admin\ActivityController::class)
            ->middleware('can:'.Permissions::ACTIVITY_VIEW)->name('activity.index');
    });
