<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpKernel\Exception\HttpException;

class BranchController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        $branches = Branch::query()
            ->when(! $user->isSuperAdmin(), fn ($q) => $q->where('company_id', $user->company_id))
            ->latest()
            ->paginate(15);

        return view('branches.index', compact('branches'));
    }

    public function create(): View
    {
        return view('branches.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'code' => ['nullable', 'string', 'max:50'],
            'phone' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:255'],
            'address' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:100'],
            'country' => ['nullable', 'string', 'max:100'],
        ]);

        // A company user can only ever create a branch for their own
        // company — the company_id is never taken from client input.
        $data['company_id'] = $user->isSuperAdmin()
            ? $request->validate(['company_id' => ['required', 'exists:companies,id']])['company_id']
            : $user->company_id;

        $data['is_active'] = $request->boolean('is_active', true);

        Branch::create($data);

        return redirect()->route('branches.index')->with('status', 'Branch created.');
    }

    public function edit(Request $request, Branch $branch): View
    {
        $this->authorizeCompanyAccess($request, $branch->company_id);

        return view('branches.edit', compact('branch'));
    }

    public function update(Request $request, Branch $branch): RedirectResponse
    {
        $this->authorizeCompanyAccess($request, $branch->company_id);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'code' => ['nullable', 'string', 'max:50'],
            'phone' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:255'],
            'address' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:100'],
            'country' => ['nullable', 'string', 'max:100'],
        ]);

        $data['is_active'] = $request->boolean('is_active');

        $branch->update($data);

        return redirect()->route('branches.index')->with('status', 'Branch updated.');
    }

    public function destroy(Request $request, Branch $branch): RedirectResponse
    {
        $this->authorizeCompanyAccess($request, $branch->company_id);

        $branch->delete();

        return redirect()->route('branches.index')->with('status', 'Branch deleted.');
    }

    /**
     * Central multi-tenancy guard: a company user may only touch branches
     * belonging to their own company. Super Admin bypasses this check.
     */
    private function authorizeCompanyAccess(Request $request, int $companyId): void
    {
        if (! $request->user()->hasCompanyAccess($companyId)) {
            throw new HttpException(403, 'You do not have access to this company\'s data.');
        }
    }
}
