<?php

namespace App\Support;

use App\Models\Appointment;
use App\Models\Service;
use App\Models\StaffTimeOff;
use App\Models\User;
use Illuminate\Support\Carbon;

/**
 * Single source of truth for "can this staff member do this service at
 * this time?" — used by the one-off booking flow, the recurring series
 * generator, and the extend-series artisan command, so a slot that's
 * valid in one place is valid (or invalid) everywhere consistently.
 */
class AvailabilityChecker
{
    public static function isSlotAvailable(User $staff, Carbon $startsAt, Carbon $endsAt, ?int $ignoreAppointmentId = null): bool
    {
        $workingHour = $staff->workingHours()->where('day_of_week', $startsAt->dayOfWeek)->first();

        if (! $workingHour || $workingHour->is_off || ! $workingHour->start_time || ! $workingHour->end_time) {
            return false;
        }

        $shiftStart = $startsAt->copy()->setTimeFromTimeString($workingHour->start_time);
        $shiftEnd = $startsAt->copy()->setTimeFromTimeString($workingHour->end_time);

        if ($startsAt->lt($shiftStart) || $endsAt->gt($shiftEnd)) {
            return false;
        }

        $overlapsTimeOff = StaffTimeOff::where('user_id', $staff->id)
            ->where('starts_at', '<', $endsAt)
            ->where('ends_at', '>', $startsAt)
            ->exists();

        if ($overlapsTimeOff) {
            return false;
        }

        $overlapsAppointment = Appointment::where('user_id', $staff->id)
            ->whereNotIn('status', ['cancelled', 'no_show'])
            ->when($ignoreAppointmentId, fn ($q) => $q->where('id', '!=', $ignoreAppointmentId))
            ->where('starts_at', '<', $endsAt)
            ->where('ends_at', '>', $startsAt)
            ->exists();

        return ! $overlapsAppointment;
    }

    /**
     * 15-minute-step slots across the staff member's shift for that
     * weekday, filtered to ones where the full service duration fits and
     * doesn't conflict with anything.
     */
    public static function availableSlots(User $staff, Service $service, Carbon $date): array
    {
        $workingHour = $staff->workingHours->firstWhere('day_of_week', $date->dayOfWeek);

        if (! $workingHour || $workingHour->is_off || ! $workingHour->start_time || ! $workingHour->end_time) {
            return [];
        }

        $shiftStart = $date->copy()->setTimeFromTimeString($workingHour->start_time);
        $shiftEnd = $date->copy()->setTimeFromTimeString($workingHour->end_time);

        $slots = [];
        $cursor = $shiftStart->copy();

        while ($cursor->copy()->addMinutes($service->duration_minutes)->lte($shiftEnd)) {
            $slotEnd = $cursor->copy()->addMinutes($service->duration_minutes);

            if (self::isSlotAvailable($staff, $cursor, $slotEnd)) {
                $slots[] = $cursor->format('H:i');
            }

            $cursor->addMinutes(15);
        }

        return $slots;
    }
}
