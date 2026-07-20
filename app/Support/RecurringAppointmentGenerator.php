<?php

namespace App\Support;

use App\Models\Appointment;
use App\Models\AppointmentSeries;
use Illuminate\Support\Carbon;

/**
 * Generates the actual Appointment rows for a recurring series, up to a
 * given horizon date. Occurrence dates are always computed as an offset
 * from the series' own starts_on date (rather than repeatedly advancing a
 * cursor), so repeated calls never drift and are naturally idempotent —
 * an occurrence that already has an Appointment row is simply skipped.
 */
class RecurringAppointmentGenerator
{
    public static function generate(AppointmentSeries $series, Carbon $until): array
    {
        $created = 0;
        $skippedConflict = 0;
        $skippedExisting = 0;

        $staff = $series->staff;
        $service = $series->service;

        for ($n = 0; $n <= 520; $n++) {
            $occurrenceDate = self::occurrenceDate($series, $n);

            if ($occurrenceDate->gt($until)) {
                break;
            }

            if ($series->ends_on && $occurrenceDate->gt($series->ends_on)) {
                break;
            }

            $startsAt = $occurrenceDate->copy()->setTimeFromTimeString($series->time);
            $endsAt = $startsAt->copy()->addMinutes($service->duration_minutes);

            $alreadyExists = Appointment::where('series_id', $series->id)
                ->whereDate('starts_at', $startsAt->toDateString())
                ->exists();

            if ($alreadyExists) {
                $skippedExisting++;

                continue;
            }

            if (! AvailabilityChecker::isSlotAvailable($staff, $startsAt, $endsAt)) {
                $skippedConflict++;

                continue;
            }

            Appointment::create([
                'company_id' => $series->company_id,
                'branch_id' => $series->branch_id,
                'user_id' => $series->user_id,
                'service_id' => $series->service_id,
                'customer_id' => $series->customer_id,
                'series_id' => $series->id,
                'customer_name' => $series->customer_name,
                'customer_phone' => $series->customer_phone,
                'starts_at' => $startsAt,
                'ends_at' => $endsAt,
                'status' => 'booked',
                'notes' => $series->notes,
                'created_by' => $series->created_by,
            ]);

            $created++;
        }

        return [
            'created' => $created,
            'skipped_conflict' => $skippedConflict,
            'skipped_existing' => $skippedExisting,
        ];
    }

    private static function occurrenceDate(AppointmentSeries $series, int $n): Carbon
    {
        return match ($series->frequency) {
            'weekly' => $series->starts_on->copy()->addDays(7 * $n),
            'biweekly' => $series->starts_on->copy()->addDays(14 * $n),
            'monthly' => $series->starts_on->copy()->addMonthsNoOverflow($n),
        };
    }
}
