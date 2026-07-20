<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Order matters:
     * 1. Permissions must exist before any role can be given permissions.
     * 2. The Company must exist before company-scoped roles can be created
     *    (roles need a company_id).
     * 3. Roles (global + per-company) must exist before users are assigned
     *    any role.
     * 4. Users are created and assigned roles last.
     */
    public function run(): void
    {
        $this->call([
            PermissionSeeder::class,
            CompanySeeder::class,
            RoleSeeder::class,
            UserSeeder::class,
            ServiceSeeder::class,
        ]);
    }
}
