<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\Service;
use App\Models\ServiceCategory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpKernel\Exception\HttpException;

class ServiceController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        $services = Service::query()
            ->when(! $user->isSuperAdmin(), fn ($q) => $q->where('company_id', $user->company_id))
            ->with('category')
            ->latest()
            ->paginate(15);

        return view('services.index', compact('services'));
    }

    public function create(Request $request): View
    {
        $user = $request->user();

        $categories = ServiceCategory::where('company_id', $user->company_id)->get();
        $branches = Branch::where('company_id', $user->company_id)->get();

        return view('services.create', compact('categories', 'branches'));
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user->isSuperAdmin()) {
            throw new HttpException(403, 'Services belong to a company. Log in as a company user to manage them.');
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'service_category_id' => ['nullable', 'exists:service_categories,id'],
            'description' => ['nullable', 'string'],
            'duration_minutes' => ['required', 'integer', 'min:5', 'max:600'],
            'price' => ['required', 'numeric', 'min:0'],
            'branches' => ['array'],
            'branches.*' => ['exists:branches,id'],
        ]);

        if (! empty($data['service_category_id'])) {
            $category = ServiceCategory::findOrFail($data['service_category_id']);
            $this->authorizeCompanyAccess($request, $category->company_id);
        }

        $service = Service::create([
            'company_id' => $user->company_id,
            'service_category_id' => $data['service_category_id'] ?? null,
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
            'duration_minutes' => $data['duration_minutes'],
            'price' => $data['price'],
            'is_active' => $request->boolean('is_active', true),
        ]);

        $this->syncOwnCompanyBranches($request, $service, $data['branches'] ?? []);

        return redirect()->route('services.index')->with('status', 'Service created.');
    }

    public function edit(Request $request, Service $service): View
    {
        $this->authorizeCompanyAccess($request, $service->company_id);

        $categories = ServiceCategory::where('company_id', $service->company_id)->get();
        $branches = Branch::where('company_id', $service->company_id)->get();
        $selectedBranches = $service->branches->pluck('id')->all();

        return view('services.edit', compact('service', 'categories', 'branches', 'selectedBranches'));
    }

    public function update(Request $request, Service $service): RedirectResponse
    {
        $this->authorizeCompanyAccess($request, $service->company_id);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'service_category_id' => ['nullable', 'exists:service_categories,id'],
            'description' => ['nullable', 'string'],
            'duration_minutes' => ['required', 'integer', 'min:5', 'max:600'],
            'price' => ['required', 'numeric', 'min:0'],
            'branches' => ['array'],
            'branches.*' => ['exists:branches,id'],
        ]);

        $service->update([
            'service_category_id' => $data['service_category_id'] ?? null,
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
            'duration_minutes' => $data['duration_minutes'],
            'price' => $data['price'],
            'is_active' => $request->boolean('is_active'),
        ]);

        $this->syncOwnCompanyBranches($request, $service, $data['branches'] ?? []);

        return redirect()->route('services.index')->with('status', 'Service updated.');
    }

    public function destroy(Request $request, Service $service): RedirectResponse
    {
        $this->authorizeCompanyAccess($request, $service->company_id);

        $service->delete();

        return redirect()->route('services.index')->with('status', 'Service deleted.');
    }

    private function authorizeCompanyAccess(Request $request, int $companyId): void
    {
        if (! $request->user()->hasCompanyAccess($companyId)) {
            throw new HttpException(403, 'You do not have access to this company\'s data.');
        }
    }

    /**
     * Only ever attach branches that actually belong to the service's own
     * company — a submitted branch id from another tenant is silently
     * dropped rather than trusted.
     */
    private function syncOwnCompanyBranches(Request $request, Service $service, array $branchIds): void
    {
        $validIds = Branch::where('company_id', $service->company_id)
            ->whereIn('id', $branchIds)
            ->pluck('id');

        $service->branches()->sync($validIds);
    }
}
