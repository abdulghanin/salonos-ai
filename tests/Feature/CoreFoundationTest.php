<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Company;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class CoreFoundationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Full seed run mirrors `php artisan migrate:fresh --seed`.
        $this->seed();
    }

    private function registrar(): PermissionRegistrar
    {
        return app(PermissionRegistrar::class);
    }

    private function superAdmin(): User
    {
        return User::where('email', 'superadmin@salonos.com')->firstOrFail();
    }

    private function companyAdmin(): User
    {
        return User::where('email', 'admin@salonos.com')->firstOrFail();
    }

    /** @test */
    public function super_admin_can_view_companies(): void
    {
        $this->actingAs($this->superAdmin())
            ->get(route('companies.index'))
            ->assertOk();
    }

    /** @test */
    public function super_admin_can_create_companies(): void
    {
        $this->actingAs($this->superAdmin())
            ->post(route('companies.store'), [
                'name' => 'Second Company',
                'email' => 'second@salonos.com',
            ])
            ->assertRedirect(route('companies.index'));

        $this->assertDatabaseHas('companies', ['email' => 'second@salonos.com']);
    }

    /** @test */
    public function super_admin_can_create_company_admin(): void
    {
        $company = $this->companyAdmin()->company;

        $this->registrar()->setPermissionsTeamId(null);

        $response = $this->actingAs($this->superAdmin())
            ->post(route('users.store'), [
                'name' => 'New Global Admin',
                'email' => 'newadmin@salonos.com',
                'password' => 'password123',
                'role' => 'Super Admin',
            ]);

        $response->assertRedirect(route('users.index'));
        $this->assertDatabaseHas('users', ['email' => 'newadmin@salonos.com', 'company_id' => null]);
    }

    /** @test */
    public function seeded_super_admin_uses_global_role_assignment_scope(): void
    {
        $superAdmin = $this->superAdmin();

        $this->assertTrue($superAdmin->hasRole('Super Admin'));
        $this->assertDatabaseHas('model_has_roles', [
            'model_id' => $superAdmin->id,
            'model_type' => User::class,
            'company_id' => null,
        ]);
    }

    /** @test */
    public function company_admin_can_view_their_own_company_data(): void
    {
        $admin = $this->companyAdmin();

        $this->actingAs($admin)
            ->get(route('branches.index'))
            ->assertOk()
            ->assertSee($admin->company->branches->first()->name);
    }

    /** @test */
    public function company_admin_cannot_access_another_companys_data(): void
    {
        $admin = $this->companyAdmin();

        $otherCompany = Company::create(['name' => 'Other Co', 'slug' => 'other-co', 'email' => 'other@salonos.com']);
        $otherBranch = Branch::create(['company_id' => $otherCompany->id, 'name' => 'Other Branch', 'code' => 'OTH']);

        $this->actingAs($admin)
            ->get(route('branches.edit', $otherBranch))
            ->assertForbidden();
    }

    /** @test */
    public function company_admin_cannot_access_companies_management_page(): void
    {
        $this->actingAs($this->companyAdmin())
            ->get(route('companies.index'))
            ->assertForbidden();
    }

    /** @test */
    public function manager_has_only_assigned_permissions(): void
    {
        $company = $this->companyAdmin()->company;

        $this->registrar()->setPermissionsTeamId($company->id);
        $manager = User::create([
            'company_id' => $company->id,
            'name' => 'Manager User',
            'email' => 'manager@salonos.com',
            'password' => bcrypt('password'),
        ]);
        $manager->assignRole('Manager');

        $this->assertTrue($manager->can('users.view'));
        $this->assertTrue($manager->can('users.create'));
        $this->assertFalse($manager->can('users.delete'));
        $this->assertFalse($manager->can('companies.view'));
    }

    /** @test */
    public function cashier_cannot_access_user_creation(): void
    {
        $company = $this->companyAdmin()->company;

        $this->registrar()->setPermissionsTeamId($company->id);
        $cashier = User::create([
            'company_id' => $company->id,
            'name' => 'Cashier User',
            'email' => 'cashier@salonos.com',
            'password' => bcrypt('password'),
        ]);
        $cashier->assignRole('Cashier');

        $this->actingAs($cashier)
            ->get(route('users.create'))
            ->assertForbidden();
    }

    /** @test */
    public function employee_cannot_access_role_management(): void
    {
        $company = $this->companyAdmin()->company;

        $this->registrar()->setPermissionsTeamId($company->id);
        $employee = User::create([
            'company_id' => $company->id,
            'name' => 'Employee User',
            'email' => 'employee@salonos.com',
            'password' => bcrypt('password'),
        ]);
        $employee->assignRole('Employee');

        $this->actingAs($employee)
            ->get(route('roles.index'))
            ->assertForbidden();
    }

    /** @test */
    public function super_admin_has_global_access(): void
    {
        $superAdmin = $this->superAdmin();

        $this->assertTrue($superAdmin->isSuperAdmin());
        $this->assertTrue($superAdmin->hasCompanyAccess($this->companyAdmin()->company_id));
    }

    /** @test */
    public function company_admin_has_company_scoped_permissions(): void
    {
        $admin = $this->companyAdmin();

        $this->registrar()->setPermissionsTeamId($admin->company_id);

        $this->assertTrue($admin->can('users.create'));
        $this->assertFalse($admin->can('companies.create'));
    }

    /** @test */
    public function users_cannot_access_unauthorized_routes(): void
    {
        $company = $this->companyAdmin()->company;

        $this->registrar()->setPermissionsTeamId($company->id);
        $customer = User::create([
            'company_id' => $company->id,
            'name' => 'Customer User',
            'email' => 'customer@salonos.com',
            'password' => bcrypt('password'),
        ]);
        $customer->assignRole('Customer');

        $this->actingAs($customer)->get(route('users.index'))->assertForbidden();
        $this->actingAs($customer)->get(route('companies.index'))->assertForbidden();
        $this->actingAs($customer)->get(route('roles.index'))->assertForbidden();
        $this->actingAs($customer)->get(route('dashboard'))->assertOk();
    }
}
