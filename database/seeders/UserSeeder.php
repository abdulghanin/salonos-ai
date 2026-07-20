<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\Company;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\PermissionRegistrar;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $registrar = app(PermissionRegistrar::class);
        $company = Company::where('email', 'admin@salonos.com')->firstOrFail();
        $branch = Branch::where('company_id', $company->id)->where('code', 'MAIN')->firstOrFail();

        // -----------------------------------------------------------------
        // GLOBAL USER: Super Admin. company_id/branch_id are NULL, and the
        // role must be assigned under the NULL (global) team context.
        // -----------------------------------------------------------------
        $registrar->setPermissionsTeamId(null);

        $superAdmin = User::firstOrCreate(
            ['email' => 'superadmin@salonos.com'],
            [
                'company_id' => null,
                'branch_id' => null,
                'name' => 'Super Admin',
                'password' => Hash::make('password'),
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );

        if (! $superAdmin->hasRole('Super Admin')) {
            $superAdmin->assignRole('Super Admin');
        }

        // -----------------------------------------------------------------
        // COMPANY USER: Company Admin for the demo company. The role must
        // be assigned under that company's team context, never globally.
        // -----------------------------------------------------------------
        $registrar->setPermissionsTeamId($company->id);

        $companyAdmin = User::firstOrCreate(
            ['email' => 'admin@salonos.com'],
            [
                'company_id' => $company->id,
                'branch_id' => $branch->id,
                'name' => 'Demo Company Admin',
                'password' => Hash::make('password'),
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );

        if (! $companyAdmin->hasRole('Company Admin')) {
            $companyAdmin->assignRole('Company Admin');
        }

        $registrar->setPermissionsTeamId(null);
    }
}
