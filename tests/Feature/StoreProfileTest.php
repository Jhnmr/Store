<?php

namespace Tests\Feature;

use App\Models\Country;
use App\Models\Page;
use App\Models\User;
use App\Services\StoreProfile;
use App\Support\Permissions;
use App\Support\Settings;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class StoreProfileTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->withoutVite();
        Storage::fake('public');
    }

    private function pngBase64(): string
    {
        $image = imagecreatetruecolor(20, 20);
        ob_start();
        imagepng($image);

        return base64_encode((string) ob_get_clean());
    }

    public function test_export_contains_identity_but_never_payment_data(): void
    {
        $settings = app(Settings::class);
        $settings->setMany([
            'name' => 'Zapatería Rosa', 'business_type' => 'retail', 'theme.primary_color' => '#aa3366',
            'payments.bank_transfer.instructions' => ['es' => 'Cuenta 123-456'], 'payments.bank_transfer.enabled' => true,
        ]);
        Storage::disk('public')->put('branding/logo.png', base64_decode($this->pngBase64()));
        $settings->set('theme.logo', 'storage/branding/logo.png');

        $profile = app(StoreProfile::class)->export();
        $json = json_encode($profile);

        $this->assertSame('store-profile', $profile['format']);
        $this->assertSame('Zapatería Rosa', $profile['settings']['name']);
        $this->assertSame('#aa3366', $profile['settings']['theme.primary_color']);
        $this->assertArrayHasKey('logo', $profile['assets']);
        $this->assertStringNotContainsString('123-456', $json);
        $this->assertEmpty(array_filter(array_keys($profile['settings']), fn ($key) => str_starts_with($key, 'payments.')));
        $this->assertContains('NI', array_column($profile['countries'], 'code'));
        $this->assertContains('terminos', array_column($profile['pages'], 'slug'));
    }

    public function test_import_clones_a_store_and_validates_every_value(): void
    {
        $profile = [
            'format' => 'store-profile', 'version' => 1,
            'settings' => [
                'name' => 'Servicios Pérez', 'business_type' => 'services',
                'theme.primary_color' => 'red;}</style><script>alert(1)</script>', // inválido: se ignora
                'theme.secondary_color' => '#123456',
                'base_currency' => 'EUR', // nunca se importa
                'payments.paypal.enabled' => true, // nunca se importa
                '../../.env' => 'x', // clave inválida
            ],
            'assets' => ['logo' => $this->pngBase64()],
            'currencies' => [['code' => 'HNL', 'name' => 'Lempira', 'symbol' => 'L', 'decimals' => 2, 'rate' => 24.7, 'auto_update' => true]],
            'languages' => [['code' => 'tl', 'name' => 'Tagalo', 'native_name' => 'Tagalog']], // sin archivo de traducción: se ignora
            'countries' => [['code' => 'HN', 'name' => ['es' => 'Honduras'], 'currency' => 'HNL', 'timezone' => 'America/Tegucigalpa', 'tax_rate' => 15]],
            'pages' => [['slug' => 'nosotros', 'title' => ['es' => 'Nosotros'], 'body' => ['es' => 'Somos albañiles.'], 'published' => true]],
        ];

        $result = app(StoreProfile::class)->import($profile);
        $settings = app(Settings::class);

        $this->assertSame('Servicios Pérez', $settings->get('name'));
        $this->assertSame('services', $settings->get('business_type'));
        $this->assertSame('#123456', $settings->get('theme.secondary_color'));
        $this->assertNotSame('red;}</style><script>alert(1)</script>', $settings->get('theme.primary_color'));
        $this->assertSame('USD', strtoupper((string) $settings->get('base_currency', 'USD')));
        $this->assertNull($settings->get('payments.paypal.enabled'));
        $this->assertNull($settings->get('../../.env'));
        $this->assertStringStartsWith('storage/branding/', $settings->get('theme.logo'));
        Storage::disk('public')->assertExists(substr($settings->get('theme.logo'), 8));
        $this->assertSame(0, $result['languages']);
        $this->assertSame('HNL', Country::query()->where('code', 'HN')->sole()->currency->code);
        $this->assertTrue(Page::query()->where('slug', 'nosotros')->exists());
    }

    public function test_import_rejects_wrong_files_without_changing_anything(): void
    {
        $settings = app(Settings::class);
        $settings->set('name', 'Original');

        foreach ([['format' => 'otra-cosa'], ['format' => 'store-profile', 'version' => 99]] as $bad) {
            try {
                app(StoreProfile::class)->import($bad);
                $this->fail('Debió rechazar el archivo.');
            } catch (\InvalidArgumentException) {
            }
        }

        try {
            app(StoreProfile::class)->import(['format' => 'store-profile', 'version' => 1, 'settings' => ['name' => 'Cambiado'], 'assets' => ['logo' => base64_encode('<?php echo 1;')]]);
            $this->fail('Debió rechazar el logo.');
        } catch (\InvalidArgumentException) {
        }
        $this->assertSame('Original', $settings->get('name'));
    }

    public function test_admin_downloads_and_uploads_profile(): void
    {
        $this->actingAs(User::factory()->withRole(Permissions::ROLE_ADMIN)->create());
        app(Settings::class)->set('name', 'Tienda Uno');

        $response = $this->get('/admin/perfil/exportar')->assertOk();
        $this->assertStringContainsString('perfil-tienda-uno-', $response->headers->get('Content-Disposition'));
        $json = $response->getContent();

        app(Settings::class)->set('name', 'Tienda Dos');
        $file = UploadedFile::fake()->createWithContent('perfil.json', $json);
        $this->post('/admin/perfil/importar', ['profile' => $file])->assertSessionHasNoErrors();
        $this->assertSame('Tienda Uno', app(Settings::class)->get('name'));

        $this->post('/admin/perfil/importar', ['profile' => UploadedFile::fake()->createWithContent('x.json', 'no es json')])
            ->assertSessionHasErrors('profile');

        $this->actingAs(User::factory()->withRole(Permissions::ROLE_EDITOR)->create());
        $this->get('/admin/perfil/exportar')->assertForbidden();
    }

    public function test_commands_export_and_import(): void
    {
        $file = sys_get_temp_dir().'/perfil-'.uniqid().'.json';
        app(Settings::class)->set('name', 'Desde comando');

        $this->artisan('store:export-profile', ['file' => $file])->assertSuccessful();
        app(Settings::class)->set('name', 'Otro');
        $this->artisan('store:import-profile', ['file' => $file, '--force' => true])->assertSuccessful();
        unlink($file);

        $this->assertSame('Desde comando', app(Settings::class)->get('name'));
    }
}
