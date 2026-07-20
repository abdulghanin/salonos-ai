<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Branch;
use App\Models\Company;
use App\Models\Service;
use App\Models\StaffTimeOff;
use App\Models\StaffWorkingHour;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class AppointmentsTest extends TestCase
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

    private function makeStaff(string $role, Branch $branch): User
    {
        $admin = $this->companyAdmin();
        $this->registrar()->setPermissionsTeamId($admin->company_id);

        $user = User::create([
            'company_id' => $admin->company_id,
            'branch_id' => $branch->id,
            'name' => $role.' Staff '.uniqid(),
            'email' => strtolower($role).'-'.uniqid().'@salonos.com',
            'password' => bcrypt('password'),
        ]);
        $user->assignRole($role);
        $user->staffProfile()->create(['company_id' => $admin->company_id, 'is_bookable' => true]);

        // Monday–Friday 09:00–17:00, weekends off.
        foreach (range(0, 6) as $day) {
            $isWeekday = $day >= 1 && $day <= 5;
            StaffWorkingHour::create([
                'user_id' => $user->id,
                'company_id' => $admin->company_id,
                'day_of_week' => $day,
                'is_off' => ! $isWeekday,
                'start_time' => $isWeekday ? '09:00' : null,
                'end_time' => $isWeekday ? '17:00' : null,
            ]);
        }

        return $user;
    }

    private function nextMonday(): Carbon
    {
        return Carbon::now()->next(Carbon::MONDAY);
    }

    /** @test */
    public function company_admin_can_book_an_appointment_within_working_hours(): void
    {
        $admin = $this->companyAdmin();
        $branch = Branch::where('company_id', $admin->company_id)->first();
        $stylist = $this->makeStaff('Employee', $branch);

        $this->registrar()->setPermissionsTeamId($admin->company_id);
        $service = Service::create([
            'company_id' => $admin->company_id, 'name' => 'Haircut', 'duration_minutes' => 30, 'price' => 20,
        ]);
        $stylist->qualifiedServices()->attach($service->id);

        $monday = $this->nextMonday();

        $response = $this->actingAs($admin)->post(route('appointments.store'), [
            'branch_id' => $branch->id,
            'service_id' => $service->id,
            'user_id' => $stylist->id,
            'date' => $monday->toDateString(),
            'time' => '10:00',
            'customer_name' => 'Jane Doe',
        ]);

        $appointment = Appointment::firstOrFail();
        $response->assertRedirect(route('appointments.show', $appointment));
        $this->assertEquals('booked', $appointment->status);
        $this->assertEquals($monday->copy()->setTime(10, 30)->toDateTimeString(), $appointment->ends_at->toDateTimeString());
    }

    /** @test */
    public function booking_outside_working_hours_is_rejected(): void
    {
        $admin = $this->companyAdmin();
        $branch = Branch::where('company_id', $admin->company_id)->first();
        $stylist = $this->makeStaff('Employee', $branch);

        $this->registrar()->setPermissionsTeamId($admin->company_id);
        $service = Service::create([
            'company_id' => $admin->company_id, 'name' => 'Haircut', 'duration_minutes' => 30, 'price' => 20,
        ]);

        $monday = $this->nextMonday();

        $this->actingAs($admin)->post(route('appointments.store'), [
            'branch_id' => $branch->id,
            'service_id' => $service->id,
            'user_id' => $stylist->id,
            'date' => $monday->toDateString(),
            'time' => '18:00', // shift ends at 17:00
        ])->assertSessionHasErrors('time');

        $this->assertDatabaseCount('appointments', 0);
    }

    /** @test */
    public function double_booking_the_same_staff_member_is_rejected(): void
    {
        $admin = $this->companyAdmin();
        $branch = Branch::where('company_id', $admin->company_id)->first();
        $stylist = $this->makeStaff('Employee', $branch);

        $this->registrar()->setPermissionsTeamId($admin->company_id);
        $service = Service::create([
            'company_id' => $admin->company_id, 'name' => 'Haircut', 'duration_minutes' => 30, 'price' => 20,
        ]);

        $monday = $this->nextMonday();

        Appointment::create([
            'company_id' => $admin->company_id,
            'branch_id' => $branch->id,
            'user_id' => $stylist->id,
            'service_id' => $service->id,
            'starts_at' => $monday->copy()->setTime(10, 0),
            'ends_at' => $monday->copy()->setTime(10, 30),
            'status' => 'booked',
        ]);

        $this->actingAs($admin)->post(route('appointments.store'), [
            'branch_id' => $branch->id,
            'service_id' => $service->id,
            'user_id' => $stylist->id,
            'date' => $monday->toDateString(),
            'time' => '10:15', // overlaps the existing 10:00-10:30 appointment
        ])->assertSessionHasErrors('time');

        $this->assertDatabaseCount('appointments', 1);
    }

    /** @test */
    public function time_off_blocks_booking(): void
    {
        $admin = $this->companyAdmin();
        $branch = Branch::where('company_id', $admin->company_id)->first();
        $stylist = $this->makeStaff('Employee', $branch);

        $this->registrar()->setPermissionsTeamId($admin->company_id);
        $service = Service::create([
            'company_id' => $admin->company_id, 'name' => 'Haircut', 'duration_minutes' => 30, 'price' => 20,
        ]);

        $monday = $this->nextMonday();

        StaffTimeOff::create([
            'user_id' => $stylist->id,
            'company_id' => $admin->company_id,
            'starts_at' => $monday->copy()->setTime(9, 0),
            'ends_at' => $monday->copy()->setTime(12, 0),
            'reason' => 'Dentist',
        ]);

        $this->actingAs($admin)->post(route('appointments.store'), [
            'branch_id' => $branch->id,
            'service_id' => $service->id,
            'user_id' => $stylist->id,
            'date' => $monday->toDateString(),
            'time' => '10:00',
        ])->assertSessionHasErrors('time');

        $this->assertDatabaseCount('appointments', 0);
    }

    /** @test */
    public function staff_member_can_view_their_own_appointment_but_not_a_colleagues(): void
    {
        $admin = $this->companyAdmin();
        $branch = Branch::where('company_id', $admin->company_id)->first();
        $stylist = $this->makeStaff('Employee', $branch);
        $otherStylist = $this->makeStaff('Employee', $branch);

        $this->registrar()->setPermissionsTeamId($admin->company_id);
        $service = Service::create([
            'company_id' => $admin->company_id, 'name' => 'Haircut', 'duration_minutes' => 30, 'price' => 20,
        ]);

        $ownAppointment = Appointment::create([
            'company_id' => $admin->company_id, 'branch_id' => $branch->id, 'user_id' => $stylist->id,
            'service_id' => $service->id, 'starts_at' => now()->addDay(), 'ends_at' => now()->addDay()->addMinutes(30),
            'status' => 'booked',
        ]);

        $othersAppointment = Appointment::create([
            'company_id' => $admin->company_id, 'branch_id' => $branch->id, 'user_id' => $otherStylist->id,
            'service_id' => $service->id, 'starts_at' => now()->addDay(), 'ends_at' => now()->addDay()->addMinutes(30),
            'status' => 'booked',
        ]);

        $this->actingAs($stylist)->get(route('appointments.show', $ownAppointment))->assertOk();
        $this->actingAs($stylist)->get(route('appointments.show', $othersAppointment))->assertForbidden();
    }

    /** @test */
    public function checking_out_an_appointment_creates_a_sale_and_completes_it(): void
    {
        $admin = $this->companyAdmin();
        $branch = Branch::where('company_id', $admin->company_id)->first();
        $stylist = $this->makeStaff('Employee', $branch);
        $cashier = $this->makeStaff('Cashier', $branch);

        $this->registrar()->setPermissionsTeamId($admin->company_id);
        $service = Service::create([
            'company_id' => $admin->company_id, 'name' => 'Haircut', 'duration_minutes' => 30, 'price' => 20,
        ]);

        $appointment = Appointment::create([
            'company_id' => $admin->company_id, 'branch_id' => $branch->id, 'user_id' => $stylist->id,
            'service_id' => $service->id, 'starts_at' => now()->addDay(), 'ends_at' => now()->addDay()->addMinutes(30),
            'status' => 'confirmed',
        ]);

        $response = $this->actingAs($cashier)->post(route('appointments.checkout', $appointment), [
            'payment_method' => 'card',
        ]);

        $appointment->refresh();
        $response->assertRedirect(route('sales.show', $appointment->sale_id));
        $this->assertEquals('completed', $appointment->status);
        $this->assertNotNull($appointment->sale_id);
        $this->assertEquals(20.00, (float) $appointment->sale->total_amount);
    }

    /** @test */
    public function employee_cannot_checkout_an_appointment(): void
    {
        $admin = $this->companyAdmin();
        $branch = Branch::where('company_id', $admin->company_id)->first();
        $stylist = $this->makeStaff('Employee', $branch);

        $this->registrar()->setPermissionsTeamId($admin->company_id);
        $service = Service::create([
            'company_id' => $admin->company_id, 'name' => 'Haircut', 'duration_minutes' => 30, 'price' => 20,
        ]);

        $appointment = Appointment::create([
            'company_id' => $admin->company_id, 'branch_id' => $branch->id, 'user_id' => $stylist->id,
            'service_id' => $service->id, 'starts_at' => now()->addDay(), 'ends_at' => now()->addDay()->addMinutes(30),
            'status' => 'confirmed',
        ]);

        $this->actingAs($stylist)
            ->post(route('appointments.checkout', $appointment), ['payment_method' => 'cash'])
            ->assertForbidden();
    }

    /** @test */
    public function cross_company_appointment_access_is_blocked(): void
    {
        $admin = $this->companyAdmin();

        $otherCompany = Company::create(['name' => 'Other Co', 'slug' => 'other-co-appt', 'email' => 'other-appt@salonos.com']);
        $otherBranch = Branch::create(['company_id' => $otherCompany->id, 'name' => 'Other Branch', 'code' => 'OTH']);

        $this->registrar()->setPermissionsTeamId($otherCompany->id);
        $foreignStaff = User::create([
            'company_id' => $otherCompany->id, 'branch_id' => $otherBranch->id,
            'name' => 'Foreign Stylist', 'email' => 'foreign-stylist@salonos.com', 'password' => bcrypt('password'),
        ]);
        $foreignService = Service::create([
            'company_id' => $otherCompany->id, 'name' => 'Foreign Service', 'duration_minutes' => 30, 'price' => 10,
        ]);

        $foreignAppointment = Appointment::create([
            'company_id' => $otherCompany->id, 'branch_id' => $otherBranch->id, 'user_id' => $foreignStaff->id,
            'service_id' => $foreignService->id, 'starts_at' => now()->addDay(), 'ends_at' => now()->addDay()->addMinutes(30),
            'status' => 'booked',
        ]);

        $this->actingAs($admin)
            ->get(route('appointments.show', $foreignAppointment))
            ->assertForbidden();
    }
}
