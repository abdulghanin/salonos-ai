<?php

namespace App\Console\Commands;

use App\Models\AppointmentSeries;
use App\Support\RecurringAppointmentGenerator;
use Illuminate\Console\Command;

class ExtendRecurringAppointments extends Command
{
    protected $signature = 'appointments:extend-series {--weeks=8 : How many weeks ahead each active series should be generated}';

    protected $description = 'Top up generated Appointment rows for every active recurring series, on a rolling horizon';

    public function handle(): int
    {
        $weeks = (int) $this->option('weeks');
        $until = now()->addWeeks($weeks);

        $series = AppointmentSeries::where('status', 'active')->get();

        $totalCreated = 0;
        $totalSkipped = 0;

        foreach ($series as $s) {
            $result = RecurringAppointmentGenerator::generate($s, $until);
            $totalCreated += $result['created'];
            $totalSkipped += $result['skipped_conflict'];

            if ($result['created'] > 0 || $result['skipped_conflict'] > 0) {
                $this->line("Series #{$s->id}: {$result['created']} created, {$result['skipped_conflict']} skipped (conflict).");
            }
        }

        $this->info("Done. {$series->count()} active series checked, {$totalCreated} appointment(s) created, {$totalSkipped} skipped due to conflicts.");

        return self::SUCCESS;
    }
}
