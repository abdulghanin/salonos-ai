<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Symfony\Component\HttpKernel\Exception\HttpException;

class PermissionController extends Controller
{
    public function index(Request $request): View
    {
        $permissions = Permission::all();

        return view('permissions.index', compact('permissions'));
    }

    /**
     * Bulk-assign a set of permissions to a role, respecting the same
     * company-isolation rule used everywhere else: a company user may only
     * touch roles inside their own company.
     */
    public function assign(Request $request): RedirectResponse
    {
        $user = $request->user();

        $data = $request->validate([
            'role_id' => ['required', 'integer', 'exists:roles,id'],
            'permissions' => ['array'],
            'permissions.*' => ['string', 'exists:permissions,name'],
        ]);

        $role = Role::findOrFail($data['role_id']);

        if (! $user->isSuperAdmin() && (int) $role->company_id !== (int) $user->company_id) {
            throw new HttpException(403, 'You do not have access to this role.');
        }

        if ($user->isSuperAdmin() && ! is_null($role->company_id)) {
            throw new HttpException(403, 'Super Admin manages the global role only from this screen.');
        }

        app(PermissionRegistrar::class)->setPermissionsTeamId($role->company_id);
        $role->syncPermissions($data['permissions'] ?? []);

        return redirect()->route('permissions.index')->with('status', 'Permissions updated for role: '.$role->name);
    }
}
