<?php

namespace App\Listeners;

use App\Models\User;
use App\Support\ActivityLogger;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Auth\Events\Registered;

/**
 * Guarda en el registro de actividad los inicios y cierres de sesión, intentos fallidos y registros.
 * Laravel lo conecta solo a cada evento por el tipo del parámetro de cada método.
 */
class LogAuthenticationActivity
{
    public function __construct(private readonly ActivityLogger $logger) {}

    public function handleLogin(Login $event): void
    {
        if ($event->user instanceof User) {
            $event->user->forceFill(['last_login_at' => now()])->saveQuietly();
            $this->logger->log('auth.login', 'Inicio de sesión', $event->user, user: $event->user);
        }
    }

    public function handleLogout(Logout $event): void
    {
        if ($event->user instanceof User) {
            $this->logger->log('auth.logout', 'Cierre de sesión', $event->user, user: $event->user);
        }
    }

    public function handleFailed(Failed $event): void
    {
        // Se guarda el correo intentado, nunca la contraseña.
        $this->logger->log('auth.failed', 'Inicio de sesión fallido', properties: [
            'email' => $event->credentials['email'] ?? null,
        ]);
    }

    public function handleRegistered(Registered $event): void
    {
        if ($event->user instanceof User) {
            $this->logger->log('auth.registered', 'Nueva cuenta de cliente', $event->user, user: $event->user);
        }
    }

    public function handlePasswordReset(PasswordReset $event): void
    {
        if ($event->user instanceof User) {
            $this->logger->log('auth.password_reset', 'Contraseña restablecida', $event->user, user: $event->user);
        }
    }
}
