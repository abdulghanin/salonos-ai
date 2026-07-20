<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

class PermissionSeeder extends Seeder
{
    /**
     * Permissions themselves have NO team/company scope in this schema —
     * they are the fixed vocabulary of the whole platform (e.g.
     * "users.create" always means the same thing). What differs per company
     * is which ROLE has which permission, which is handled in RoleSeeder.
     */
    public function run(): void
    {
        // Permission checks/creates are guard-agnostic here (web guard),
        // and are not affected by team id, but we reset team context to a
        // known state before touching permission tables regardless.
        app(PermissionRegistrar::class)->setPermissionsTeamId(null);

        $permissions = [
            // Companies
            'companies.view', 'companies.create', 'companies.update', 'companies.delete',
            // Branches
            'branches.view', 'branches.create', 'branches.update', 'branches.delete',
            // Users
            'users.view', 'users.create', 'users.update', 'users.delete',
            // Roles
            'roles.view', 'roles.create', 'roles.update', 'roles.delete',
            // Permissions
            'permissions.view', 'permissions.assign',
            // Dashboard
            'dashboard.view',

            // Service Categories
            'service_categories.view', 'service_categories.create',
            'service_categories.update', 'service_categories.delete',
            // Services
            'services.view', 'services.create', 'services.update', 'services.delete',
            // POS / Sales
            'pos.access', 'sales.view', 'sales.create', 'sales.refund',

            // Staff & Schedules
            'staff.view', 'staff.update',
            'schedules.view', 'schedules.manage',

            // Appointments
            'appointments.view', 'appointments.create',
            'appointments.update', 'appointments.delete', 'appointments.checkout',

            // Customers
            'customers.view', 'customers.create', 'customers.update', 'customers.delete',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate([
                'name' => $permission,
                'guard_name' => 'web',
            ]);
        }
    }
}
