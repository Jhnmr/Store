<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\ActivityLogger;
use App\Support\Permissions;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q'));
        $role = (string) $request->query('rol');

        $users = User::query()
            ->with('roles')
            ->when($search !== '', fn ($query) => $query->where(fn ($query) => $query
                ->where('name', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%")))
            ->when($role !== '', fn ($query) => $query->role($role))
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        return view('admin.users.index', [
            'users' => $users,
            'roles' => Role::query()->orderBy('name')->pluck('name'),
            'search' => $search,
            'role' => $role,
        ]);
    }

    public function edit(User $user): View
    {
        return view('admin.users.edit', [
            'user' => $user->load('roles'),
            'roles' => Role::query()->orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, User $user, ActivityLogger $logger): RedirectResponse
    {
        $data = $request->validate([
            'roles' => ['array'],
            'roles.*' => ['string', 'exists:roles,name'],
        ]);

        $actor = $request->user();
        $newRoles = collect($data['roles'] ?? [])->unique()->values();
        $oldRoles = $user->getRoleNames();
        $active = $request->boolean('active');
        $admin = Permissions::ROLE_ADMIN;

        $adminChanged = $oldRoles->contains($admin) !== $newRoles->contains($admin);

        if ($adminChanged && ! $actor->hasRole($admin)) {
            throw ValidationException::withMessages(['roles' => __('Solo un administrador puede dar o quitar el rol de administrador.')]);
        }

        // Nadie puede asignar un rol con permisos que él mismo no tiene (evita escalar privilegios).
        $tooPowerful = Role::query()->whereIn('name', $newRoles->diff($oldRoles))->with('permissions')->get()
            ->contains(fn (Role $role) => $role->permissions->contains(fn ($permission) => ! $actor->can($permission->name)));
        if ($tooPowerful) {
            throw ValidationException::withMessages(['roles' => __('No puedes asignar un rol con permisos que tú no tienes.')]);
        }

        if ($user->is($actor) && (! $active || ($oldRoles->contains($admin) && ! $newRoles->contains($admin)))) {
            throw ValidationException::withMessages(['roles' => __('No puedes desactivarte ni quitarte el rol de administrador a ti mismo.')]);
        }

        $losesAdmin = $oldRoles->contains($admin) && (! $newRoles->contains($admin) || ! $active);
        if ($losesAdmin && User::role($admin)->active()->count() <= 1) {
            throw ValidationException::withMessages(['roles' => __('Debe quedar al menos un administrador activo.')]);
        }

        $user->syncRoles($newRoles->all());
        $user->forceFill(['active' => $active])->save();

        $logger->log('user.updated', "Usuario {$user->email} actualizado", $user, [
            'roles' => ['old' => $oldRoles->all(), 'new' => $newRoles->all()],
            'active' => $active,
        ]);

        return to_route('admin.users.index')->with('status', __('Usuario guardado.'));
    }
}
