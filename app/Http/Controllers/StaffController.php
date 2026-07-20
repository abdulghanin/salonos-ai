<?php

namespace App\Http\Controllers;

use App\Models\Service;
use App\Models\StaffProfile;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpKernel\Exception\HttpException;

class StaffController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        $staff = User::query()
            ->when(! $user->isSuperAdmin(), fn ($q) => $q->where('company_id', $user->company_id))
            ->whereDoesntHave('roles', fn ($q) => $q->where('name', 'Customer'))
            ->with(['staffProfile', 'branch'])
            ->orderBy('name')
            ->paginate(20);

        return view('staff.index', compact('staff'));
    }

    public function edit(Request $request, User $staffMember): View
    {
        $this->authorizeStaffAccess($request, $staffMember);

        $services = Service::where('company_id', $staffMember->company_id)
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        $qualifiedServiceIds = $staffMember->qualifiedServices->pluck('id')->all();

        return view('staff.edit', [
            'staffMember' => $staffMember,
            'profile' => $staffMember->staffProfile,
            'services' => $services,
            'qualifiedServiceIds' => $qualifiedServiceIds,
        ]);
    }

    public function update(Request $request, User $staffMember): RedirectResponse
    {
        $this->authorizeStaffAccess($request, $staffMember);

        $data = $request->validate([
            'title' => ['nullable', 'string', 'max:255'],
            'bio' => ['nullable', 'string'],
            'color' => ['nullable', 'string', 'max:7'],
            'hire_date' => ['nullable', 'date'],
            'services' => ['array'],
            'services.*' => ['exists:services,id'],
        ]);

        StaffProfile::updateOrCreate(
            ['user_id' => $staffMember->id],
            [
                'company_id' => $staffMember->company_id,
                'title' => $data['title'] ?? null,
                'bio' => $data['bio'] ?? null,
                'color' => $data['color'] ?? null,
                'hire_date' => $data['hire_date'] ?? null,
                'is_bookable' => $request->boolean('is_bookable', true),
            ]
        );

        // Only ever attach services that belong to this staff member's own
        // company — same "never trust the submitted id" rule as the rest
        // of the app.
        $validServiceIds = Service::where('company_id', $staffMember->company_id)
            ->whereIn('id', $data['services'] ?? [])
            ->pluck('id');

        $staffMember->qualifiedServices()->sync($validServiceIds);

        return redirect()->route('staff.index')->with('status', 'Staff profile updated.');
    }

    private function authorizeStaffAccess(Request $request, User $staffMember): void
    {
        if (! $request->user()->hasCompanyAccess($staffMember->company_id) || is_null($staffMember->company_id)) {
            throw new HttpException(403, 'You do not have access to this staff member.');
        }
    }
}
