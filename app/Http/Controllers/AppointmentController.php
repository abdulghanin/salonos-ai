<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\Sale;
use App\Models\Service;
use App\Models\User;
use App\Support\AvailabilityChecker;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpKernel\Exception\HttpException;

class AppointmentController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $date = $request->filled('date') ? Carbon::parse($request->input('date')) : Carbon::today();

        $canSeeAll = $user->isSuperAdmin() || $user->can('appointments.update') || $user->can('appointments.checkout');

        $appointments = Appointment::query()
            ->when(! $user->isSuperAdmin(), fn ($q) => $q->where('company_id', $user->company_id))
            // Employee without manage/checkout rights only ever sees their
            // own bookings, mirroring the schedules self-service policy.
            ->when(! $canSeeAll, fn ($q) => $q->where('user_id', $user->id))
            ->whereDate('starts_at', $date)
            ->with(['staff', 'service', 'branch'])
            ->orderBy('starts_at')
            ->get();

        return view('appointments.index', compact('appointments', 'date'));
    }

    public function create(Request $request): View
    {
        $user = $request->user();

        if ($user->isSuperAdmin()) {
            throw new HttpException(403, 'Appointments belong to a company. Log in as a company user to book them.');
        }

        $branches = $user->branch_id
            ? collect()
            : Branch::where('company_id', $user->company_id)->where('is_active', true)->get();

        $branchId = $user->branch_id ?: $request->integer('branch_id') ?: null;

        $services = Service::where('company_id', $user->company_id)->where('is_active', true)->orderBy('name')->get();
        $serviceId = $request->integer('service_id') ?: null;
        $service = $serviceId ? $services->firstWhere('id', $serviceId) : null;

        $staffOptions = User::where('company_id', $user->company_id)
            ->whereHas('staffProfile', fn ($q) => $q->where('is_bookable', true))
            ->when($service, fn ($q) => $q->whereHas('qualifiedServices', fn ($s) => $s->where('services.id', $service->id)))
            ->orderBy('name')
            ->get();

        $staffId = $request->integer('user_id') ?: null;
        $staff = $staffId ? $staffOptions->firstWhere('id', $staffId) : null;

        $date = $request->filled('date') ? Carbon::parse($request->input('date')) : Carbon::today();

        $slots = ($staff && $service)
            ? AvailabilityChecker::availableSlots($staff, $service, $date)
            : [];

        $customers = Customer::where('company_id', $user->company_id)->where('is_active', true)->orderBy('name')->get();
        $selectedCustomerId = $request->integer('customer_id') ?: null;

        return view('appointments.create', compact(
            'branches', 'branchId', 'services', 'service', 'staffOptions', 'staff', 'date', 'slots',
            'customers', 'selectedCustomerId'
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user->isSuperAdmin()) {
            throw new HttpException(403, 'Appointments belong to a company. Log in as a company user to book them.');
        }

        $data = $request->validate([
            'branch_id' => ['required', 'exists:branches,id'],
            'service_id' => ['required', 'exists:services,id'],
            'user_id' => ['required', 'exists:users,id'],
            'date' => ['required', 'date'],
            'time' => ['required', 'date_format:H:i'],
            'customer_id' => ['nullable', 'exists:customers,id'],
            'customer_name' => ['nullable', 'string', 'max:255'],
            'customer_phone' => ['nullable', 'string', 'max:50'],
            'notes' => ['nullable', 'string'],
        ]);

        // Every referenced record is re-fetched scoped to this user's own
        // company — an id for another tenant's branch/service/staff member
        // is rejected with a 404 rather than silently trusted.
        $branch = Branch::where('company_id', $user->company_id)->findOrFail($data['branch_id']);
        $service = Service::where('company_id', $user->company_id)->findOrFail($data['service_id']);
        $staff = User::where('company_id', $user->company_id)->findOrFail($data['user_id']);
        $customer = ! empty($data['customer_id'])
            ? Customer::where('company_id', $user->company_id)->find($data['customer_id'])
            : null;

        $startsAt = Carbon::parse($data['date'].' '.$data['time']);
        $endsAt = $startsAt->copy()->addMinutes($service->duration_minutes);

        if (! AvailabilityChecker::isSlotAvailable($staff, $startsAt, $endsAt)) {
            return back()->withInput()->withErrors([
                'time' => 'That slot is no longer available. Please choose another time.',
            ]);
        }

        $appointment = Appointment::create([
            'company_id' => $user->company_id,
            'branch_id' => $branch->id,
            'user_id' => $staff->id,
            'service_id' => $service->id,
            'customer_id' => $customer?->id,
            'customer_name' => $customer?->name ?? $data['customer_name'] ?? null,
            'customer_phone' => $customer?->phone ?? $data['customer_phone'] ?? null,
            'starts_at' => $startsAt,
            'ends_at' => $endsAt,
            'status' => 'booked',
            'notes' => $data['notes'] ?? null,
            'created_by' => $user->id,
        ]);

        return redirect()->route('appointments.show', $appointment)->with('status', 'Appointment booked.');
    }

    public function show(Request $request, Appointment $appointment): View
    {
        $this->authorizeAccess($request, $appointment);

        $appointment->load(['staff', 'service', 'branch', 'sale']);

        return view('appointments.show', compact('appointment'));
    }

    public function updateStatus(Request $request, Appointment $appointment): RedirectResponse
    {
        $this->authorizeAccess($request, $appointment, allowSelf: false, requiredPermission: 'appointments.update');

        $data = $request->validate([
            'status' => ['required', 'in:booked,confirmed,completed,cancelled,no_show'],
        ]);

        $appointment->update(['status' => $data['status']]);

        return redirect()->route('appointments.show', $appointment)->with('status', 'Appointment updated.');
    }

    public function checkout(Request $request, Appointment $appointment): RedirectResponse
    {
        $this->authorizeAccess($request, $appointment, allowSelf: false, requiredPermission: 'appointments.checkout');

        if ($appointment->sale_id) {
            return redirect()->route('sales.show', $appointment->sale_id);
        }

        $data = $request->validate([
            'payment_method' => ['required', 'in:cash,card,other'],
            'discount_amount' => ['nullable', 'numeric', 'min:0'],
            'tax_amount' => ['nullable', 'numeric', 'min:0'],
        ]);

        $sale = DB::transaction(function () use ($appointment, $data, $request) {
            $service = $appointment->service;
            $subtotal = number_format((float) $service->price, 2, '.', '');
            $discount = number_format((float) ($data['discount_amount'] ?? 0), 2, '.', '');
            $tax = number_format((float) ($data['tax_amount'] ?? 0), 2, '.', '');
            $total = bcadd(bcsub($subtotal, $discount, 2), $tax, 2);

            $sale = Sale::create([
                'company_id' => $appointment->company_id,
                'branch_id' => $appointment->branch_id,
                'customer_id' => $appointment->customer_id,
                'user_id' => $request->user()->id,
                'reference' => 'SALE-'.strtoupper(Str::random(8)),
                'customer_name' => $appointment->customer_name,
                'customer_phone' => $appointment->customer_phone,
                'subtotal' => $subtotal,
                'discount_amount' => $discount,
                'tax_amount' => $tax,
                'total_amount' => $total,
                'payment_method' => $data['payment_method'],
                'status' => 'paid',
                'sold_at' => now(),
            ]);

            $sale->items()->create([
                'service_id' => $service->id,
                'service_name' => $service->name,
                'unit_price' => $service->price,
                'quantity' => 1,
                'line_total' => $subtotal,
            ]);

            $appointment->update(['status' => 'completed', 'sale_id' => $sale->id]);

            return $sale;
        });

        return redirect()->route('sales.show', $sale)->with('status', 'Appointment checked out.');
    }

    private function authorizeAccess(Request $request, Appointment $appointment, bool $allowSelf = true, ?string $requiredPermission = null): void
    {
        $user = $request->user();

        if (! $user->hasCompanyAccess($appointment->company_id)) {
            throw new HttpException(403, 'You do not have access to this appointment.');
        }

        if ($user->isSuperAdmin()) {
            return;
        }

        // Viewing your own appointment is always allowed (self-service),
        // same pattern as schedules. Viewing/acting on someone else's
        // requires the specific permission passed in, or appointments.update
        // by default — the base appointments.view permission alone (which
        // Employee/Cashier hold just to see their own agenda) is not
        // enough to browse a colleague's appointments.
        if ($allowSelf && $appointment->user_id === $user->id) {
            return;
        }

        if ($requiredPermission) {
            if ($user->can($requiredPermission)) {
                return;
            }
        } elseif ($user->can('appointments.update') || $user->can('appointments.checkout')) {
            return;
        }

        throw new HttpException(403, 'You do not have access to this appointment.');
    }
}
