<?php

namespace Tests\Feature;

use App\Models\Revision;
use App\Models\Setting;
use App\Models\User;
use App\Support\Permissions;
use App\Support\Settings;
use App\Support\StoreLayout;
use App\Support\StoreTemplates;
use App\Support\Theme;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Etapa 9: plantillas de tienda con vista previa, aplicar con un clic y deshacer. */
class TemplatesTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->withoutVite();
        $this->admin = User::factory()->withRole(Permissions::ROLE_ADMIN)->create();
    }

    public function test_every_template_passes_the_same_checks_as_the_editor_and_the_design_page(): void
    {
        foreach (StoreTemplates::TEMPLATES as $key => $template) {
            $values = StoreTemplates::values($key);
            $this->assertEquals($values['layout.home'], StoreLayout::sanitize('home', $values['layout.home'], ['es', 'en']), $key);
            foreach (['primary_color', 'secondary_color', 'background_color', 'text_color'] as $color) {
                $this->assertNotNull(Theme::color($values['theme.'.$color]), $key.' '.$color);
            }
            $this->assertNotNull(Theme::length($values['theme.border_radius']), $key);
            $this->assertNotNull(Theme::font($values['theme.font_family']), $key);
        }
    }

    public function test_the_templates_page_lists_them_all(): void
    {
        $this->actingAs($this->admin)->get(route('admin.templates.index'))->assertOk()
            ->assertSee('Moda y ropa')->assertSee('Natural y belleza')
            ->assertSee(route('home', ['plantilla' => 'comida']), false)
            ->assertSee(route('admin.templates.apply', 'servicios'), false);

        $editor = User::factory()->withRole(Permissions::ROLE_EDITOR)->create();
        $this->actingAs($editor)->get(route('admin.templates.index'))->assertForbidden();
        $this->post(route('admin.templates.apply', 'moda'))->assertForbidden();
    }

    public function test_preview_only_shows_to_whoever_can_change_the_store_and_saves_nothing(): void
    {
        $this->get('/?plantilla=moda')->assertOk()->assertDontSee('Nueva colección')->assertDontSee('#b08d57');

        $customer = User::factory()->withRole(Permissions::ROLE_CUSTOMER)->create();
        $this->actingAs($customer)->get('/?plantilla=moda')->assertOk()->assertDontSee('Nueva colección');

        $this->actingAs($this->admin)->get('/?plantilla=moda')->assertOk()
            ->assertSee('Nueva colección')->assertSee('#b08d57')
            ->assertSee('Vista previa de la plantilla «Moda y ropa»', false)
            ->assertHeader('Cache-Control', 'no-store, private');

        // Lo de la vista previa no queda guardado ni se cuela en la siguiente visita.
        $this->assertFalse(Setting::query()->where('key', 'theme.primary_color')->exists());
        $this->get('/')->assertOk()->assertDontSee('Nueva colección');
        $this->get('/?plantilla=no-existe')->assertOk()->assertDontSee('Vista previa de la plantilla');
    }

    public function test_applying_a_template_changes_the_style_and_can_be_undone(): void
    {
        $this->actingAs($this->admin);
        $before = app(Settings::class)->get('layout.home');

        $this->post(route('admin.templates.apply', 'comida'))
            ->assertRedirect(route('admin.templates.index'))->assertSessionHas('undo');
        app()->forgetScopedInstances();
        $settings = app(Settings::class);
        $this->assertSame('#c0392b', $settings->get('theme.primary_color'));
        $this->assertSame('1rem', $settings->get('theme.border_radius'));
        $this->assertSame(StoreTemplates::TEMPLATES['comida']['home'], $settings->get('layout.home'));

        $this->get('/')->assertOk()->assertSee('Pide en línea')->assertSee('Lo más pedido');
        $this->get(route('admin.templates.index'))->assertSee('En uso');
        $this->assertDatabaseHas('activity_logs', ['action' => 'template.applied']);

        // Deshacer: vuelve todo a como estaba (los colores, a los de fábrica).
        $revision = Revision::query()->where('area', 'template')->sole();
        $this->post(route('admin.history.restore', $revision))->assertRedirect(route('admin.templates.index'));
        app()->forgetScopedInstances();
        $settings = app(Settings::class);
        $this->assertSame(config('store.theme.primary_color'), $settings->get('theme.primary_color'));
        $this->assertSame($before, $settings->get('layout.home'));
        $this->get('/')->assertDontSee('Pide en línea');
    }

    public function test_an_open_draft_gets_the_template_home_but_keeps_its_menu(): void
    {
        $this->actingAs($this->admin);
        $menu = [['type' => 'link', 'visible' => true, 'data' => ['label' => ['es' => 'Blog'], 'url' => 'https://blog.example.com']]];
        app(Settings::class)->set('layout.draft', ['home' => [], 'menu' => $menu, 'footer' => []]);

        $this->post(route('admin.templates.apply', 'tecnologia'))->assertRedirect();
        app()->forgetScopedInstances();
        $draft = app(Settings::class)->get('layout.draft');
        $this->assertSame(StoreTemplates::TEMPLATES['tecnologia']['home'], $draft['home']);
        $this->assertSame($menu, $draft['menu']);
    }

    public function test_unknown_templates_are_not_found(): void
    {
        $this->actingAs($this->admin)->post(route('admin.templates.apply', 'no-existe'))->assertNotFound();
        $this->assertSame(0, Revision::query()->where('area', 'template')->count());
    }
}
