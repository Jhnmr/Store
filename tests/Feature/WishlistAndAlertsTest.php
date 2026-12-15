<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
use App\Models\StockAlert;
use App\Models\User;
use App\Notifications\BackInStock;
use App\Services\Catalog\InventoryService;
use App\Support\Settings;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Etapa 2: "Mi cuenta", lista de deseos, avisos de stock y WhatsApp. */
class WishlistAndAlertsTest extends TestCase
{
    use RefreshDatabase;

    private Product $shirt;

    private User $customer;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->withoutVite();
        Notification::fake();

        $this->shirt = Product::factory()->withStock(0)->create(['name' => ['es' => 'Camisa'], 'price' => 20]);
        $this->customer = User::factory()->create(['name' => 'Ana Pérez']);
    }

    public function test_customers_save_and_remove_products_from_their_wishlist(): void
    {
        $url = '/deseos/'.$this->shirt->slug;

        $this->post($url)->assertRedirect('/login');

        $this->actingAs($this->customer)->postJson($url)->assertOk()->assertJson(['saved' => true]);
        $this->assertDatabaseHas('wishlist_items', ['user_id' => $this->customer->id, 'product_id' => $this->shirt->id]);

        $this->actingAs($this->customer)->get('/cuenta')->assertOk()->assertSee('Lista de deseos')->assertSee('Camisa');
        $this->actingAs($this->customer)->get('/producto/'.$this->shirt->slug)->assertSee('aria-pressed="true"', false);

        $this->actingAs($this->customer)->post($url)->assertSessionHas('status', 'Quitado de tu lista de deseos.');
        $this->assertDatabaseCount('wishlist_items', 0);
    }

    public function test_guests_ask_to_be_notified_and_get_one_email_when_stock_returns(): void
    {
        $variant = $this->shirt->variants()->first();

        $this->get('/producto/'.$this->shirt->slug)->assertOk()->assertSee('id="stock-alert"', false)->assertSee('Avísame');

        $this->post('/avisos-de-stock', ['variant_id' => $variant->id, 'alert_email' => 'Luis@Example.com'])
            ->assertSessionHas('status', 'Listo. Te escribiremos a luis@example.com cuando vuelva a haber stock.');
        // Pedirlo dos veces no duplica el aviso.
        $this->post('/avisos-de-stock', ['variant_id' => $variant->id, 'alert_email' => 'luis@example.com']);
        $this->assertSame(1, StockAlert::query()->count());

        $inventory = app(InventoryService::class);
        $inventory->adjust($variant, 3, 'purchase');

        Notification::assertSentTimes(BackInStock::class, 1);
        Notification::assertSentTo(new AnonymousNotifiable, BackInStock::class,
            fn ($notification, $channels, $notifiable) => $notifiable->routes['mail'] === 'luis@example.com');
        $this->assertNotNull(StockAlert::query()->sole()->notified_at);

        // Más reabastecimientos no vuelven a escribirle.
        $inventory->adjust($variant, 2, 'purchase');
        Notification::assertSentTimes(BackInStock::class, 1);
    }

    public function test_stock_alert_rejects_bots_and_products_in_stock(): void
    {
        $variant = $this->shirt->variants()->first();

        $this->post('/avisos-de-stock', ['variant_id' => $variant->id, 'alert_email' => 'a@example.com', 'website' => 'spam'])
            ->assertSessionHasErrors('alert_email');

        app(InventoryService::class)->adjust($variant, 1, 'purchase');
        $this->post('/avisos-de-stock', ['variant_id' => $variant->id, 'alert_email' => 'a@example.com'])
            ->assertSessionHas('status', '¡Ese producto ya tiene stock! Puedes agregarlo al carrito.');
        $this->assertSame(0, StockAlert::query()->count());
    }

    public function test_signed_in_customers_see_and_remove_their_alerts(): void
    {
        $variant = $this->shirt->variants()->first();
        $this->actingAs($this->customer)->post('/avisos-de-stock', ['variant_id' => $variant->id]);
        $alert = StockAlert::query()->sole();
        $this->assertSame($this->customer->email, $alert->email);

        $this->actingAs($this->customer)->get('/cuenta')->assertSee('Avisos de stock')->assertSee('Esperando stock');

        $other = User::factory()->create();
        $this->actingAs($other)->delete('/cuenta/avisos/'.$alert->id)->assertNotFound();
        $this->actingAs($this->customer)->delete('/cuenta/avisos/'.$alert->id)->assertSessionHas('status', 'Aviso eliminado.');
        $this->assertNull($alert->fresh());
    }

    public function test_account_editing_is_hidden_until_needed(): void
    {
        $page = $this->actingAs($this->customer)->get('/cuenta')->assertOk()
            ->assertSee('Hola, Ana')->assertSee('Editar mis datos')->assertSee('AP');
        $this->assertStringContainsString('class="collapse" id="account-edit"', $page->getContent());

        // Si hubo un error al cambiar la contraseña, el formulario se abre solo.
        $this->actingAs($this->customer)->from('/cuenta')
            ->put('/user/password', ['current_password' => 'incorrecta', 'password' => 'Nueva-clave-123', 'password_confirmation' => 'Nueva-clave-123']);
        $page = $this->actingAs($this->customer)->get('/cuenta');
        $this->assertStringContainsString('class="collapse show" id="account-edit"', $page->getContent());
    }

    public function test_customers_upload_and_remove_a_profile_photo(): void
    {
        Storage::fake('public');

        $this->actingAs($this->customer)->post('/cuenta/foto', ['avatar' => UploadedFile::fake()->image('yo.jpg', 1200, 900)])
            ->assertRedirect('/cuenta');
        $path = $this->customer->fresh()->avatar_path;
        $this->assertStringStartsWith('avatars/', $path);
        Storage::disk('public')->assertExists($path);

        $this->actingAs($this->customer)->delete('/cuenta/foto');
        $this->assertNull($this->customer->fresh()->avatar_path);
        Storage::disk('public')->assertMissing($path);
    }

    public function test_whatsapp_buttons_appear_only_when_a_number_is_set(): void
    {
        $url = '/producto/'.$this->shirt->slug;
        $this->get($url)->assertDontSee('wa.me');

        app(Settings::class)->set('contact.whatsapp', '+505 8888 1234');
        $this->get($url)->assertSee('https://wa.me/50588881234?text=', false)->assertSee('Preguntar por WhatsApp');

        $order = Order::query()->create([
            'reference' => 'PED-WA1234', 'user_id' => $this->customer->id, 'status' => 'pending',
            'name' => 'Ana Pérez', 'email' => $this->customer->email, 'phone' => '8888', 'locale' => 'es', 'country_code' => 'NI',
            'currency_code' => 'USD', 'exchange_rate' => 1, 'shipping_method' => 'pickup', 'shipping_label' => 'Retiro',
            'subtotal' => 20, 'shipping_cost' => 0, 'tax_rate' => 0, 'tax_amount' => 0, 'tax_included' => false, 'total' => 20,
            'weight_grams' => 0, 'payment_status' => 'pending',
        ]);
        $this->actingAs($this->customer)->get('/cuenta/pedidos/'.$order->reference)
            ->assertSee('Consultar mi pedido por WhatsApp')->assertSee(rawurlencode($order->reference), false);
    }
}
