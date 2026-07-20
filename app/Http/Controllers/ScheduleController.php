<?php

namespace App\Http\Controllers;

use App\Models\StaffTimeOff;
use App\Models\StaffWorkingHour;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * Weekly working hours + time-off entries for one staff member.
 *
 * Access policy:
 *  - Every staff member can always view and edit their OWN schedule
 *    (self-service), even with only the base `schedules.view` permission.
 *  - Viewing or editing someone else's schedule additionally requires the
 *    `schedules.manage` permission plus normal company-isolation rules.
 */
class ScheduleController extends Controller
{
    public function edit(Request $request, User $staffMember): View
    {
        $this->authorize($request, $staffMember);

        $existing = $staffMember->workingHours->keyBy('day_of_week');
        $days = collect(StaffWorkingHour::DAYS)->map(function ($label, $day) use ($existing) {
            return $existing->get($day) ?? new StaffWorkingHour(['day_of_week' => $day, 'is_off' => true]);
        });

        $timeOff = $staffMember->timeOff;

        return view('schedules.edit', compact('staffMember', 'days', 'timeOff'));
    }

    public function updateWorkingHours(Request $request, User $staffMember): RedirectResponse
    {
        $this->authorize($request, $staffMember);

        $data = $request->validate([
            'days' => ['required', 'array'],
            'days.*.is_off' => ['nullable', 'boolean'],
            'days.*.start_time' => ['nullable', 'date_format:H:i'],
            'days.*.end_time' => ['nullable', 'date_format:H:i', 'after:days.*.start_time'],
        ]);

        foreach (range(0, 6) as $day) {
            $row = $data['days'][$day] ?? [];
            $isOff = ! empty($row['is_off']);

            StaffWorkingHour::updateOrCreate(
                ['user_id' => $staffMember->id, 'day_of_week' => $day],
                [
                    'company_id' => $staffMember->company_id,
                    'is_off' => $isOff,
                    'start_time' => $isOff ? null : ($row['start_time'] ?? null),
                    'end_time' => $isOff ? null : ($row['end_time'] ?? null),
                ]
            );
        }

        return redirect()->route('schedules.edit', $staffMember)->with('status', 'Working hours updated.');
    }

    public function storeTimeOff(Request $request, User $staffMember): RedirectResponse
    {
        $this->authorize($request, $staffMember);

        $data = $request->validate([
            'starts_at' => ['required', 'date'],
            'ends_at' => ['required', 'date', 'after:starts_at'],
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        $staffMember->timeOff()->create([
            'company_id' => $staffMember->company_id,
            'starts_at' => $data['starts_at'],
            'ends_at' => $data['ends_at'],
            'reason' => $data['reason'] ?? null,
        ]);

        return redirect()->route('schedules.edit', $staffMember)->with('status', 'Time off added.');
    }

    public function destroyTimeOff(Request $request, User $staffMember, StaffTimeOff $timeOff): RedirectResponse
    {
        $this->authorize($request, $staffMember);

        if ($timeOff->user_id !== $staffMember->id) {
            throw new HttpException(404);
        }

        $timeOff->delete();

        return redirect()->route('schedules.edit', $staffMember)->with('status', 'Time off removed.');
    }

    private function authorize(Request $request, User $staffMember): void
    {
        $authUser = $request->user();

        if (is_null($staffMember->company_id)) {
            throw new HttpException(403, 'This user has no schedule.');
        }

        if ($authUser->id === $staffMember->id) {
            return;
        }

        if ($authUser->can('schedules.manage') && $authUser->hasCompanyAccess($staffMember->company_id)) {
            return;
        }

        throw new HttpException(403, 'You do not have access to this schedule.');
    }
}
