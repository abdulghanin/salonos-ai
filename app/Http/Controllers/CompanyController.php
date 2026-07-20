<?php

namespace App\Http\Controllers;

use App\Models\Company;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Platform-level company management. These routes are gated behind the
 * companies.* permissions, which in our seed data only Super Admin holds —
 * so in practice this controller is Super Admin only. We still don't
 * hard-code a role check here; permission middleware is the source of
 * truth, per the "never assign a company role to a global user" rule.
 */
class CompanyController extends Controller
{
    public function index(): View
    {
        $companies = Company::withCount(['branches', 'users'])->latest()->paginate(15);

        return view('companies.index', compact('companies'));
    }

    public function create(): View
    {
        return view('companies.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'unique:companies,email'],
            'phone' => ['nullable', 'string', 'max:50'],
            'currency' => ['nullable', 'string', 'max:10'],
            'timezone' => ['nullable', 'string', 'max:100'],
            'language' => ['nullable', 'string', 'max:10'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $data['is_active'] = $request->boolean('is_active', true);

        Company::create($data);

        return redirect()->route('companies.index')->with('status', 'Company created.');
    }

    public function show(Company $company): View
    {
        $company->load(['branches', 'users']);

        return view('companies.show', compact('company'));
    }

    public function edit(Company $company): View
    {
        return view('companies.edit', compact('company'));
    }

    public function update(Request $request, Company $company): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'unique:companies,email,'.$company->id],
            'phone' => ['nullable', 'string', 'max:50'],
            'currency' => ['nullable', 'string', 'max:10'],
            'timezone' => ['nullable', 'string', 'max:100'],
            'language' => ['nullable', 'string', 'max:10'],
        ]);

        $data['is_active'] = $request->boolean('is_active');

        $company->update($data);

        return redirect()->route('companies.index')->with('status', 'Company updated.');
    }

    public function destroy(Company $company): RedirectResponse
    {
        $company->delete();

        return redirect()->route('companies.index')->with('status', 'Company suspended/deleted.');
    }
}
