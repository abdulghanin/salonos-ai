<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Symfony\Component\HttpKernel\Exception\HttpException;

class RoleController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        app(PermissionRegistrar::class)->setPermissionsTeamId($user->company_id);

        $roles = $user->isSuperAdmin()
            ? Role::whereNull('company_id')->with('permissions')->get()
            : Role::where('company_id', $user->company_id)->with('permissions')->get();

        return view('roles.index', compact('roles'));
    }

    public function create(): View
    {
        $permissions = Permission::all();

        return view('roles.create', compact('permissions'));
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'permissions' => ['array'],
            'permissions.*' => ['string', 'exists:permissions,name'],
        ]);

        $companyId = $user->isSuperAdmin() ? null : $user->company_id;

        app(PermissionRegistrar::class)->setPermissionsTeamId($companyId);

        $role = Role::create([
            'name' => $data['name'],
            'guard_name' => 'web',
            'company_id' => $companyId,
        ]);

        $role->syncPermissions($data['permissions'] ?? []);

        return redirect()->route('roles.index')->with('status', 'Role created.');
    }

    public function edit(Request $request, Role $role): View
    {
        $this->authorizeRoleAccess($request, $role);

        $permissions = Permission::all();

        return view('roles.edit', compact('role', 'permissions'));
    }

    public function update(Request $request, Role $role): RedirectResponse
    {
        $this->authorizeRoleAccess($request, $role);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'permissions' => ['array'],
            'permissions.*' => ['string', 'exists:permissions,name'],
        ]);

        $role->update(['name' => $data['name']]);

        app(PermissionRegistrar::class)->setPermissionsTeamId($role->company_id);
        $role->syncPermissions($data['permissions'] ?? []);

        return redirect()->route('roles.index')->with('status', 'Role updated.');
    }

    public function destroy(Request $request, Role $role): RedirectResponse
    {
        $this->authorizeRoleAccess($request, $role);

        if ($role->name === 'Super Admin') {
            throw new HttpException(403, 'The Super Admin role cannot be deleted.');
        }

        $role->delete();

        return redirect()->route('roles.index')->with('status', 'Role deleted.');
    }

    /**
     * A company user may only manage roles that belong to their own
     * company. A global (Super Admin) role can never be edited by a
     * company user, and a company role can never leak into another
     * company's admin screen.
     */
    private function authorizeRoleAccess(Request $request, Role $role): void
    {
        $user = $request->user();

        if ($user->isSuperAdmin()) {
            if (! is_null($role->company_id)) {
                throw new HttpException(403, 'Super Admin only manages the global role here.');
            }

            return;
        }

        if ($role->company_id === null || (int) $role->company_id !== (int) $user->company_id) {
            throw new HttpException(403, 'You do not have access to this role.');
        }
    }
}
