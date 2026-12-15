<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Page;
use App\Models\Revision;
use App\Models\User;
use App\Support\Permissions;
use App\Support\Settings;
use App\Support\StoreLayout;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Etapa 8: editor visual del inicio, menú y pie, con borrador y vista previa. */
class LayoutEditorTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->withoutVite();
        Storage::fake('public');
        $this->admin = User::factory()->withRole(Permissions::ROLE_ADMIN)->create();
    }

    private function draft(array $overrides = []): array
    {
        return $overrides + [
            'home' => [
                ['type' => 'text', 'visible' => true, 'data' => ['title' => ['es' => 'Envíos gratis', 'en' => 'Free shipping'], 'body' => ['es' => 'En compras sobre 50 dólares.']]],
                ['type' => 'hero', 'visible' => true, 'data' => ['title' => ['es' => 'Bienvenidos']]],
                ['type' => 'products', 'visible' => false, 'data' => []],
            ],
            'menu' => [
                ['type' => 'link', 'visible' => true, 'data' => ['label' => ['es' => 'Blog'], 'url' => 'https://blog.example.com']],
                ['type' => 'catalog', 'visible' => true, 'data' => ['label' => ['es' => 'Productos']]],
            ],
            'footer' => [
                ['type' => 'note', 'visible' => true, 'data' => ['text' => ['es' => 'Hecho en Nicaragua']]],
                ['type' => 'help', 'visible' => true, 'data' => []],
            ],
        ];
    }

    public function test_new_store_looks_like_before(): void
    {
        $this->get('/')->assertOk()
            ->assertSeeInOrder(['Ver la tienda', 'Destacados'])
            ->assertSee(route('catalog.index'), false)
            ->assertSee(route('help.index'), false)
            ->assertSee(route('support.create'), false);
    }

    public function test_draft_is_only_visible_in_the_preview_until_published(): void
    {
        $this->actingAs($this->admin);
        $this->get(route('admin.editor.index'))->assertOk()->assertSee('editor-config', false);

        $this->putJson(route('admin.editor.draft'), $this->draft())->assertOk();

        // La tienda sigue igual; la vista previa del dueño muestra el borrador.
        $this->get('/')->assertDontSee('Envíos gratis');
        $this->get('/?vista-previa=1')->assertOk()
            ->assertSeeInOrder(['Blog', 'Productos', 'Envíos gratis', 'Bienvenidos', 'Hecho en Nicaragua'])
            ->assertDontSee('Destacados')
            ->assertSee('Vista previa del borrador');

        // Un cliente no puede ver el borrador aunque use el parámetro.
        auth()->logout();
        $this->get('/?vista-previa=1')->assertDontSee('Envíos gratis');

        $this->actingAs($this->admin)->post(route('admin.editor.publish'))->assertRedirect(route('admin.editor.index'));
        app()->forgetScopedInstances();
        auth()->logout();
        $this->get('/')->assertSeeInOrder(['Envíos gratis', 'Bienvenidos'])->assertSee('https://blog.example.com', false)->assertDontSee('Destacados');
        $this->assertNull(app(Settings::class)->get('layout.draft'));

        // Publicar deja la versión anterior en el historial.
        $revision = Revision::query()->where('area', 'layout')->sole();
        $this->assertContains('layout.home', $revision->removed);
        $this->actingAs($this->admin)->get(route('admin.history.index', ['area' => 'layout']))->assertOk()->assertSee('Bloques del inicio');
        $this->post(route('admin.history.restore', $revision));
        app()->forgetScopedInstances();
        $this->get('/')->assertSee('Destacados')->assertDontSee('Envíos gratis');
    }

    public function test_draft_is_sanitized(): void
    {
        $this->actingAs($this->admin);
        $response = $this->putJson(route('admin.editor.draft'), [
            'home' => [
                ['type' => 'script', 'data' => []],
                ['type' => 'text', 'visible' => 'false', 'data' => ['title' => ['es' => '<b>Hola</b>', 'xx' => 'no'], 'align' => 'arriba', 'evil' => 'x']],
                ['type' => 'banner', 'data' => ['image' => '../../.env', 'link' => 'javascript:alert(1)']],
                ['type' => 'categories', 'data' => ['limit' => 500]],
            ],
            'menu' => [
                ['type' => 'link', 'data' => ['label' => ['es' => 'X'], 'url' => '//evil.example.com']],
                ['type' => 'page', 'data' => ['page' => 'terminos']],
            ],
            'footer' => array_fill(0, 30, ['type' => 'help']),
        ])->assertOk();

        $layout = $response->json('layout');
        $this->assertSame(['text', 'banner', 'categories'], array_column($layout['home'], 'type'));
        $this->assertFalse($layout['home'][0]['visible']);
        $this->assertSame(['title' => ['es' => 'Hola']], $layout['home'][0]['data']);
        $this->assertSame([], $layout['home'][1]['data']);
        $this->assertSame(12, $layout['home'][2]['data']['limit']);
        $this->assertSame([], $layout['menu'][0]['data']['url'] ?? []);
        $this->assertCount(StoreLayout::MAX_BLOCKS, $layout['footer']);

        $this->assertTrue(StoreLayout::isSafeLink('/tienda?orden=precio'));
        $this->assertTrue(StoreLayout::isSafeLink('https://example.com/a'));
        $this->assertFalse(StoreLayout::isSafeLink('http://example.com'));
        $this->assertFalse(StoreLayout::isSafeLink('/\\evil.com'));
    }

    public function test_banner_images_upload_and_links_to_pages_and_categories(): void
    {
        $this->actingAs($this->admin);
        $path = $this->post(route('admin.editor.image'), ['image' => UploadedFile::fake()->image('banner.jpg', 3000, 1000)])
            ->assertOk()->json('path');
        $this->assertMatchesRegularExpression('#^banners/[A-Za-z0-9]{32}\.webp$#', $path);
        Storage::disk('public')->assertExists($path);

        $category = Category::factory()->create(['name' => ['es' => 'Zapatos'], 'slug' => 'zapatos']);
        $page = Page::query()->create(['slug' => 'nosotros', 'title' => ['es' => 'Nosotros'], 'body' => ['es' => 'x'], 'published' => true]);

        $this->putJson(route('admin.editor.draft'), $this->draft([
            'home' => [['type' => 'banner', 'visible' => true, 'data' => ['image' => $path, 'alt' => ['es' => 'Oferta'], 'link' => '/tienda']]],
            'menu' => [
                ['type' => 'category', 'visible' => true, 'data' => ['category' => 'zapatos']],
                ['type' => 'page', 'visible' => true, 'data' => ['page' => 'nosotros']],
                ['type' => 'page', 'visible' => true, 'data' => ['page' => 'no-existe']],
            ],
        ]))->assertOk();

        $this->get('/?vista-previa=1')->assertOk()
            ->assertSee(asset('storage/'.$path), false)
            ->assertSee('alt="Oferta"', false)
            ->assertSee(route('catalog.category', $category), false)
            ->assertSee(route('pages.show', $page), false);
    }

    public function test_only_settings_managers_use_the_editor(): void
    {
        $this->actingAs(User::factory()->withRole(Permissions::ROLE_EMPLOYEE)->create());
        $this->get(route('admin.editor.index'))->assertForbidden();
        $this->putJson(route('admin.editor.draft'), $this->draft())->assertForbidden();
        $this->post(route('admin.editor.publish'))->assertForbidden();
    }
}
