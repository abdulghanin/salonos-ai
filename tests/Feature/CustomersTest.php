<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Company;
use App\Models\Customer;
use App\Models\Sale;
use App\Models\Service;
use App\Models\StaffWorkingHour;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class CustomersTest extends TestCase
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

    private function makeCompanyUser(string $role): User
    {
        $admin = $this->companyAdmin();
        $this->registrar()->setPermissionsTeamId($admin->company_id);

        $user = User::create([
            'company_id' => $admin->company_id,
            'name' => $role.' Test User',
            'email' => strtolower($role).'-'.uniqid().'@salonos.com',
            'password' => bcrypt('password'),
        ]);
        $user->assignRole($role);

        return $user;
    }

    /** @test */
    public function company_admin_can_create_a_customer(): void
    {
        $admin = $this->companyAdmin();

        $this->actingAs($admin)->post(route('customers.store'), [
            'name' => 'Jane Doe',
            'phone' => '555-0100',
            'email' => 'jane@example.com',
        ])->assertRedirect();

        $this->assertDatabaseHas('customers', [
            'company_id' => $admin->company_id,
            'name' => 'Jane Doe',
            'phone' => '555-0100',
        ]);
    }

    /** @test */
    public function employee_cannot_create_a_customer_but_can_view_the_directory(): void
    {
        $employee = $this->makeCompanyUser('Employee');

        $this->actingAs($employee)->get(route('customers.create'))->assertForbidden();
        $this->actingAs($employee)->get(route('customers.index'))->assertOk();
    }

    /** @test */
    public function customer_search_filters_by_name_and_phone(): void
    {
        $admin = $this->companyAdmin();
        $this->registrar()->setPermissionsTeamId($admin->company_id);

        Customer::create(['company_id' => $admin->company_id, 'name' => 'Alice Smith', 'phone' => '111-2222']);
        Customer::create(['company_id' => $admin->company_id, 'name' => 'Bob Jones', 'phone' => '333-4444']);

        $response = $this->actingAs($admin)->get(route('customers.index', ['q' => 'Alice']));

        $response->assertOk()->assertSee('Alice Smith')->assertDontSee('Bob Jones');
    }

    /** @test */
    public function cross_company_customer_access_is_blocked(): void
    {
        $admin = $this->companyAdmin();

        $otherCompany = Company::create(['name' => 'Other Co', 'slug' => 'other-co-cust', 'email' => 'other-cust@salonos.com']);
        $foreignCustomer = Customer::create(['company_id' => $otherCompany->id, 'name' => 'Foreign Customer']);

        $this->actingAs($admin)
            ->get(route('customers.show', $foreignCustomer))
            ->assertForbidden();
    }

    /** @test */
    public function a_pos_sale_can_be_linked_to_a_saved_customer(): void
    {
        $admin = $this->companyAdmin();
        $branch = Branch::where('company_id', $admin->company_id)->first();

        $this->registrar()->setPermissionsTeamId($admin->company_id);
        $customer = Customer::create(['company_id' => $admin->company_id, 'name' => 'Repeat Customer', 'phone' => '999-0000']);
        $service = Service::create(['company_id' => $admin->company_id, 'name' => 'Trim', 'duration_minutes' => 20, 'price' => 15]);
        $service->branches()->attach($branch->id);

        $response = $this->actingAs($admin)->post(route('sales.store'), [
            'branch_id' => $branch->id,
            'customer_id' => $customer->id,
            'payment_method' => 'cash',
            'services' => [['id' => $service->id, 'quantity' => 1]],
        ]);

        $sale = Sale::firstOrFail();
        $response->assertRedirect(route('sales.show', $sale));

        $this->assertEquals($customer->id, $sale->customer_id);
        // Snapshot fields still populated from the saved customer record.
        $this->assertEquals('Repeat Customer', $sale->customer_name);
        $this->assertEquals('999-0000', $sale->customer_phone);
    }

    /** @test */
    public function a_sale_cannot_be_linked_to_another_companys_customer(): void
    {
        $admin = $this->companyAdmin();
        $branch = Branch::where('company_id', $admin->company_id)->first();

        $this->registrar()->setPermissionsTeamId($admin->company_id);
        $service = Service::create(['company_id' => $admin->company_id, 'name' => 'Trim', 'duration_minutes' => 20, 'price' => 15]);
        $service->branches()->attach($branch->id);

        $otherCompany = Company::create(['name' => 'Other Co', 'slug' => 'other-co-cust2', 'email' => 'other-cust2@salonos.com']);
        $foreignCustomer = Customer::create(['company_id' => $otherCompany->id, 'name' => 'Foreign Customer']);

        $this->actingAs($admin)->post(route('sales.store'), [
            'branch_id' => $branch->id,
            'customer_id' => $foreignCustomer->id,
            'customer_name' => 'Fallback Walkin',
            'payment_method' => 'cash',
            'services' => [['id' => $service->id, 'quantity' => 1]],
        ]);

        $sale = Sale::firstOrFail();

        // The foreign customer_id is silently ignored (not linked), and the
        // sale falls back to the submitted walk-in name instead.
        $this->assertNull($sale->customer_id);
        $this->assertEquals('Fallback Walkin', $sale->customer_name);
    }

    /** @test */
    public function an_appointment_can_be_booked_for_a_saved_customer(): void
    {
        $admin = $this->companyAdmin();
        $branch = Branch::where('company_id', $admin->company_id)->first();
        $this->registrar()->setPermissionsTeamId($admin->company_id);

        $stylist = User::create([
            'company_id' => $admin->company_id, 'branch_id' => $branch->id,
            'name' => 'Stylist', 'email' => 'stylist-'.uniqid().'@salonos.com', 'password' => bcrypt('password'),
        ]);
        $stylist->assignRole('Employee');
        $stylist->staffProfile()->create(['company_id' => $admin->company_id, 'is_bookable' => true]);

        foreach (range(0, 6) as $day) {
            $isWeekday = $day >= 1 && $day <= 5;
            StaffWorkingHour::create([
                'user_id' => $stylist->id, 'company_id' => $admin->company_id, 'day_of_week' => $day,
                'is_off' => ! $isWeekday, 'start_time' => $isWeekday ? '09:00' : null, 'end_time' => $isWeekday ? '17:00' : null,
            ]);
        }

        $service = Service::create(['company_id' => $admin->company_id, 'name' => 'Cut', 'duration_minutes' => 30, 'price' => 20]);
        $customer = Customer::create(['company_id' => $admin->company_id, 'name' => 'Booked Customer', 'phone' => '777-8888']);

        $monday = Carbon::now()->next(Carbon::MONDAY);

        $this->actingAs($admin)->post(route('appointments.store'), [
            'branch_id' => $branch->id,
            'service_id' => $service->id,
            'user_id' => $stylist->id,
            'customer_id' => $customer->id,
            'date' => $monday->toDateString(),
            'time' => '10:00',
        ])->assertRedirect();

        $this->assertDatabaseHas('appointments', [
            'customer_id' => $customer->id,
            'customer_name' => 'Booked Customer',
        ]);
    }
}
