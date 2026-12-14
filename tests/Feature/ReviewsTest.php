<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
use App\Models\ProductReview;
use App\Models\User;
use App\Notifications\StaffAlert;
use App\Support\Permissions;
use App\Support\Settings;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class ReviewsTest extends TestCase
{
    use RefreshDatabase;

    private Product $shirt;

    private User $buyer;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->withoutVite();
        Notification::fake();
        app(Settings::class)->set('contact.email', 'tienda@example.com');

        $this->shirt = Product::factory()->withStock(5)->create(['name' => ['es' => 'Camisa'], 'price' => 20]);
        $this->buyer = User::factory()->create(['name' => 'María José López']);
    }

    private function purchase(User $user, string $status = 'delivered'): void
    {
        $order = Order::query()->create([
            'reference' => 'PED-'.strtoupper(substr(md5((string) microtime(true)), 0, 6)), 'user_id' => $user->id, 'status' => $status,
            'name' => $user->name, 'email' => $user->email, 'phone' => '8888', 'locale' => 'es', 'country_code' => 'NI',
            'currency_code' => 'USD', 'exchange_rate' => 1, 'shipping_method' => 'pickup', 'shipping_label' => 'Retiro',
            'subtotal' => 20, 'shipping_cost' => 0, 'tax_rate' => 0, 'tax_amount' => 0, 'tax_included' => false, 'total' => 20,
            'weight_grams' => 0, 'payment_status' => 'paid',
        ]);
        $order->items()->create([
            'product_id' => $this->shirt->id, 'product_variant_id' => $this->shirt->variants()->first()->id,
            'name' => 'Camisa', 'unit_price' => 20, 'quantity' => 1, 'line_total' => 20, 'weight_grams' => 0,
        ]);
    }

    private function url(): string
    {
        return '/producto/'.$this->shirt->slug;
    }

    public function test_only_buyers_with_paid_orders_can_review(): void
    {
        $this->get($this->url())->assertOk()->assertSee('para opinar si compraste');

        $this->actingAs($this->buyer);
        $this->get($this->url())->assertDontSee('Escribe tu opinión');
        $this->post($this->url().'/opiniones', ['rating' => 5, 'body' => 'Muy buena calidad.'])->assertSessionHasErrors('review', null, 'review');

        $this->purchase($this->buyer, 'pending'); // sin pagar no cuenta
        $this->post($this->url().'/opiniones', ['rating' => 5, 'body' => 'Muy buena calidad.'])->assertSessionHasErrors('review', null, 'review');

        $this->purchase($this->buyer);
        $this->get($this->url())->assertSee('Escribe tu opinión');
        $this->post($this->url().'/opiniones', ['rating' => 9, 'body' => 'corto'])->assertSessionHasErrors(['rating', 'body'], null, 'review');
        $this->post($this->url().'/opiniones', ['rating' => 4, 'title' => 'Bonita', 'body' => 'Muy buena calidad, la recomiendo.'])
            ->assertSessionHasNoErrors();

        $review = ProductReview::query()->sole();
        $this->assertSame('pending', $review->status);
        $this->assertTrue($review->verified_purchase);
        Notification::assertSentOnDemand(StaffAlert::class);
    }

    public function test_reviews_show_only_after_approval_and_editing_resets_moderation(): void
    {
        $this->purchase($this->buyer);
        $this->actingAs($this->buyer)->post($this->url().'/opiniones', ['rating' => 4, 'body' => 'Muy buena calidad, la recomiendo.']);
        $review = ProductReview::query()->sole();

        $this->post('/logout');
        $this->get($this->url())->assertDontSee('Muy buena calidad');

        $this->actingAs(User::factory()->withRole(Permissions::ROLE_EDITOR)->create());
        $this->get('/admin/resenas?estado=pending')->assertOk()->assertSee('Muy buena calidad');
        $this->put('/admin/resenas/'.$review->id, ['status' => 'approved'])->assertSessionHasNoErrors();
        $this->post('/logout');

        // Se publica con nombre e inicial del apellido.
        $this->get($this->url())->assertSee('Muy buena calidad')->assertSee('María J.')->assertDontSee('López')->assertSee('4.0 de 5');

        $this->actingAs($this->buyer)->post($this->url().'/opiniones', ['rating' => 2, 'body' => 'Se desgastó rápido al lavarla.']);
        $this->assertSame(1, ProductReview::query()->count());
        $this->assertSame('pending', $review->fresh()->status);
        $this->post('/logout');
        $this->get($this->url())->assertDontSee('Se desgastó');
    }

    public function test_reviews_can_be_turned_off_or_opened_to_all_customers(): void
    {
        app(Settings::class)->set('reviews.require_purchase', false);
        $this->actingAs($this->buyer)->get($this->url())->assertSee('Escribe tu opinión');

        app(Settings::class)->set('reviews.enabled', false);
        $this->get($this->url())->assertDontSee('Opiniones')->assertDontSee('Escribe tu opinión');
        $this->post($this->url().'/opiniones', ['rating' => 5, 'body' => 'Muy buena calidad.'])->assertSessionHasErrors('review', null, 'review');
    }

    public function test_staff_without_content_permission_cannot_moderate(): void
    {
        $this->purchase($this->buyer);
        $this->actingAs($this->buyer)->post($this->url().'/opiniones', ['rating' => 4, 'body' => 'Muy buena calidad, la recomiendo.']);
        $review = ProductReview::query()->sole();

        $this->actingAs(User::factory()->withRole(Permissions::ROLE_EMPLOYEE)->create());
        $this->get('/admin/resenas')->assertForbidden();
        $this->put('/admin/resenas/'.$review->id, ['status' => 'approved'])->assertForbidden();

        $this->actingAs(User::factory()->withRole(Permissions::ROLE_ADMIN)->create());
        $this->delete('/admin/resenas/'.$review->id)->assertRedirect();
        $this->assertSame(0, ProductReview::query()->count());
    }
}
