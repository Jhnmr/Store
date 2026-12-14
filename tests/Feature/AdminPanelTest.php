<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Country;
use App\Models\Currency;
use App\Models\Language;
use App\Models\User;
use App\Support\Permissions;
use App\Support\Settings;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdminPanelTest extends TestCase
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

    public function test_guests_and_customers_cannot_enter_the_panel(): void
    {
        $this->get('/admin')->assertRedirect('/login');

        $customer = User::factory()->withRole(Permissions::ROLE_CUSTOMER)->create();
        $this->actingAs($customer)->get('/admin')->assertForbidden();
    }

    public function test_admin_can_open_every_section(): void
    {
        $this->actingAs($this->admin);

        foreach ([
            '/admin', '/admin/ajustes', '/admin/diseno', '/admin/paises', '/admin/paises/create',
            '/admin/idiomas', '/admin/idiomas/create', '/admin/monedas', '/admin/monedas/create',
            '/admin/usuarios', '/admin/roles', '/admin/roles/create', '/admin/actividad',
            '/admin/paises/'.Country::first()->id.'/edit',
            '/admin/monedas/'.Currency::where('code', 'USD')->first()->id.'/edit',
            '/admin/usuarios/'.$this->admin->id.'/editar',
        ] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_editor_sees_only_content_and_localization_sections(): void
    {
        $editor = User::factory()->withRole(Permissions::ROLE_EDITOR)->create();
        $this->actingAs($editor);

        $this->get('/admin/idiomas')->assertOk();
        $this->get('/admin/paises')->assertOk();
        $this->get('/admin/ajustes')->assertForbidden();
        $this->get('/admin/usuarios')->assertForbidden();
        $this->get('/admin/monedas')->assertForbidden();
        $this->get('/admin')->assertOk()->assertDontSee('/admin/usuarios');
    }

    public function test_admin_updates_store_settings_and_change_is_logged(): void
    {
        $this->actingAs($this->admin)->put('/admin/ajustes', [
            'name' => 'Zapatería Central',
            'tagline' => 'Calzado para todos',
            'business_type' => 'retail',
            'contact' => ['email' => 'hola@example.com', 'whatsapp' => '+505 8888 8888'],
            'show_base_equivalent' => '1',
        ])->assertRedirect('/admin/ajustes');

        $this->assertSame('Zapatería Central', app(Settings::class)->get('name'));
        $log = ActivityLog::where('action', 'settings.updated')->firstOrFail();
        $this->assertSame('Zapatería Central', $log->properties['name']['new']);

        $this->get('/')->assertSee('Zapatería Central');
    }

    public function test_theme_rejects_invalid_colors_and_svg_logos(): void
    {
        Storage::fake('public');
        $this->actingAs($this->admin);

        $valid = [
            'primary_color' => '#e91e63', 'secondary_color' => '#333333', 'background_color' => '#ffffff',
            'text_color' => '#111111', 'border_radius' => '0.25rem', 'font_family' => 'Georgia, serif',
        ];

        $this->put('/admin/diseno', ['primary_color' => 'red;}</style>'] + $valid)->assertSessionHasErrors('primary_color');

        $this->put('/admin/diseno', $valid + [
            'logo' => UploadedFile::fake()->createWithContent('logo.svg', '<svg onload="alert(1)"></svg>'),
        ])->assertSessionHasErrors('logo');

        $this->put('/admin/diseno', $valid + ['logo' => UploadedFile::fake()->image('logo.png', 200, 60)])
            ->assertSessionHasNoErrors();

        $logo = app(Settings::class)->get('theme.logo');
        $this->assertStringStartsWith('storage/branding/', $logo);
        Storage::disk('public')->assertExists(substr($logo, strlen('storage/')));
        $this->assertSame('#e91e63', app(Settings::class)->get('theme.primary_color'));
    }

    public function test_admin_adds_a_country_and_makes_it_default(): void
    {
        $this->actingAs($this->admin)->post('/admin/paises', [
            'code' => 'hn',
            'name' => ['es' => 'Honduras', 'en' => 'Honduras'],
            'currency_id' => Currency::where('code', 'USD')->first()->id,
            'default_locale' => 'es',
            'timezone' => 'America/Tegucigalpa',
            'tax_name' => 'ISV',
            'tax_rate' => '15',
            'active' => '1',
            'is_default' => '1',
        ])->assertRedirect('/admin/paises');

        $this->assertTrue(Country::where('code', 'HN')->first()->is_default);
        $this->assertSame(1, Country::where('is_default', true)->count());
    }

    public function test_default_country_cannot_be_deactivated(): void
    {
        $ni = Country::where('code', 'NI')->firstOrFail();

        $this->actingAs($this->admin)->put("/admin/paises/{$ni->id}", [
            'code' => 'NI',
            'name' => ['es' => 'Nicaragua'],
            'currency_id' => $ni->currency_id,
            'default_locale' => 'es',
            'timezone' => 'America/Managua',
            'tax_name' => 'IVA',
            'tax_rate' => '0',
            'is_default' => '1',
        ])->assertSessionHasErrors('active');

        $this->assertTrue($ni->fresh()->active);
    }

    public function test_admin_adds_a_language(): void
    {
        $this->actingAs($this->admin)->post('/admin/idiomas', [
            'code' => 'fr', 'name' => 'Francés', 'native_name' => 'Français', 'active' => '1',
        ])->assertRedirect('/admin/idiomas');

        $this->assertTrue(Language::where('code', 'fr')->where('active', true)->exists());
    }

    public function test_manual_rate_from_panel_disables_auto_update(): void
    {
        $nio = Currency::where('code', 'NIO')->firstOrFail();

        $this->actingAs($this->admin)->put("/admin/monedas/{$nio->id}", [
            'code' => 'NIO', 'name' => $nio->name, 'symbol' => 'C$', 'decimals' => 2, 'rate' => '37.5',
        ])->assertRedirect('/admin/monedas');

        $nio->refresh();
        $this->assertSame('37.500000', $nio->rate);
        $this->assertFalse($nio->auto_update);
        $this->assertSame('manual', $nio->rate_source);
    }

    public function test_base_currency_rate_cannot_be_changed(): void
    {
        $usd = Currency::where('code', 'USD')->firstOrFail();

        $this->actingAs($this->admin)->put("/admin/monedas/{$usd->id}", [
            'name' => 'Dólar', 'symbol' => 'US$', 'decimals' => 2, 'rate' => '2',
        ])->assertSessionHasErrors('rate');

        $this->assertSame('1.000000', $usd->fresh()->rate);
    }

    public function test_admin_assigns_employee_role(): void
    {
        $user = User::factory()->withRole(Permissions::ROLE_CUSTOMER)->create();

        $this->actingAs($this->admin)->put("/admin/usuarios/{$user->id}", [
            'roles' => [Permissions::ROLE_EMPLOYEE], 'active' => '1',
        ])->assertRedirect('/admin/usuarios');

        $this->assertTrue($user->fresh()->hasRole(Permissions::ROLE_EMPLOYEE));
        $this->assertTrue(ActivityLog::where('action', 'user.updated')->exists());
    }

    public function test_last_admin_cannot_remove_own_admin_role_or_deactivate(): void
    {
        $this->actingAs($this->admin)->put("/admin/usuarios/{$this->admin->id}", [
            'roles' => [Permissions::ROLE_CUSTOMER], 'active' => '1',
        ])->assertSessionHasErrors('roles');

        $this->assertTrue($this->admin->fresh()->hasRole(Permissions::ROLE_ADMIN));
    }

    public function test_non_admin_user_manager_cannot_escalate_privileges(): void
    {
        $role = Role::findOrCreate('recursos humanos', 'web');
        $role->givePermissionTo([Permissions::ADMIN_ACCESS, Permissions::USERS_MANAGE]);
        $manager = User::factory()->withRole('recursos humanos')->create();
        $target = User::factory()->withRole(Permissions::ROLE_CUSTOMER)->create();

        $this->actingAs($manager);

        // No puede dar el rol de administrador...
        $this->put("/admin/usuarios/{$target->id}", ['roles' => [Permissions::ROLE_ADMIN], 'active' => '1'])
            ->assertSessionHasErrors('roles');

        // ...ni un rol con permisos que él no tiene (el editor gestiona países e idiomas).
        $this->put("/admin/usuarios/{$manager->id}", ['roles' => ['recursos humanos', Permissions::ROLE_EDITOR], 'active' => '1'])
            ->assertSessionHasErrors('roles');

        $this->assertFalse($target->fresh()->hasRole(Permissions::ROLE_ADMIN));
        $this->assertFalse($manager->fresh()->hasRole(Permissions::ROLE_EDITOR));
    }

    public function test_admin_creates_role_and_admin_role_is_not_editable(): void
    {
        $this->actingAs($this->admin)->post('/admin/roles', [
            'name' => 'Bodega',
            'permissions' => [Permissions::ADMIN_ACCESS, Permissions::CATALOG_MANAGE],
        ])->assertRedirect('/admin/roles');

        $this->assertTrue(Role::findByName('bodega')->hasPermissionTo(Permissions::CATALOG_MANAGE));

        $adminRole = Role::findByName(Permissions::ROLE_ADMIN);
        $this->get("/admin/roles/{$adminRole->id}/edit")->assertForbidden();
    }

    public function test_protected_and_in_use_roles_cannot_be_deleted(): void
    {
        $this->actingAs($this->admin);
        $customer = Role::findByName(Permissions::ROLE_CUSTOMER);

        $this->delete("/admin/roles/{$customer->id}")->assertSessionHasErrors('role');
        $this->assertTrue(Role::where('name', Permissions::ROLE_CUSTOMER)->exists());
    }
}
