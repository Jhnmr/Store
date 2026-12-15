<?php

namespace Tests\Feature;

use App\Models\Page;
use App\Models\Product;
use App\Models\Revision;
use App\Models\Setting;
use App\Models\User;
use App\Services\History\RevisionRecorder;
use App\Support\Permissions;
use App\Support\Settings;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Etapa 7: historial de cambios y "volver a esta versión". */
class HistoryTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private array $theme = [
        'primary_color' => '#e91e63', 'secondary_color' => '#333333', 'background_color' => '#ffffff',
        'text_color' => '#111111', 'border_radius' => '0.25rem', 'font_family' => 'Georgia, serif',
    ];

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->withoutVite();
        $this->admin = User::factory()->withRole(Permissions::ROLE_ADMIN)->create(['name' => 'Daniela Admin']);
    }

    public function test_editing_a_page_keeps_the_previous_version_and_it_can_be_restored(): void
    {
        $page = Page::query()->create(['slug' => 'quienes-somos', 'title' => ['es' => 'Quiénes somos'], 'body' => ['es' => 'Texto viejo'], 'published' => true]);
        $this->actingAs($this->admin);

        $this->put(route('admin.pages.update', $page), ['slug' => 'quienes-somos', 'title' => ['es' => 'Nosotros'], 'body' => ['es' => 'Texto nuevo'], 'published' => '1'])
            ->assertRedirect()->assertSessionHas('undo');
        $revision = Revision::query()->sole();
        $this->assertSame('page', $revision->area);
        $this->assertSame(['es' => 'Texto viejo'], $revision->data['body']);

        // El aviso de "guardado" trae el botón Deshacer.
        $this->get(route('admin.pages.index'))->assertSee(route('admin.history.restore', $revision), false)->assertSee('Deshacer');

        $this->get(route('admin.pages.edit', $page))->assertSee(route('admin.history.index', ['area' => 'page', 'id' => $page->id]), false);
        $this->get(route('admin.history.index', ['area' => 'page', 'id' => $page->id]))->assertOk()
            ->assertSee('Daniela Admin')->assertSee('Texto viejo')->assertSee('Texto nuevo')->assertSee('Volver a esta versión');

        $this->post(route('admin.history.restore', $revision))->assertRedirect(route('admin.pages.edit', $page));
        $page->refresh();
        $this->assertSame('Texto viejo', $page->body['es']);
        $this->assertSame('Quiénes somos', $page->title['es']);

        // Volver también se guarda, así que se puede deshacer.
        $undo = Revision::query()->latest('id')->first();
        $this->assertSame($revision->id, $undo->restored_from_id);
        $this->assertSame(['es' => 'Texto nuevo'], $undo->data['body']);
    }

    public function test_theme_changes_can_go_back_to_the_default_colors(): void
    {
        $this->actingAs($this->admin);
        $default = config('store.theme.primary_color');
        $this->assertFalse(Setting::query()->where('key', 'theme.primary_color')->exists());

        $this->put('/admin/diseno', $this->theme)->assertRedirect();
        $this->assertSame('#e91e63', app(Settings::class)->get('theme.primary_color'));
        $revision = Revision::query()->where('area', 'theme')->sole();
        $this->assertContains('theme.primary_color', $revision->removed);

        $this->get(route('admin.history.index', ['area' => 'theme']))->assertOk()->assertSee('Color principal')->assertSee('#e91e63');

        $this->post(route('admin.history.restore', $revision))->assertRedirect(route('admin.theme.edit'));
        app()->forgetScopedInstances();
        $this->assertFalse(Setting::query()->where('key', 'theme.primary_color')->exists());
        $this->assertSame($default, app(Settings::class)->get('theme.primary_color'));

        // Guardar sin cambiar nada no llena el historial.
        $count = Revision::query()->count();
        $this->put('/admin/diseno', $this->theme);
        $this->put('/admin/diseno', $this->theme);
        $this->assertSame($count + 1, Revision::query()->count());
    }

    public function test_history_follows_permissions(): void
    {
        $product = Product::factory()->create();
        $product->update(['price' => 99]);
        $revision = Revision::query()->where('area', 'product')->sole();

        $editor = User::factory()->withRole(Permissions::ROLE_EDITOR)->create();
        $this->actingAs($editor)->get(route('admin.history.index', ['area' => 'product', 'id' => $product->id]))->assertForbidden();
        $this->post(route('admin.history.restore', $revision))->assertForbidden();
        $this->get('/admin/historial/nada')->assertNotFound();

        $employee = User::factory()->withRole(Permissions::ROLE_EMPLOYEE)->create();
        $this->actingAs($employee)->get(route('admin.history.index', ['area' => 'product', 'id' => $product->id]))->assertOk();
        $this->get(route('admin.history.index', ['area' => 'theme']))->assertForbidden();
    }

    public function test_a_taken_slug_is_skipped_and_old_versions_are_pruned(): void
    {
        $product = Product::factory()->create(['slug' => 'camisa']);
        $product->update(['slug' => 'camisa-azul']);
        Product::factory()->create(['slug' => 'camisa']);
        $revision = Revision::query()->where('subject_id', $product->id)->sole();

        $this->actingAs($this->admin)->post(route('admin.history.restore', $revision))
            ->assertSessionHas('status', fn ($message) => str_contains($message, 'Dirección web'));
        $this->assertSame('camisa-azul', $product->fresh()->slug);

        for ($i = 1; $i <= RevisionRecorder::KEEP + 5; $i++) {
            app()->forgetScopedInstances();
            $product->update(['price' => $i]);
        }
        $this->assertSame(RevisionRecorder::KEEP, Revision::query()->where('area', 'product')->where('subject_id', $product->id)->count());
    }
}
