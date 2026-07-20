<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\Customer;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\Service;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * Basic POS / checkout. A sale always belongs to one company and one
 * branch. No appointments/customers module yet, so a sale is a simple
 * walk-in cart of services rung up against a branch's active catalog.
 */
class SaleController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        $sales = Sale::query()
            ->when(! $user->isSuperAdmin(), fn ($q) => $q->where('company_id', $user->company_id))
            ->with(['branch', 'cashier'])
            ->latest('sold_at')
            ->paginate(20);

        return view('sales.index', compact('sales'));
    }

    public function create(Request $request): View
    {
        $user = $request->user();

        if ($user->isSuperAdmin()) {
            throw new HttpException(403, 'The POS screen is for company staff only.');
        }

        $branch = $this->resolveBranch($request);

        $services = Service::where('company_id', $user->company_id)
            ->where('is_active', true)
            ->when($branch, fn ($q) => $q->whereHas('branches', fn ($b) => $b->where('branches.id', $branch->id)))
            ->orderBy('name')
            ->get();

        $branches = $user->branch_id
            ? collect()
            : Branch::where('company_id', $user->company_id)->where('is_active', true)->get();

        $customers = Customer::where('company_id', $user->company_id)->where('is_active', true)->orderBy('name')->get();
        $selectedCustomerId = $request->integer('customer_id') ?: null;

        return view('pos.create', compact('services', 'branch', 'branches', 'customers', 'selectedCustomerId'));
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user->isSuperAdmin()) {
            throw new HttpException(403, 'The POS screen is for company staff only.');
        }

        $data = $request->validate([
            'branch_id' => ['required', 'exists:branches,id'],
            'customer_id' => ['nullable', 'exists:customers,id'],
            'customer_name' => ['nullable', 'string', 'max:255'],
            'customer_phone' => ['nullable', 'string', 'max:50'],
            'payment_method' => ['required', 'in:cash,card,other'],
            'discount_amount' => ['nullable', 'numeric', 'min:0'],
            'tax_amount' => ['nullable', 'numeric', 'min:0'],
            'services' => ['required', 'array', 'min:1'],
            'services.*.id' => ['required', 'exists:services,id'],
            'services.*.quantity' => ['required', 'integer', 'min:1', 'max:99'],
        ]);

        $branch = Branch::findOrFail($data['branch_id']);
        $this->authorizeCompanyAccess($request, $branch->company_id);

        // A submitted customer_id is only ever trusted once re-scoped to
        // this user's own company — same rule as services/branches.
        $customer = ! empty($data['customer_id'])
            ? Customer::where('company_id', $user->company_id)->find($data['customer_id'])
            : null;

        $sale = DB::transaction(function () use ($data, $user, $branch, $customer) {
            $subtotal = 0;
            $lineItems = [];

            foreach ($data['services'] as $row) {
                // Prices are always re-read from the catalog server-side —
                // never trusted from the submitted form — and locked to
                // the sale's own company so one tenant can never ring up
                // another tenant's service.
                $service = Service::where('company_id', $user->company_id)->findOrFail($row['id']);

                $lineTotal = bcmul((string) $service->price, (string) $row['quantity'], 2);
                $subtotal = bcadd((string) $subtotal, $lineTotal, 2);

                $lineItems[] = [
                    'service_id' => $service->id,
                    'service_name' => $service->name,
                    'unit_price' => $service->price,
                    'quantity' => $row['quantity'],
                    'line_total' => $lineTotal,
                ];
            }

            $discount = number_format((float) ($data['discount_amount'] ?? 0), 2, '.', '');
            $tax = number_format((float) ($data['tax_amount'] ?? 0), 2, '.', '');
            $total = bcadd(bcsub($subtotal, $discount, 2), $tax, 2);

            $sale = Sale::create([
                'company_id' => $user->company_id,
                'branch_id' => $branch->id,
                'customer_id' => $customer?->id,
                'user_id' => $user->id,
                'reference' => 'SALE-'.strtoupper(Str::random(8)),
                'customer_name' => $customer?->name ?? $data['customer_name'] ?? null,
                'customer_phone' => $customer?->phone ?? $data['customer_phone'] ?? null,
                'subtotal' => $subtotal,
                'discount_amount' => $discount,
                'tax_amount' => $tax,
                'total_amount' => $total,
                'payment_method' => $data['payment_method'],
                'status' => 'paid',
                'sold_at' => now(),
            ]);

            foreach ($lineItems as $item) {
                $sale->items()->create($item);
            }

            return $sale;
        });

        return redirect()->route('sales.show', $sale)->with('status', 'Sale completed.');
    }

    public function show(Request $request, Sale $sale): View
    {
        $this->authorizeCompanyAccess($request, $sale->company_id);

        $sale->load(['items', 'branch', 'cashier']);

        return view('sales.show', compact('sale'));
    }

    public function refund(Request $request, Sale $sale): RedirectResponse
    {
        $this->authorizeCompanyAccess($request, $sale->company_id);

        if ($sale->status !== 'paid') {
            return back()->withErrors(['sale' => 'Only a paid sale can be refunded.']);
        }

        $sale->update(['status' => 'refunded']);

        return redirect()->route('sales.show', $sale)->with('status', 'Sale refunded.');
    }

    private function resolveBranch(Request $request): ?Branch
    {
        $user = $request->user();

        if ($user->branch_id) {
            return $user->branch;
        }

        if ($request->filled('branch_id')) {
            $branch = Branch::findOrFail($request->integer('branch_id'));
            $this->authorizeCompanyAccess($request, $branch->company_id);

            return $branch;
        }

        return null;
    }

    private function authorizeCompanyAccess(Request $request, int $companyId): void
    {
        if (! $request->user()->hasCompanyAccess($companyId)) {
            throw new HttpException(403, 'You do not have access to this company\'s data.');
        }
    }
}
