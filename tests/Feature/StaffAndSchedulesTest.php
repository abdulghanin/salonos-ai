<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class StaffAndSchedulesTest extends TestCase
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
    public function company_admin_can_view_the_staff_directory(): void
    {
        $this->actingAs($this->companyAdmin())
            ->get(route('staff.index'))
            ->assertOk();
    }

    /** @test */
    public function company_admin_can_update_a_staff_members_profile_and_qualified_services(): void
    {
        $admin = $this->companyAdmin();
        $employee = $this->makeCompanyUser('Employee');

        $this->registrar()->setPermissionsTeamId($admin->company_id);
        $service = Service::create([
            'company_id' => $admin->company_id,
            'name' => 'Shampoo & Blow Dry',
            'duration_minutes' => 30,
            'price' => 18,
        ]);

        $this->actingAs($admin)->put(route('staff.update', $employee), [
            'title' => 'Junior Stylist',
            'services' => [$service->id],
        ])->assertRedirect(route('staff.index'));

        $this->assertDatabaseHas('staff_profiles', [
            'user_id' => $employee->id,
            'title' => 'Junior Stylist',
        ]);
        $this->assertTrue($employee->fresh()->qualifiedServices->contains($service->id));
    }

    /** @test */
    public function employee_cannot_edit_another_staff_members_profile(): void
    {
        $employee = $this->makeCompanyUser('Employee');
        $otherEmployee = $this->makeCompanyUser('Employee');

        $this->actingAs($employee)
            ->get(route('staff.edit', $otherEmployee))
            ->assertForbidden();
    }

    /** @test */
    public function staff_member_can_manage_their_own_working_hours(): void
    {
        $employee = $this->makeCompanyUser('Employee');

        $response = $this->actingAs($employee)->put(route('schedules.update-hours', $employee), [
            'days' => [
                1 => ['is_off' => '0', 'start_time' => '09:00', 'end_time' => '17:00'],
                2 => ['is_off' => '1'],
            ],
        ]);

        $response->assertRedirect(route('schedules.edit', $employee));

        $this->assertDatabaseHas('staff_working_hours', [
            'user_id' => $employee->id,
            'day_of_week' => 1,
            'is_off' => false,
        ]);
        $this->assertDatabaseHas('staff_working_hours', [
            'user_id' => $employee->id,
            'day_of_week' => 2,
            'is_off' => true,
            'start_time' => null,
        ]);
    }

    /** @test */
    public function staff_member_cannot_edit_someone_elses_working_hours_without_manage_permission(): void
    {
        $employee = $this->makeCompanyUser('Employee');
        $otherEmployee = $this->makeCompanyUser('Employee');

        $this->actingAs($employee)
            ->put(route('schedules.update-hours', $otherEmployee), ['days' => []])
            ->assertForbidden();
    }

    /** @test */
    public function manager_can_manage_another_staff_members_schedule(): void
    {
        $manager = $this->makeCompanyUser('Manager');
        $employee = $this->makeCompanyUser('Employee');

        $this->actingAs($manager)
            ->get(route('schedules.edit', $employee))
            ->assertOk();

        $this->actingAs($manager)
            ->post(route('schedules.time-off.store', $employee), [
                'starts_at' => now()->addDay()->format('Y-m-d H:i:s'),
                'ends_at' => now()->addDays(2)->format('Y-m-d H:i:s'),
                'reason' => 'Vacation',
            ])
            ->assertRedirect(route('schedules.edit', $employee));

        $this->assertDatabaseHas('staff_time_off', [
            'user_id' => $employee->id,
            'reason' => 'Vacation',
        ]);
    }

    /** @test */
    public function cross_company_staff_access_is_blocked(): void
    {
        $admin = $this->companyAdmin();

        $otherCompany = Company::create(['name' => 'Other Co', 'slug' => 'other-co-staff', 'email' => 'other-staff@salonos.com']);
        $this->registrar()->setPermissionsTeamId($otherCompany->id);
        $foreignStaff = User::create([
            'company_id' => $otherCompany->id,
            'name' => 'Foreign Staff',
            'email' => 'foreign-staff@salonos.com',
            'password' => bcrypt('password'),
        ]);

        $this->actingAs($admin)
            ->get(route('staff.edit', $foreignStaff))
            ->assertForbidden();

        $this->actingAs($admin)
            ->get(route('schedules.edit', $foreignStaff))
            ->assertForbidden();
    }
}
