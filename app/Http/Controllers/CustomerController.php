<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpKernel\Exception\HttpException;

class CustomerController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $search = trim((string) $request->query('q'));

        $customers = Customer::query()
            ->when(! $user->isSuperAdmin(), fn ($q) => $q->where('company_id', $user->company_id))
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($inner) use ($search) {
                    $inner->where('name', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->withCount(['sales', 'appointments'])
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        return view('customers.index', compact('customers', 'search'));
    }

    public function create(): View
    {
        return view('customers.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user->isSuperAdmin()) {
            throw new HttpException(403, 'Customers belong to a company. Log in as a company user to manage them.');
        }

        $data = $this->validated($request);
        $data['company_id'] = $user->company_id;
        $data['is_active'] = $request->boolean('is_active', true);

        $customer = Customer::create($data);

        // POS and appointment booking can link straight back to the
        // customer they were creating one for, instead of losing context.
        if ($request->filled('return_to')) {
            return redirect($request->string('return_to').'?customer_id='.$customer->id)
                ->with('status', 'Customer created.');
        }

        return redirect()->route('customers.show', $customer)->with('status', 'Customer created.');
    }

    public function show(Request $request, Customer $customer): View
    {
        $this->authorizeCompanyAccess($request, $customer->company_id);

        $customer->load([
            'sales' => fn ($q) => $q->latest('sold_at')->limit(10),
            'appointments' => fn ($q) => $q->latest('starts_at')->limit(10)->with(['service', 'staff']),
        ]);

        return view('customers.show', compact('customer'));
    }

    public function edit(Request $request, Customer $customer): View
    {
        $this->authorizeCompanyAccess($request, $customer->company_id);

        return view('customers.edit', compact('customer'));
    }

    public function update(Request $request, Customer $customer): RedirectResponse
    {
        $this->authorizeCompanyAccess($request, $customer->company_id);

        $data = $this->validated($request, $customer->id);
        $data['is_active'] = $request->boolean('is_active');

        $customer->update($data);

        return redirect()->route('customers.show', $customer)->with('status', 'Customer updated.');
    }

    public function destroy(Request $request, Customer $customer): RedirectResponse
    {
        $this->authorizeCompanyAccess($request, $customer->company_id);

        $customer->delete();

        return redirect()->route('customers.index')->with('status', 'Customer removed.');
    }

    private function validated(Request $request, ?int $ignoreId = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:255'],
            'date_of_birth' => ['nullable', 'date'],
            'notes' => ['nullable', 'string'],
        ]);
    }

    private function authorizeCompanyAccess(Request $request, int $companyId): void
    {
        if (! $request->user()->hasCompanyAccess($companyId)) {
            throw new HttpException(403, 'You do not have access to this company\'s data.');
        }
    }
}
