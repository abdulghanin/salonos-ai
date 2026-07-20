<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\AppointmentSeries;
use App\Models\Branch;
use App\Models\Company;
use App\Models\Service;
use App\Models\StaffWorkingHour;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class RecurringAppointmentsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    private function registrar(): PermissionRegistrar
    {
        return app(PermissionRegistrar::class);
    }

    private function companyAdmin(): User
    {
        return User::where('email', 'admin@salonos.com')->firstOrFail();
    }

    /**
     * A staff member who is open every day of the week, 09:00-17:00 —
     * removes shift constraints as a variable so tests focus on the
     * recurrence math and conflict detection.
     */
    private function makeAlwaysOpenStaff(): User
    {
        $admin = $this->companyAdmin();
        $branch = Branch::where('company_id', $admin->company_id)->first();
        $this->registrar()->setPermissionsTeamId($admin->company_id);

        $staff = User::create([
            'company_id' => $admin->company_id,
            'branch_id' => $branch->id,
            'name' => 'Recurring Stylist '.uniqid(),
            'email' => 'stylist-'.uniqid().'@salonos.com',
            'password' => bcrypt('password'),
        ]);
        $staff->assignRole('Employee');
        $staff->staffProfile()->create(['company_id' => $admin->company_id, 'is_bookable' => true]);

        foreach (range(0, 6) as $day) {
            StaffWorkingHour::create([
                'user_id' => $staff->id, 'company_id' => $admin->company_id, 'day_of_week' => $day,
                'is_off' => false, 'start_time' => '09:00', 'end_time' => '17:00',
            ]);
        }

        return $staff;
    }

    /** @test */
    public function creating_a_weekly_series_generates_appointments_across_the_horizon(): void
    {
        $admin = $this->companyAdmin();
        $branch = Branch::where('company_id', $admin->company_id)->first();
        $staff = $this->makeAlwaysOpenStaff();

        $this->registrar()->setPermissionsTeamId($admin->company_id);
        $service = Service::create(['company_id' => $admin->company_id, 'name' => 'Weekly Cut', 'duration_minutes' => 30, 'price' => 25]);

        $startsOn = Carbon::now()->addDay();

        $response = $this->actingAs($admin)->post(route('appointment-series.store'), [
            'branch_id' => $branch->id,
            'service_id' => $service->id,
            'user_id' => $staff->id,
            'frequency' => 'weekly',
            'time' => '10:00',
            'starts_on' => $startsOn->toDateString(),
            'customer_name' => 'Regular Customer',
        ]);

        $series = AppointmentSeries::firstOrFail();
        $response->assertRedirect(route('appointment-series.show', $series));

        // 8-week horizon, weekly cadence -> 8 or 9 occurrences depending on
        // exact day boundary; at minimum a solid run of weekly bookings.
        $count = Appointment::where('series_id', $series->id)->count();
        $this->assertGreaterThanOrEqual(7, $count);

        $this->assertDatabaseHas('appointments', [
            'series_id' => $series->id,
            'customer_name' => 'Regular Customer',
        ]);

        // Every generated appointment must be exactly 7 days apart.
        $dates = Appointment::where('series_id', $series->id)->orderBy('starts_at')->pluck('starts_at');
        for ($i = 1; $i < $dates->count(); $i++) {
            $this->assertEquals(7, $dates[$i - 1]->diffInDays($dates[$i]));
        }
    }

    /** @test */
    public function monthly_series_lands_on_the_same_day_each_month(): void
    {
        $admin = $this->companyAdmin();
        $branch = Branch::where('company_id', $admin->company_id)->first();
        $staff = $this->makeAlwaysOpenStaff();

        $this->registrar()->setPermissionsTeamId($admin->company_id);
        $service = Service::create(['company_id' => $admin->company_id, 'name' => 'Monthly Color', 'duration_minutes' => 60, 'price' => 80]);

        // Near-term start date so at least one occurrence lands inside the
        // 8-week horizon, but capped at day 28 so Carbon's no-overflow
        // month math never clamps it to a different day in a shorter month.
        $startsOn = Carbon::now()->addDays(2);
        if ($startsOn->day > 28) {
            $startsOn = $startsOn->copy()->addMonthNoOverflow()->startOfMonth()->addDays(4);
        }

        $this->actingAs($admin)->post(route('appointment-series.store'), [
            'branch_id' => $branch->id,
            'service_id' => $service->id,
            'user_id' => $staff->id,
            'frequency' => 'monthly',
            'time' => '14:00',
            'starts_on' => $startsOn->toDateString(),
        ]);

        $series = AppointmentSeries::firstOrFail();
        $dates = Appointment::where('series_id', $series->id)->orderBy('starts_at')->pluck('starts_at');

        // An 8-week horizon on a monthly cadence produces at least the
        // first occurrence (a second, ~1 month later, if it still falls
        // inside the horizon).
        $this->assertGreaterThanOrEqual(1, $dates->count());
        foreach ($dates as $date) {
            $this->assertEquals($startsOn->day, $date->day);
        }
    }

    /** @test */
    public function conflicting_occurrences_are_skipped_not_double_booked(): void
    {
        $admin = $this->companyAdmin();
        $branch = Branch::where('company_id', $admin->company_id)->first();
        $staff = $this->makeAlwaysOpenStaff();

        $this->registrar()->setPermissionsTeamId($admin->company_id);
        $service = Service::create(['company_id' => $admin->company_id, 'name' => 'Cut', 'duration_minutes' => 30, 'price' => 20]);

        $startsOn = Carbon::now()->addDays(7); // second occurrence will land here

        // Pre-book that exact slot with something else, so the series'
        // second occurrence should be skipped as a conflict.
        Appointment::create([
            'company_id' => $admin->company_id, 'branch_id' => $branch->id, 'user_id' => $staff->id,
            'service_id' => $service->id, 'starts_at' => $startsOn->copy()->setTime(10, 0),
            'ends_at' => $startsOn->copy()->setTime(10, 30), 'status' => 'booked',
        ]);

        $this->actingAs($admin)->post(route('appointment-series.store'), [
            'branch_id' => $branch->id,
            'service_id' => $service->id,
            'user_id' => $staff->id,
            'frequency' => 'weekly',
            'time' => '10:00',
            'starts_on' => $startsOn->copy()->subDays(7)->toDateString(),
        ]);

        $series = AppointmentSeries::firstOrFail();

        // Only 1 appointment belongs to the series at that conflicted date
        // (the pre-existing one does not), so the series generated one
        // fewer than a full run — never a double booking at that slot.
        $overlapping = Appointment::where('user_id', $staff->id)
            ->whereDate('starts_at', $startsOn->toDateString())
            ->count();
        $this->assertEquals(1, $overlapping);

        $seriesAppointmentOnConflictDate = Appointment::where('series_id', $series->id)
            ->whereDate('starts_at', $startsOn->toDateString())
            ->count();
        $this->assertEquals(0, $seriesAppointmentOnConflictDate);
    }

    /** @test */
    public function cancelling_a_series_cancels_future_appointments_only(): void
    {
        $admin = $this->companyAdmin();
        $branch = Branch::where('company_id', $admin->company_id)->first();
        $staff = $this->makeAlwaysOpenStaff();

        $this->registrar()->setPermissionsTeamId($admin->company_id);
        $service = Service::create(['company_id' => $admin->company_id, 'name' => 'Cut', 'duration_minutes' => 30, 'price' => 20]);

        $series = AppointmentSeries::create([
            'company_id' => $admin->company_id, 'branch_id' => $branch->id, 'user_id' => $staff->id,
            'service_id' => $service->id, 'frequency' => 'weekly', 'time' => '10:00',
            'starts_on' => now()->subWeeks(2), 'status' => 'active', 'created_by' => $admin->id,
        ]);

        $pastCompleted = Appointment::create([
            'company_id' => $admin->company_id, 'branch_id' => $branch->id, 'user_id' => $staff->id,
            'service_id' => $service->id, 'series_id' => $series->id,
            'starts_at' => now()->subWeek(), 'ends_at' => now()->subWeek()->addMinutes(30), 'status' => 'completed',
        ]);

        $futureBooked = Appointment::create([
            'company_id' => $admin->company_id, 'branch_id' => $branch->id, 'user_id' => $staff->id,
            'service_id' => $service->id, 'series_id' => $series->id,
            'starts_at' => now()->addWeek(), 'ends_at' => now()->addWeek()->addMinutes(30), 'status' => 'booked',
        ]);

        $this->actingAs($admin)->put(route('appointment-series.update-status', $series), [
            'status' => 'cancelled',
        ])->assertRedirect(route('appointment-series.show', $series));

        $this->assertEquals('completed', $pastCompleted->fresh()->status);
        $this->assertEquals('cancelled', $futureBooked->fresh()->status);
        $this->assertEquals('cancelled', $series->fresh()->status);
    }

    /** @test */
    public function extend_series_command_is_idempotent_and_skips_paused_series(): void
    {
        $admin = $this->companyAdmin();
        $branch = Branch::where('company_id', $admin->company_id)->first();
        $staff = $this->makeAlwaysOpenStaff();

        $this->registrar()->setPermissionsTeamId($admin->company_id);
        $service = Service::create(['company_id' => $admin->company_id, 'name' => 'Cut', 'duration_minutes' => 30, 'price' => 20]);

        $activeSeries = AppointmentSeries::create([
            'company_id' => $admin->company_id, 'branch_id' => $branch->id, 'user_id' => $staff->id,
            'service_id' => $service->id, 'frequency' => 'weekly', 'time' => '10:00',
            'starts_on' => now()->addDay(), 'status' => 'active', 'created_by' => $admin->id,
        ]);

        $pausedSeries = AppointmentSeries::create([
            'company_id' => $admin->company_id, 'branch_id' => $branch->id, 'user_id' => $staff->id,
            'service_id' => $service->id, 'frequency' => 'weekly', 'time' => '11:00',
            'starts_on' => now()->addDay(), 'status' => 'paused', 'created_by' => $admin->id,
        ]);

        $this->artisan('appointments:extend-series')->assertSuccessful();

        $activeCount = Appointment::where('series_id', $activeSeries->id)->count();
        $this->assertGreaterThan(0, $activeCount);
        $this->assertEquals(0, Appointment::where('series_id', $pausedSeries->id)->count());

        // Running it again must not create duplicates for the same dates.
        $this->artisan('appointments:extend-series')->assertSuccessful();
        $this->assertEquals($activeCount, Appointment::where('series_id', $activeSeries->id)->count());
    }

    /** @test */
    public function cross_company_series_access_is_blocked(): void
    {
        $admin = $this->companyAdmin();

        $otherCompany = Company::create(['name' => 'Other Co', 'slug' => 'other-co-series', 'email' => 'other-series@salonos.com']);
        $otherBranch = Branch::create(['company_id' => $otherCompany->id, 'name' => 'Other Branch', 'code' => 'OTH']);

        $this->registrar()->setPermissionsTeamId($otherCompany->id);
        $foreignStaff = User::create([
            'company_id' => $otherCompany->id, 'branch_id' => $otherBranch->id,
            'name' => 'Foreign Stylist', 'email' => 'foreign-series@salonos.com', 'password' => bcrypt('password'),
        ]);
        $foreignService = Service::create(['company_id' => $otherCompany->id, 'name' => 'Foreign', 'duration_minutes' => 30, 'price' => 10]);

        $foreignSeries = AppointmentSeries::create([
            'company_id' => $otherCompany->id, 'branch_id' => $otherBranch->id, 'user_id' => $foreignStaff->id,
            'service_id' => $foreignService->id, 'frequency' => 'weekly', 'time' => '10:00',
            'starts_on' => now()->addDay(), 'status' => 'active',
        ]);

        $this->actingAs($admin)
            ->get(route('appointment-series.show', $foreignSeries))
            ->assertForbidden();
    }
}
