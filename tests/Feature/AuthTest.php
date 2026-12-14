<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\User;
use App\Support\Permissions;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->withoutVite();
    }

    public function test_login_and_register_pages_render(): void
    {
        $this->get('/login')->assertOk()->assertSee('Iniciar sesión');
        $this->get('/register')->assertOk()->assertSee('Crear cuenta');
        $this->get('/forgot-password')->assertOk();
    }

    public function test_customer_can_register_and_gets_customer_role_and_verification_email(): void
    {
        Notification::fake();

        $this->post('/register', [
            'name' => 'Ana Pérez',
            'email' => 'ana@example.com',
            'password' => 'claveSegura123',
            'password_confirmation' => 'claveSegura123',
        ])->assertRedirect();

        $user = User::where('email', 'ana@example.com')->firstOrFail();
        $this->assertTrue($user->hasRole(Permissions::ROLE_CUSTOMER));
        $this->assertSame('es', $user->locale);
        Notification::assertSentTo($user, VerifyEmail::class);
        $this->assertTrue(ActivityLog::where('action', 'auth.registered')->exists());
    }

    public function test_weak_passwords_are_rejected(): void
    {
        $this->post('/register', [
            'name' => 'Ana',
            'email' => 'ana@example.com',
            'password' => 'corta1',
            'password_confirmation' => 'corta1',
        ])->assertSessionHasErrors('password');

        $this->post('/register', [
            'name' => 'Ana',
            'email' => 'ana@example.com',
            'password' => 'sololetrasmuchas',
            'password_confirmation' => 'sololetrasmuchas',
        ])->assertSessionHasErrors('password');
    }

    public function test_unverified_user_cannot_open_account_page(): void
    {
        $user = User::factory()->unverified()->withRole(Permissions::ROLE_CUSTOMER)->create();

        $this->actingAs($user)->get('/cuenta')->assertRedirect('/email/verify');
    }

    public function test_customer_logs_in_and_lands_on_account(): void
    {
        $user = User::factory()->withRole(Permissions::ROLE_CUSTOMER)->create();

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect('/cuenta');

        $this->assertNotNull($user->fresh()->last_login_at);
        $this->assertSame(1, ActivityLog::where('action', 'auth.login')->where('user_id', $user->id)->count());
    }

    public function test_staff_lands_on_admin_panel(): void
    {
        $user = User::factory()->withRole(Permissions::ROLE_EDITOR)->create();

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect('/admin');
    }

    public function test_inactive_user_cannot_log_in(): void
    {
        $user = User::factory()->inactive()->create();

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_failed_login_is_logged_without_password(): void
    {
        $this->post('/login', ['email' => 'nadie@example.com', 'password' => 'incorrecta123']);

        $log = ActivityLog::where('action', 'auth.failed')->firstOrFail();
        $this->assertSame('nadie@example.com', $log->properties['email']);
        $this->assertStringNotContainsString('incorrecta123', json_encode($log->properties));
    }

    public function test_login_is_rate_limited(): void
    {
        $user = User::factory()->create();

        foreach (range(1, 5) as $attempt) {
            $this->post('/login', ['email' => $user->email, 'password' => 'mala-clave-1']);
        }

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertStatus(429);
    }

    public function test_customer_can_update_profile(): void
    {
        $user = User::factory()->withRole(Permissions::ROLE_CUSTOMER)->create();

        $this->actingAs($user)->put('/user/profile-information', [
            'name' => 'Nombre Nuevo',
            'email' => $user->email,
            'phone' => '+505 8888 8888',
        ])->assertSessionHasNoErrors();

        $this->assertSame('+505 8888 8888', $user->fresh()->phone);
    }

    public function test_create_admin_command(): void
    {
        $this->artisan('store:create-admin', ['--name' => 'Daniel', '--email' => 'admin@example.com'])
            ->expectsQuestion('Contraseña (mínimo 10 caracteres, con letras y números)', 'claveAdmin2026')
            ->expectsQuestion('Repite la contraseña', 'claveAdmin2026')
            ->assertSuccessful();

        $admin = User::where('email', 'admin@example.com')->firstOrFail();
        $this->assertTrue($admin->hasRole(Permissions::ROLE_ADMIN));
        $this->assertNotNull($admin->email_verified_at);
    }

    public function test_create_admin_command_rejects_weak_password(): void
    {
        $this->artisan('store:create-admin', ['--name' => 'Daniel', '--email' => 'admin@example.com'])
            ->expectsQuestion('Contraseña (mínimo 10 caracteres, con letras y números)', 'password')
            ->expectsQuestion('Repite la contraseña', 'password')
            ->assertFailed();

        $this->assertFalse(User::where('email', 'admin@example.com')->exists());
    }

    public function test_seeders_do_not_create_users(): void
    {
        $this->assertSame(0, User::count());
    }
}
