<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Support\ActivityLogger;
use App\Support\Permissions;
use Database\Seeders\RolesSeeder;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

use function Laravel\Prompts\password;
use function Laravel\Prompts\text;

#[Signature('store:create-admin {--name= : Nombre} {--email= : Correo}')]
#[Description('Crea un usuario administrador (pide la contraseña sin mostrarla)')]
class CreateAdmin extends Command
{
    public function handle(ActivityLogger $logger): int
    {
        $this->callSilently('db:seed', ['--class' => RolesSeeder::class, '--force' => true]);

        $name = $this->option('name') ?: text('Nombre', required: true);
        $email = $this->option('email') ?: text('Correo', required: true);
        $password = password('Contraseña (mínimo 10 caracteres, con letras y números)', required: true);
        $confirmation = password('Repite la contraseña', required: true);

        $validator = Validator::make(
            ['name' => $name, 'email' => $email, 'password' => $password, 'password_confirmation' => $confirmation],
            [
                'name' => ['required', 'string', 'max:255'],
                'email' => ['required', 'email', 'max:255', 'unique:users,email'],
                'password' => ['required', 'confirmed', Password::defaults()],
            ],
        );

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $user = new User(['name' => $name, 'email' => $email, 'password' => $password]);
        $user->forceFill(['email_verified_at' => now(), 'active' => true])->save();
        $user->assignRole(Permissions::ROLE_ADMIN);

        $logger->log('user.admin_created', 'Administrador creado desde la consola', $user);

        $this->info("Administrador {$email} creado. Ya puedes entrar en /login.");

        return self::SUCCESS;
    }
}
