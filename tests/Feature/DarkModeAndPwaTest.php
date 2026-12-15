<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\Permissions;
use App\Support\Settings;
use App\Support\Theme;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Etapa 3: modo oscuro y app instalable. */
class DarkModeAndPwaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->withoutVite();
        Storage::fake('local');
    }

    public function test_dark_mode_keeps_the_store_colors_readable(): void
    {
        app(Settings::class)->setMany(['theme.primary_color' => '#0d6efd', 'theme.background_color' => '#fffdf5']);
        $css = app(Theme::class)->css();

        // El fondo propio solo aplica en modo claro; en oscuro se usa el de Bootstrap.
        $this->assertStringContainsString(':root:not([data-bs-theme=dark]){--bs-body-bg: #fffdf5;', $css);
        // En oscuro los enlaces usan el color principal aclarado.
        $this->assertStringContainsString('[data-bs-theme=dark]{--bs-link-color: #62a1fe;', $css);
        $this->assertSame('#62a1fe', Theme::mix('#0d6efd', '#ffffff', 0.35));
    }

    public function test_pages_offer_the_toggle_only_when_customers_may_choose(): void
    {
        $this->get('/')->assertOk()->assertSee('data-color-scheme="dark"', false)->assertSee('const forced = "auto"', false);

        app(Settings::class)->set('theme.color_scheme', 'light');
        $this->get('/')->assertOk()->assertDontSee('data-color-scheme="dark"', false)->assertSee('const forced = "light"', false);
    }

    public function test_admins_choose_the_dark_mode_setting(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole(Permissions::ROLE_ADMIN);
        $theme = app(Settings::class)->group('theme');

        $this->actingAs($admin)->put('/admin/diseno', [
            'primary_color' => '#0d6efd', 'secondary_color' => '#6c757d', 'background_color' => '#ffffff', 'text_color' => '#212529',
            'border_radius' => '0.5rem', 'font_family' => $theme['font_family'], 'color_scheme' => 'dark',
        ])->assertSessionHasNoErrors();

        $this->assertSame('dark', app(Theme::class)->scheme());

        $this->actingAs($admin)->put('/admin/diseno', ['color_scheme' => 'neon'] + $theme)->assertSessionHasErrors('color_scheme');
    }

    public function test_the_store_can_be_installed_as_an_app(): void
    {
        app(Settings::class)->setMany(['name' => 'Zapatería Luna', 'theme.primary_color' => '#aa2233']);

        $this->get('/')->assertSee('rel="manifest"', false);

        $manifest = $this->get('/manifest.webmanifest')->assertOk()->assertHeader('Content-Type', 'application/manifest+json')->json();
        $this->assertSame('Zapatería Luna', $manifest['name']);
        $this->assertSame('standalone', $manifest['display']);
        $this->assertSame('#aa2233', $manifest['theme_color']);
        $this->assertCount(4, $manifest['icons']);

        $icon = $this->get(parse_url($manifest['icons'][0]['src'], PHP_URL_PATH))->assertOk();
        [$width, $height] = getimagesize($icon->getFile()->getPathname());
        $this->assertSame([192, 192], [$width, $height]);

        $this->get('/app-icono/64.png')->assertNotFound();
    }

    public function test_service_worker_and_offline_page(): void
    {
        $this->get('/sw.js')->assertOk()
            ->assertHeader('Content-Type', 'application/javascript; charset=utf-8')
            ->assertHeader('Service-Worker-Allowed', '/')
            ->assertSee('const OFFLINE_URL = "\/sin-conexion"', false)
            ->assertDontSee('<html', false);

        $this->get('/sin-conexion')->assertOk()->assertSee('Estás sin conexión');
    }
}
