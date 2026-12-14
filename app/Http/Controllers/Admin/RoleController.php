<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\ActivityLogger;
use App\Support\Permissions;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;

class RoleController extends Controller
{
    public function index(): View
    {
        return view('admin.roles.index', [
            'roles' => Role::query()->withCount(['permissions', 'users'])->orderBy('name')->get(),
            'protected' => Permissions::protectedRoles(),
        ]);
    }

    public function create(): View
    {
        return view('admin.roles.form', ['role' => new Role, 'permissions' => Permissions::all(), 'selected' => []]);
    }

    public function store(Request $request, ActivityLogger $logger): RedirectResponse
    {
        $data = $this->validated($request, null);
        $role = Role::create(['name' => $data['name'], 'guard_name' => 'web']);
        $role->syncPermissions($data['permissions']);
        $logger->log('role.created', "Rol {$role->name} creado", $role, ['permissions' => $data['permissions']]);

        return to_route('admin.roles.index')->with('status', __('Rol guardado.'));
    }

    public function edit(Role $role): View
    {
        $this->guardAdminRole($role);

        return view('admin.roles.form', [
            'role' => $role,
            'permissions' => Permissions::all(),
            'selected' => $role->permissions->pluck('name')->all(),
        ]);
    }

    public function update(Request $request, Role $role, ActivityLogger $logger): RedirectResponse
    {
        $this->guardAdminRole($role);

        $data = $this->validated($request, $role);
        $old = $role->permissions->pluck('name')->all();

        if (! in_array($role->name, Permissions::protectedRoles(), true)) {
            $role->update(['name' => $data['name']]);
        }
        $role->syncPermissions($data['permissions']);

        $logger->log('role.updated', "Rol {$role->name} actualizado", $role, [
            'permissions' => ['old' => $old, 'new' => $data['permissions']],
        ]);

        return to_route('admin.roles.index')->with('status', __('Rol guardado.'));
    }

    public function destroy(Role $role, ActivityLogger $logger): RedirectResponse
    {
        if (in_array($role->name, Permissions::protectedRoles(), true)) {
            return back()->withErrors(['role' => __('Este rol no se puede eliminar.')]);
        }

        if (User::role($role->name)->exists()) {
            return back()->withErrors(['role' => __('Quita este rol a sus usuarios antes de eliminarlo.')]);
        }

        $logger->log('role.deleted', "Rol {$role->name} eliminado", properties: ['name' => $role->name]);
        $role->delete();

        return to_route('admin.roles.index')->with('status', __('Rol eliminado.'));
    }

    /** @return array{name: string, permissions: list<string>} */
    private function validated(Request $request, ?Role $role): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:50', 'regex:/^[\pL\pN _-]+$/u', Rule::unique('roles', 'name')->ignore($role?->id)],
            'permissions' => ['array'],
            'permissions.*' => [Rule::in(array_keys(Permissions::all()))],
        ]);

        $permissions = array_values(array_unique($data['permissions'] ?? []));

        // Nadie puede repartir permisos que él mismo no tiene (evita escalar privilegios).
        $missing = array_filter($permissions, fn ($permission) => ! $request->user()->can($permission));
        if ($missing !== []) {
            throw ValidationException::withMessages(['permissions' => __('No puedes dar permisos que tú no tienes.')]);
        }

        // Los permisos que el usuario no puede gestionar se conservan tal como estaban.
        if ($role !== null) {
            $kept = $role->permissions->pluck('name')
                ->reject(fn ($permission) => $request->user()->can($permission))
                ->all();
            $permissions = array_values(array_unique([...$permissions, ...$kept]));
        }

        return ['name' => mb_strtolower(trim($data['name'])), 'permissions' => $permissions];
    }

    /** El rol administrador siempre tiene todos los permisos y no se edita. */
    private function guardAdminRole(Role $role): void
    {
        abort_if($role->name === Permissions::ROLE_ADMIN, 403);
    }
}
