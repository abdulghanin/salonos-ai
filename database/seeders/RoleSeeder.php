<?php

namespace Database\Seeders;

use App\Models\Company;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RoleSeeder extends Seeder
{
    /**
     * Role-permission matrix for every COMPANY-level role. Super Admin is
     * handled separately below since it is global and gets everything.
     */
    private array $matrix = [
        'Company Admin' => [
            'dashboard.view',
            'branches.view', 'branches.create', 'branches.update', 'branches.delete',
            'users.view', 'users.create', 'users.update', 'users.delete',
            'roles.view', 'roles.create', 'roles.update', 'roles.delete',
            'permissions.view', 'permissions.assign',
            'service_categories.view', 'service_categories.create',
            'service_categories.update', 'service_categories.delete',
            'services.view', 'services.create', 'services.update', 'services.delete',
            'pos.access', 'sales.view', 'sales.create', 'sales.refund',
            'staff.view', 'staff.update', 'schedules.view', 'schedules.manage',
            'appointments.view', 'appointments.create', 'appointments.update',
            'appointments.delete', 'appointments.checkout',
            'customers.view', 'customers.create', 'customers.update', 'customers.delete',
        ],
        'Manager' => [
            'dashboard.view',
            'branches.view',
            'users.view', 'users.create', 'users.update',
            'roles.view',
            'service_categories.view', 'service_categories.create', 'service_categories.update',
            'services.view', 'services.create', 'services.update',
            'pos.access', 'sales.view', 'sales.create',
            'staff.view', 'staff.update', 'schedules.view', 'schedules.manage',
            'appointments.view', 'appointments.create', 'appointments.update', 'appointments.checkout',
            'customers.view', 'customers.create', 'customers.update',
        ],
        'Cashier' => [
            'dashboard.view',
            'users.view',
            'services.view',
            'pos.access', 'sales.view', 'sales.create',
            'schedules.view',
            'appointments.view', 'appointments.create', 'appointments.checkout',
            'customers.view', 'customers.create',
        ],
        'Employee' => [
            'dashboard.view',
            'services.view',
            'staff.view', 'schedules.view',
            'appointments.view',
            'customers.view',
        ],
        'Customer' => [
            'dashboard.view',
        ],
    ];

    public function run(): void
    {
        $registrar = app(PermissionRegistrar::class);

        // ---------------------------------------------------------------
        // GLOBAL ROLE: Super Admin — company_id MUST be NULL.
        // ---------------------------------------------------------------
        $registrar->setPermissionsTeamId(null);

        $superAdmin = Role::firstOrCreate(
            ['name' => 'Super Admin', 'guard_name' => 'web', 'company_id' => null]
        );
        $superAdmin->syncPermissions(Permission::all());

        // ---------------------------------------------------------------
        // COMPANY ROLES — created per company, scoped by company_id.
        // A real multi-tenant platform would loop every Company here; for
        // the seed data we only have the one demo company, but the logic
        // below works unchanged for any number of companies.
        // ---------------------------------------------------------------
        Company::all()->each(function (Company $company) use ($registrar) {
            $registrar->setPermissionsTeamId($company->id);

            foreach ($this->matrix as $roleName => $permissions) {
                $role = Role::firstOrCreate(
                    ['name' => $roleName, 'guard_name' => 'web', 'company_id' => $company->id]
                );
                $role->syncPermissions($permissions);
            }
        });

        // Leave team context clean for whatever runs next.
        $registrar->setPermissionsTeamId(null);
    }
}
