<?php

namespace App\Http\Responses;

use App\Support\Permissions;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Laravel\Fortify\Contracts\LoginResponse as LoginResponseContract;
use Symfony\Component\HttpFoundation\Response;

/** Después de iniciar sesión: el personal va al panel y los clientes a su cuenta. */
class LoginResponse implements LoginResponseContract
{
    /** @param  Request  $request */
    public function toResponse($request): Response
    {
        if ($request->wantsJson()) {
            return new JsonResponse(['two_factor' => false]);
        }

        $default = $request->user()?->can(Permissions::ADMIN_ACCESS)
            ? route('admin.dashboard')
            : route('account');

        return redirect()->intended($default);
    }
}
