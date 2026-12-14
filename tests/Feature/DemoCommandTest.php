<?php

namespace Tests\Feature;

use App\Console\Commands\LoadDemo;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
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

        $this->artisan('store:demo')->assertSuccessful();
        $this->assertNotSame($hash, User::query()->where('email', 'admin@tienda.test')->value('password'));
        $this->assertSame(4, User::query()->count());
    }
}
