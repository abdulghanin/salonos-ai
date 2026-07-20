<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Branch;
use App\Models\Company;
use App\Models\Customer;
use App\Models\Service;
use App\Models\StaffWorkingHour;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class PublicBookingTest extends TestCase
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

    private function makeAlwaysOpenStaff(): User
    {
        $admin = $this->companyAdmin();
        $branch = Branch::where('company_id', $admin->company_id)->first();
        $this->registrar()->setPermissionsTeamId($admin->company_id);

        $staff = User::create([
            'company_id' => $admin->company_id,
            'branch_id' => $branch->id,
            'name' => 'Public Booking Stylist',
            'email' => 'public-stylist-'.uniqid().'@salonos.com',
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
    public function a_guest_can_view_the_booking_page_without_logging_in(): void
    {
        $admin = $this->companyAdmin();

        $this->get(route('public-booking.show', $admin->company))->assertOk();
    }

    /** @test */
    public function the_booking_page_404s_for_an_inactive_company(): void
    {
        $company = Company::create([
            'name' => 'Closed Salon', 'slug' => 'closed-salon', 'email' => 'closed@salonos.com', 'is_active' => false,
        ]);

        $this->get(route('public-booking.show', $company))->assertNotFound();
    }

    /** @test */
    public function a_guest_can_complete_a_booking_and_reach_a_confirmation_page(): void
    {
        $admin = $this->companyAdmin();
        $branch = Branch::where('company_id', $admin->company_id)->first();
        $staff = $this->makeAlwaysOpenStaff();

        $this->registrar()->setPermissionsTeamId($admin->company_id);
        $service = Service::create(['company_id' => $admin->company_id, 'name' => 'Walk-in Cut', 'duration_minutes' => 30, 'price' => 22]);
        $staff->qualifiedServices()->attach($service->id);

        $monday = Carbon::now()->next(Carbon::MONDAY);

        $response = $this->post(route('public-booking.store', $admin->company), [
            'branch_id' => $branch->id,
            'service_id' => $service->id,
            'user_id' => $staff->id,
            'date' => $monday->toDateString(),
            'time' => '10:00',
            'name' => 'Guest Visitor',
            'phone' => '555-1234',
            'email' => 'guest@example.com',
        ]);

        $appointment = Appointment::firstOrFail();
        $response->assertRedirect(route('public-booking.confirmation', [$admin->company, $appointment->public_token]));

        $this->assertNotNull($appointment->public_token);
        $this->assertNull($appointment->created_by);
        $this->assertEquals('booked', $appointment->status);

        $this->assertDatabaseHas('customers', [
            'company_id' => $admin->company_id, 'name' => 'Guest Visitor', 'phone' => '555-1234',
        ]);

        $this->get(route('public-booking.confirmation', [$admin->company, $appointment->public_token]))
            ->assertOk()
            ->assertSee('Guest Visitor', false) // page renders without error and reaches this far
            ->assertSee($service->name);
    }

    /** @test */
    public function a_guest_cannot_book_a_slot_that_is_already_taken(): void
    {
        $admin = $this->companyAdmin();
        $branch = Branch::where('company_id', $admin->company_id)->first();
        $staff = $this->makeAlwaysOpenStaff();

        $this->registrar()->setPermissionsTeamId($admin->company_id);
        $service = Service::create(['company_id' => $admin->company_id, 'name' => 'Cut', 'duration_minutes' => 30, 'price' => 20]);
        $staff->qualifiedServices()->attach($service->id);

        $monday = Carbon::now()->next(Carbon::MONDAY);

        Appointment::create([
            'company_id' => $admin->company_id, 'branch_id' => $branch->id, 'user_id' => $staff->id,
            'service_id' => $service->id, 'starts_at' => $monday->copy()->setTime(10, 0),
            'ends_at' => $monday->copy()->setTime(10, 30), 'status' => 'booked',
        ]);

        $this->post(route('public-booking.store', $admin->company), [
            'branch_id' => $branch->id,
            'service_id' => $service->id,
            'user_id' => $staff->id,
            'date' => $monday->toDateString(),
            'time' => '10:00',
            'name' => 'Guest Visitor',
            'phone' => '555-1234',
        ])->assertSessionHasErrors('time');

        $this->assertDatabaseCount('appointments', 1);
    }

    /** @test */
    public function a_repeat_visitor_with_the_same_phone_reuses_the_same_customer_record(): void
    {
        $admin = $this->companyAdmin();
        $branch = Branch::where('company_id', $admin->company_id)->first();
        $staff = $this->makeAlwaysOpenStaff();

        $this->registrar()->setPermissionsTeamId($admin->company_id);
        $service = Service::create(['company_id' => $admin->company_id, 'name' => 'Cut', 'duration_minutes' => 30, 'price' => 20]);
        $staff->qualifiedServices()->attach($service->id);

        $monday = Carbon::now()->next(Carbon::MONDAY);

        $this->post(route('public-booking.store', $admin->company), [
            'branch_id' => $branch->id, 'service_id' => $service->id, 'user_id' => $staff->id,
            'date' => $monday->toDateString(), 'time' => '10:00',
            'name' => 'Repeat Visitor', 'phone' => '555-9999',
        ]);

        $this->post(route('public-booking.store', $admin->company), [
            'branch_id' => $branch->id, 'service_id' => $service->id, 'user_id' => $staff->id,
            'date' => $monday->copy()->addWeek()->toDateString(), 'time' => '11:00',
            'name' => 'Repeat Visitor', 'phone' => '555-9999',
        ]);

        $this->assertEquals(1, Customer::where('company_id', $admin->company_id)->where('phone', '555-9999')->count());
        $this->assertEquals(2, Appointment::where('customer_phone', '555-9999')->count());
    }

    /** @test */
    public function a_guest_can_cancel_their_own_appointment_via_the_token_link(): void
    {
        $admin = $this->companyAdmin();
        $branch = Branch::where('company_id', $admin->company_id)->first();
        $staff = $this->makeAlwaysOpenStaff();

        $this->registrar()->setPermissionsTeamId($admin->company_id);
        $service = Service::create(['company_id' => $admin->company_id, 'name' => 'Cut', 'duration_minutes' => 30, 'price' => 20]);

        $appointment = Appointment::create([
            'company_id' => $admin->company_id, 'branch_id' => $branch->id, 'user_id' => $staff->id,
            'service_id' => $service->id, 'starts_at' => now()->addDay(), 'ends_at' => now()->addDay()->addMinutes(30),
            'status' => 'booked', 'public_token' => (string) \Illuminate\Support\Str::uuid(),
        ]);

        $this->post(route('public-booking.cancel', [$admin->company, $appointment->public_token]))
            ->assertRedirect(route('public-booking.confirmation', [$admin->company, $appointment->public_token]));

        $this->assertEquals('cancelled', $appointment->fresh()->status);
    }

    /** @test */
    public function a_token_from_one_company_does_not_resolve_under_another_companys_slug(): void
    {
        $admin = $this->companyAdmin();
        $branch = Branch::where('company_id', $admin->company_id)->first();
        $staff = $this->makeAlwaysOpenStaff();

        $this->registrar()->setPermissionsTeamId($admin->company_id);
        $service = Service::create(['company_id' => $admin->company_id, 'name' => 'Cut', 'duration_minutes' => 30, 'price' => 20]);

        $appointment = Appointment::create([
            'company_id' => $admin->company_id, 'branch_id' => $branch->id, 'user_id' => $staff->id,
            'service_id' => $service->id, 'starts_at' => now()->addDay(), 'ends_at' => now()->addDay()->addMinutes(30),
            'status' => 'booked', 'public_token' => (string) \Illuminate\Support\Str::uuid(),
        ]);

        $otherCompany = Company::create(['name' => 'Other Co', 'slug' => 'other-co-booking', 'email' => 'other-booking@salonos.com']);

        $this->get(route('public-booking.confirmation', [$otherCompany, $appointment->public_token]))
            ->assertNotFound();
    }

    /** @test */
    public function a_booking_cannot_reference_another_companys_service_or_staff(): void
    {
        $admin = $this->companyAdmin();
        $branch = Branch::where('company_id', $admin->company_id)->first();

        $otherCompany = Company::create(['name' => 'Other Co', 'slug' => 'other-co-booking2', 'email' => 'other-booking2@salonos.com']);
        $this->registrar()->setPermissionsTeamId($otherCompany->id);
        $foreignService = Service::create(['company_id' => $otherCompany->id, 'name' => 'Foreign', 'duration_minutes' => 30, 'price' => 10]);
        $foreignStaff = User::create([
            'company_id' => $otherCompany->id, 'name' => 'Foreign Staff',
            'email' => 'foreign-booking@salonos.com', 'password' => bcrypt('password'),
        ]);

        $this->post(route('public-booking.store', $admin->company), [
            'branch_id' => $branch->id,
            'service_id' => $foreignService->id,
            'user_id' => $foreignStaff->id,
            'date' => now()->addDay()->toDateString(),
            'time' => '10:00',
            'name' => 'Guest', 'phone' => '555-0000',
        ])->assertNotFound();

        $this->assertDatabaseCount('appointments', 0);
    }
}
