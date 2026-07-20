<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\Branch;
use App\Models\Company;
use App\Models\Customer;
use App\Models\Service;
use App\Models\User;
use App\Support\AvailabilityChecker;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Fully public, unauthenticated booking flow — anyone with a company's
 * booking link can land here and book themselves in, with no account and
 * no permission checks. Everything downstream of company/branch/service/
 * staff selection is re-validated server-side and scoped to that one
 * company, exactly like every authenticated controller in this app; a
 * public visitor is just a "user" with no company_id of their own and
 * zero trust placed in anything they submit.
 */
class PublicBookingController extends Controller
{
    public function show(Request $request, Company $company): View
    {
        abort_unless($company->is_active, 404);

        $branches = Branch::where('company_id', $company->id)->where('is_active', true)->get();
        abort_if($branches->isEmpty(), 404, 'This company is not currently accepting online bookings.');

        $branchId = $request->integer('branch_id') ?: ($branches->count() === 1 ? $branches->first()->id : null);

        $services = Service::where('company_id', $company->id)->where('is_active', true)->orderBy('name')->get();
        $serviceId = $request->integer('service_id') ?: null;
        $service = $serviceId ? $services->firstWhere('id', $serviceId) : null;

        $staffOptions = User::where('company_id', $company->id)
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->whereHas('staffProfile', fn ($q) => $q->where('is_bookable', true))
            ->when($service, fn ($q) => $q->whereHas('qualifiedServices', fn ($s) => $s->where('services.id', $service->id)))
            ->orderBy('name')
            ->get();

        $staffId = $request->integer('user_id') ?: null;
        $staff = $staffId ? $staffOptions->firstWhere('id', $staffId) : null;

        $date = $request->filled('date') ? Carbon::parse($request->input('date')) : Carbon::today();

        $slots = ($staff && $service) ? AvailabilityChecker::availableSlots($staff, $service, $date) : [];

        return view('public.booking.show', compact(
            'company', 'branches', 'branchId', 'services', 'service',
            'staffOptions', 'staff', 'date', 'slots'
        ));
    }

    public function store(Request $request, Company $company): RedirectResponse
    {
        abort_unless($company->is_active, 404);

        $data = $request->validate([
            'branch_id' => ['required', 'exists:branches,id'],
            'service_id' => ['required', 'exists:services,id'],
            'user_id' => ['required', 'exists:users,id'],
            'date' => ['required', 'date', 'after_or_equal:today'],
            'time' => ['required', 'date_format:H:i'],
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:255'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        // Every id is re-scoped to THIS company, regardless of what was
        // submitted — a public form is the least trusted input surface in
        // the whole app, so nothing here is taken on faith.
        $branch = Branch::where('company_id', $company->id)->findOrFail($data['branch_id']);
        $service = Service::where('company_id', $company->id)->findOrFail($data['service_id']);
        $staff = User::where('company_id', $company->id)->findOrFail($data['user_id']);

        $startsAt = Carbon::parse($data['date'].' '.$data['time']);
        $endsAt = $startsAt->copy()->addMinutes($service->duration_minutes);

        if ($startsAt->isPast() || ! AvailabilityChecker::isSlotAvailable($staff, $startsAt, $endsAt)) {
            return back()->withInput()->withErrors([
                'time' => 'That slot is no longer available. Please choose another time.',
            ]);
        }

        // Find-or-create by phone within this company, so a repeat visitor
        // booking again doesn't spawn a duplicate customer record. Name is
        // refreshed each time in case it's changed or was a typo before.
        $customer = Customer::updateOrCreate(
            ['company_id' => $company->id, 'phone' => $data['phone']],
            ['name' => $data['name'], 'email' => $data['email'] ?? null]
        );

        $appointment = Appointment::create([
            'company_id' => $company->id,
            'branch_id' => $branch->id,
            'user_id' => $staff->id,
            'service_id' => $service->id,
            'customer_id' => $customer->id,
            'customer_name' => $customer->name,
            'customer_phone' => $customer->phone,
            'starts_at' => $startsAt,
            'ends_at' => $endsAt,
            'status' => 'booked',
            'notes' => $data['notes'] ?? null,
            'created_by' => null,
            'public_token' => (string) Str::uuid(),
        ]);

        return redirect()->route('public-booking.confirmation', [$company, $appointment->public_token]);
    }

    public function confirmation(Company $company, string $token): View
    {
        $appointment = Appointment::where('company_id', $company->id)
            ->where('public_token', $token)
            ->with(['service', 'staff', 'branch'])
            ->firstOrFail();

        return view('public.booking.confirmation', compact('company', 'appointment'));
    }

    public function cancel(Request $request, Company $company, string $token): RedirectResponse
    {
        $appointment = Appointment::where('company_id', $company->id)
            ->where('public_token', $token)
            ->firstOrFail();

        if (! $appointment->isCancellable() || $appointment->starts_at->isPast()) {
            return back()->withErrors(['appointment' => 'This appointment can no longer be cancelled online.']);
        }

        $appointment->update(['status' => 'cancelled']);

        return redirect()
            ->route('public-booking.confirmation', [$company, $token])
            ->with('status', 'Your appointment has been cancelled.');
    }
}
