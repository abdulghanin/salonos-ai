<?php

namespace App\Http\Controllers;

use App\Models\ServiceCategory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpKernel\Exception\HttpException;

class ServiceCategoryController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        $categories = ServiceCategory::query()
            ->when(! $user->isSuperAdmin(), fn ($q) => $q->where('company_id', $user->company_id))
            ->withCount('services')
            ->latest()
            ->paginate(15);

        return view('service_categories.index', compact('categories'));
    }

    public function create(): View
    {
        return view('service_categories.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user->isSuperAdmin()) {
            throw new HttpException(403, 'Service catalogs belong to a company. Log in as a company user to manage them.');
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
        ]);

        $data['company_id'] = $user->company_id;
        $data['is_active'] = $request->boolean('is_active', true);

        ServiceCategory::create($data);

        return redirect()->route('service-categories.index')->with('status', 'Category created.');
    }

    public function edit(Request $request, ServiceCategory $serviceCategory): View
    {
        $this->authorizeCompanyAccess($request, $serviceCategory->company_id);

        return view('service_categories.edit', ['category' => $serviceCategory]);
    }

    public function update(Request $request, ServiceCategory $serviceCategory): RedirectResponse
    {
        $this->authorizeCompanyAccess($request, $serviceCategory->company_id);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
        ]);

        $data['is_active'] = $request->boolean('is_active');

        $serviceCategory->update($data);

        return redirect()->route('service-categories.index')->with('status', 'Category updated.');
    }

    public function destroy(Request $request, ServiceCategory $serviceCategory): RedirectResponse
    {
        $this->authorizeCompanyAccess($request, $serviceCategory->company_id);

        $serviceCategory->delete();

        return redirect()->route('service-categories.index')->with('status', 'Category deleted.');
    }

    private function authorizeCompanyAccess(Request $request, int $companyId): void
    {
        if (! $request->user()->hasCompanyAccess($companyId)) {
            throw new HttpException(403, 'You do not have access to this company\'s data.');
        }
    }
}
