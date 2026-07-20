<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Symfony\Component\HttpKernel\Exception\HttpException;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $authUser = $request->user();

        $users = User::query()
            ->when(! $authUser->isSuperAdmin(), fn ($q) => $q->where('company_id', $authUser->company_id))
            ->with(['company', 'branch'])
            ->latest()
            ->paginate(15);

        return view('users.index', compact('users'));
    }

    public function create(Request $request): View
    {
        $authUser = $request->user();
        $registrar = app(PermissionRegistrar::class);

        if ($authUser->isSuperAdmin()) {
            $registrar->setPermissionsTeamId(null);
            $roles = Role::whereNull('company_id')->get();
            $branches = collect();
        } else {
            $registrar->setPermissionsTeamId($authUser->company_id);
            $roles = Role::where('company_id', $authUser->company_id)->get();
            $branches = Branch::where('company_id', $authUser->company_id)->get();
        }

        return view('users.create', compact('roles', 'branches'));
    }

    public function store(Request $request): RedirectResponse
    {
        $authUser = $request->user();

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:50'],
            'password' => ['required', 'string', 'min:8'],
            'role' => ['required', 'string'],
            'branch_id' => ['nullable', 'exists:branches,id'],
        ]);

        $registrar = app(PermissionRegistrar::class);

        // A company user can only ever create users inside their own
        // company. company_id is never trusted from client input.
        $companyId = $authUser->isSuperAdmin() ? null : $authUser->company_id;

        if (! $authUser->isSuperAdmin() && $data['branch_id']) {
            $branch = Branch::findOrFail($data['branch_id']);
            $this->authorizeCompanyAccess($authUser, $branch->company_id);
        }

        $user = User::create([
            'company_id' => $companyId,
            'branch_id' => $data['branch_id'] ?? null,
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
            'password' => Hash::make($data['password']),
            'is_active' => true,
        ]);

        // Role must be assigned under the correct team context: null for a
        // global Super Admin, the company id for everyone else.
        $registrar->setPermissionsTeamId($companyId);
        $user->assignRole($data['role']);

        return redirect()->route('users.index')->with('status', 'User created.');
    }

    public function edit(Request $request, User $user): View
    {
        $authUser = $request->user();
        $this->authorizeCompanyAccess($authUser, $user->company_id);

        $registrar = app(PermissionRegistrar::class);
        $registrar->setPermissionsTeamId($user->company_id);

        $roles = $user->company_id
            ? Role::where('company_id', $user->company_id)->get()
            : Role::whereNull('company_id')->get();

        $branches = $user->company_id
            ? Branch::where('company_id', $user->company_id)->get()
            : collect();

        return view('users.edit', compact('user', 'roles', 'branches'));
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $authUser = $request->user();
        $this->authorizeCompanyAccess($authUser, $user->company_id);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'unique:users,email,'.$user->id],
            'phone' => ['nullable', 'string', 'max:50'],
            'role' => ['required', 'string'],
            'branch_id' => ['nullable', 'exists:branches,id'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $user->update([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
            'branch_id' => $data['branch_id'] ?? null,
            'is_active' => $request->boolean('is_active'),
        ]);

        app(PermissionRegistrar::class)->setPermissionsTeamId($user->company_id);
        $user->syncRoles([$data['role']]);

        return redirect()->route('users.index')->with('status', 'User updated.');
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        $this->authorizeCompanyAccess($request->user(), $user->company_id);

        $user->delete();

        return redirect()->route('users.index')->with('status', 'User deleted.');
    }

    private function authorizeCompanyAccess($authUser, ?int $companyId): void
    {
        if ($authUser->isSuperAdmin()) {
            return;
        }

        if ($companyId === null || (int) $authUser->company_id !== (int) $companyId) {
            throw new HttpException(403, 'You do not have access to this company\'s users.');
        }
    }
}
