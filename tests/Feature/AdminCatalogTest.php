<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\InventoryMovement;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use App\Services\Catalog\InsufficientStockException;
use App\Services\Catalog\InventoryService;
use App\Services\Catalog\VariantSynchronizer;
use App\Support\Permissions;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminCatalogTest extends TestCase
{
    use RefreshDatabase;

    private User $employee;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->withoutVite();
        Storage::fake('public');
        $this->employee = User::factory()->withRole(Permissions::ROLE_EMPLOYEE)->create();
    }

    /** @return array<string, mixed> */
    private function productData(Category $category, array $overrides = []): array
    {
        return array_replace([
            'type' => 'physical',
            'category_id' => $category->id,
            'name' => ['es' => 'Tenis urbanos', 'en' => 'Urban sneakers'],
            'price' => '49.99',
            'active' => '1',
            'track_inventory' => '1',
            'options' => [
                ['name' => 'Color | Color', 'values' => "Negro | Black\nBlanco | White"],
                ['name' => 'Talla | Size', 'values' => "40\n41\n42"],
                ['name' => '', 'values' => ''],
            ],
        ], $overrides);
    }

    public function test_employee_can_open_catalog_sections_but_editor_cannot(): void
    {
        $product = Product::factory()->create();
        $this->actingAs($this->employee);
        foreach (['/admin/productos', '/admin/productos/create', '/admin/productos/'.$product->slug.'/edit',
            '/admin/categorias', '/admin/categorias/create', '/admin/inventario',
            '/admin/inventario/'.$product->variants()->first()->id] as $url) {
            $this->get($url)->assertOk();
        }

        $editor = User::factory()->withRole(Permissions::ROLE_EDITOR)->create();
        $this->actingAs($editor)->get('/admin/productos')->assertForbidden();
        $this->actingAs($editor)->get('/admin/inventario')->assertForbidden();
    }

    public function test_category_tree_and_cycle_protection(): void
    {
        $this->actingAs($this->employee);

        $this->post('/admin/categorias', ['name' => ['es' => 'Calzado', 'en' => 'Footwear'], 'active' => '1'])->assertRedirect('/admin/categorias');
        $parent = Category::query()->where('slug', 'calzado')->firstOrFail();

        $this->post('/admin/categorias', ['name' => ['es' => 'Tenis'], 'parent_id' => $parent->id, 'active' => '1']);
        $child = Category::query()->where('slug', 'tenis')->firstOrFail();
        $this->assertSame($parent->id, $child->parent_id);

        // Una categoría no puede quedar dentro de su propia subcategoría.
        $this->put('/admin/categorias/'.$parent->slug, ['name' => ['es' => 'Calzado'], 'parent_id' => $child->id])
            ->assertSessionHasErrors('parent_id');
    }

    public function test_category_with_products_cannot_be_deleted(): void
    {
        $product = Product::factory()->create();
        $this->actingAs($this->employee)
            ->delete('/admin/categorias/'.$product->category->slug)
            ->assertSessionHasErrors('category');
        $this->assertModelExists($product->category);

        $empty = Category::factory()->create();
        $this->delete('/admin/categorias/'.$empty->slug)->assertRedirect('/admin/categorias');
        $this->assertModelMissing($empty);
    }

    public function test_product_is_created_with_variants_images_and_initial_stock(): void
    {
        $category = Category::factory()->create();

        $this->actingAs($this->employee)->post('/admin/productos', $this->productData($category, [
            'initial_stock' => '5',
            'images' => [UploadedFile::fake()->image('a.jpg', 2400, 1800), UploadedFile::fake()->image('b.png', 300, 300)],
        ]))->assertRedirect();

        $product = Product::query()->where('slug', 'tenis-urbanos')->firstOrFail();
        $this->assertSame('Urban sneakers', $product->translate('name', 'en'));
        $this->assertCount(6, $product->variants);
        $this->assertSame(30, $product->totalStock());
        $this->assertSame(6, InventoryMovement::query()->where('reason', 'initial')->count());
        $this->assertSame(['Black / 40'], [$product->variants->first()->label('en')]);

        $this->assertCount(2, $product->images);
        foreach ($product->images as $image) {
            $this->assertStringEndsWith('.webp', $image->path);
            Storage::disk('public')->assertExists($image->path);
        }
        // La imagen grande se reduce a 1600 px como máximo.
        [$width] = getimagesizefromstring(Storage::disk('public')->get($product->images->first()->path));
        $this->assertSame(1600, $width);
    }

    public function test_changing_options_keeps_stock_of_surviving_variants(): void
    {
        $category = Category::factory()->create();
        $this->actingAs($this->employee)->post('/admin/productos', $this->productData($category, ['initial_stock' => '4']));
        $product = Product::query()->where('slug', 'tenis-urbanos')->firstOrFail();

        // Se quita el color blanco y se agrega la talla 43.
        $this->put('/admin/productos/'.$product->slug, $this->productData($category, [
            'options' => [
                ['name' => 'Color | Color', 'values' => 'Negro | Black'],
                ['name' => 'Talla | Size', 'values' => "40\n41\n42\n43"],
            ],
        ]))->assertRedirect();

        $product->refresh()->load('variants.optionValues');
        $active = $product->variants->where('active', true);
        $this->assertCount(4, $active);
        $this->assertSame(['Negro / 40', 'Negro / 41', 'Negro / 42', 'Negro / 43'], $active->map->label('es')->values()->all());
        $this->assertSame([4, 4, 4, 0], $active->pluck('stock')->values()->all());

        // Las combinaciones blancas tenían historial: quedan retiradas, no borradas.
        $this->assertSame(3, $product->variants->where('active', false)->count());
    }

    public function test_option_limits_are_validated(): void
    {
        $category = Category::factory()->create();
        $this->actingAs($this->employee);

        $this->post('/admin/productos', $this->productData($category, ['options' => [
            ['name' => 'A', 'values' => implode("\n", range(1, 11))],
            ['name' => 'B', 'values' => implode("\n", range(1, 10))],
        ]]))->assertSessionHasErrors('options');

        $this->post('/admin/productos', $this->productData($category, ['options' => [
            ['name' => 'Talla', 'values' => ''],
        ]]))->assertSessionHasErrors('options.0.name');

        $this->post('/admin/productos', $this->productData($category, ['options' => [
            ['name' => 'Talla', 'values' => 'S'],
            ['name' => 'talla', 'values' => 'M'],
        ]]))->assertSessionHasErrors('options.1.name');

        $this->assertSame(0, Product::query()->count());
    }

    public function test_services_never_track_inventory(): void
    {
        $category = Category::factory()->create();
        $this->actingAs($this->employee)->post('/admin/productos', $this->productData($category, [
            'type' => 'service', 'service_mode' => 'booking', 'duration_minutes' => '120', 'name' => ['es' => 'Repello de pared'], 'weight_grams' => '500', 'options' => [],
        ]));

        $service = Product::query()->where('slug', 'repello-de-pared')->firstOrFail();
        $this->assertFalse($service->track_inventory);
        $this->assertNull($service->weight_grams);
        $this->assertCount(1, $service->variants);
        $this->assertTrue($service->isAvailable());
        $this->assertSame(120, $service->duration_minutes);
        $this->assertTrue($service->acceptsBookings());
        $this->assertFalse($service->acceptsQuotes());
    }

    public function test_rejects_non_image_uploads_and_too_many_images(): void
    {
        $category = Category::factory()->create();
        $this->actingAs($this->employee);

        $this->post('/admin/productos', $this->productData($category, [
            'images' => [UploadedFile::fake()->create('script.php', 10, 'application/x-php')],
        ]))->assertSessionHasErrors('images.0');

        $this->post('/admin/productos', $this->productData($category, [
            'images' => array_map(fn ($i) => UploadedFile::fake()->image("{$i}.jpg", 10, 10), range(1, 9)),
        ]))->assertSessionHasErrors('images');
    }

    public function test_variant_sku_must_be_unique_across_products(): void
    {
        $other = Product::factory()->create();
        $other->variants()->update(['sku' => 'TEN-001']);
        $product = Product::factory()->create();
        $variant = $product->variants()->first();

        $this->actingAs($this->employee)
            ->put('/admin/productos/'.$product->slug.'/variantes', ['variants' => [$variant->id => ['sku' => 'TEN-001', 'active' => '1']]])
            ->assertSessionHasErrors("variants.{$variant->id}.sku");

        $this->put('/admin/productos/'.$product->slug.'/variantes', ['variants' => [$variant->id => ['sku' => 'TEN-002', 'price' => '55', 'active' => '1']]])
            ->assertSessionHasNoErrors();
        $this->assertSame('TEN-002', $variant->fresh()->sku);
        $this->assertSame('55.00', $variant->fresh()->effectivePrice());
    }

    public function test_variants_of_another_product_are_ignored(): void
    {
        $product = Product::factory()->create();
        $foreign = Product::factory()->create()->variants()->first();

        $this->actingAs($this->employee)->put('/admin/productos/'.$product->slug.'/variantes', [
            'variants' => [$foreign->id => ['sku' => 'HACK', 'active' => '1']],
        ]);

        $this->assertNull($foreign->fresh()->sku);
    }

    public function test_inventory_adjustments_are_logged_and_cannot_go_negative(): void
    {
        $variant = Product::factory()->create()->variants()->first();
        $this->actingAs($this->employee);

        $this->post('/admin/inventario/'.$variant->id, ['mode' => 'sumar', 'quantity' => 10, 'reason' => 'purchase'])->assertSessionHasNoErrors();
        $this->post('/admin/inventario/'.$variant->id, ['mode' => 'restar', 'quantity' => 3, 'reason' => 'damage', 'note' => 'Caja mojada']);
        $this->post('/admin/inventario/'.$variant->id, ['mode' => 'restar', 'quantity' => 50, 'reason' => 'damage'])->assertSessionHasErrors('quantity');
        $this->post('/admin/inventario/'.$variant->id, ['mode' => 'fijar', 'quantity' => 4, 'reason' => 'adjustment']);
        // "Venta" solo la registran los pedidos.
        $this->post('/admin/inventario/'.$variant->id, ['mode' => 'restar', 'quantity' => 1, 'reason' => 'sale'])->assertSessionHasErrors('reason');

        $this->assertSame(4, $variant->fresh()->stock);
        $this->assertSame([10, -3, -3], $variant->movements()->reorder('id')->pluck('quantity')->all());
        $this->assertSame([10, 7, 4], $variant->movements()->reorder('id')->pluck('stock_after')->all());
        $this->assertSame($this->employee->id, $variant->movements()->first()->user_id);
    }

    public function test_inventory_service_rejects_negative_stock(): void
    {
        $variant = Product::factory()->withStock(2)->create()->variants()->first();

        $this->expectException(InsufficientStockException::class);
        app(InventoryService::class)->adjust($variant, -3, 'sale');
    }

    public function test_removing_all_options_leaves_a_single_variant(): void
    {
        $product = Product::factory()->create();
        $sync = app(VariantSynchronizer::class);
        $sync->sync($product, [['name' => ['es' => 'Talla'], 'values' => [['es' => 'S'], ['es' => 'M']]]]);
        $this->assertSame(2, $product->variants()->count());

        $sync->sync($product, []);
        $this->assertSame([''], ProductVariant::query()->where('product_id', $product->id)->pluck('option_key')->all());
    }

    public function test_deleting_a_product_archives_it(): void
    {
        $product = Product::factory()->create();

        $this->actingAs($this->employee)->delete('/admin/productos/'.$product->slug)->assertRedirect('/admin/productos');

        $this->assertSoftDeleted($product);
        $this->get('/producto/'.$product->slug)->assertNotFound();
    }
}
