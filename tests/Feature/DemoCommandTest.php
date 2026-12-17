<?php

namespace Tests\Feature;

use App\Console\Commands\LoadDemo;
use App\Models\Order;
use App\Models\User;
use App\Support\Permissions;
use App\Support\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DemoCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_refuses_to_run_outside_local(): void
    {
        $this->app['env'] = 'production';

        $this->artisan('store:demo')->assertFailed();
        $this->assertSame(0, User::query()->count());
    }

    public function test_public_demo_runs_outside_local_and_brands_the_store(): void
    {
        $this->app['env'] = 'production';
        config(['store.demo.public' => true]);

        $this->artisan('store:demo', ['--sin-pedidos' => true])->assertSuccessful();

        $this->assertSame('Nativa', app(Settings::class)->get('name'));
        $this->assertSame(count(LoadDemo::USERS), User::query()->count());
    }

    private string $storage;

    protected function setUp(): void
    {
        parent::setUp();
        // Carpeta temporal para no tocar el archivo real de usuarios de prueba.
        $this->storage = sys_get_temp_dir().'/demo-'.uniqid();
        File::ensureDirectoryExists($this->storage.'/app/private');
        $this->app->useStoragePath($this->storage);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->storage);
        parent::tearDown();
    }

    public function test_creates_users_with_random_passwords_and_demo_orders(): void
    {
        $this->artisan('store:demo')->assertSuccessful();

        foreach (LoadDemo::USERS as $role => [, $email]) {
            $user = User::query()->where('email', $email)->firstOrFail();
            $this->assertTrue($user->hasRole($role));
            $this->assertNotNull($user->email_verified_at);
            $this->assertFalse(Hash::check('password', $user->password));
        }

        $this->assertGreaterThan(0, Order::query()->count());
        $hash = User::query()->where('email', 'admin@tienda.test')->value('password');

        // La contraseña se conserva entre ejecuciones...
        $this->artisan('store:demo')->assertSuccessful();
        $this->assertSame($hash, User::query()->where('email', 'admin@tienda.test')->value('password'));
        $this->assertSame(4, User::query()->count());

        // ...y cambia solo si se pide.
        $this->artisan('store:demo', ['--nuevas-contrasenas' => true])->assertSuccessful();
        $this->assertNotSame($hash, User::query()->where('email', 'admin@tienda.test')->value('password'));
    }

    public function test_saved_password_matches_the_user(): void
    {
        $this->artisan('store:demo', ['--sin-pedidos' => true])->assertSuccessful();

        $line = collect(file(storage_path(LoadDemo::CREDENTIALS_FILE)))->first(fn ($l) => str_contains($l, 'admin@tienda.test'));
        $password = preg_split('/\s{2,}/', trim($line))[2];
        $this->assertTrue(Hash::check($password, User::query()->where('email', 'admin@tienda.test')->value('password')));
    }

    public function test_admin_and_customer_emails_come_from_the_env(): void
    {
        config(['store.demo.admin_email' => 'Duena@Ejemplo.com', 'store.demo.customer_email' => 'comprador@ejemplo.com']);

        $this->artisan('store:demo')->assertSuccessful();

        $this->assertTrue(User::query()->where('email', 'duena@ejemplo.com')->firstOrFail()->hasRole(Permissions::ROLE_ADMIN));
        $customer = User::query()->where('email', 'comprador@ejemplo.com')->firstOrFail();
        $this->assertTrue($customer->hasRole(Permissions::ROLE_CUSTOMER));
        $this->assertTrue(Order::query()->where('user_id', $customer->id)->exists());
        $this->assertFalse(User::query()->where('email', 'admin@tienda.test')->exists());
        $this->assertTrue(User::query()->where('email', 'empleado@tienda.test')->exists());
    }

    public function test_invalid_env_email_falls_back_to_default(): void
    {
        config(['store.demo.admin_email' => 'no-es-correo']);

        $this->assertSame('admin@tienda.test', LoadDemo::users()[Permissions::ROLE_ADMIN][1]);
    }
}
