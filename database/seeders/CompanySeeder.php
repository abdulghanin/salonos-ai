<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\Company;
use Illuminate\Database\Seeder;

class CompanySeeder extends Seeder
{
    public function run(): void
    {
        $company = Company::firstOrCreate(
            ['email' => 'admin@salonos.com'],
            [
                'name' => 'SalonOS Demo Company',
                'slug' => 'salonos-demo-company',
                'phone' => '+1-555-0100',
                'currency' => 'USD',
                'timezone' => 'UTC',
                'language' => 'en',
                'is_active' => true,
            ]
        );

        Branch::firstOrCreate(
            ['company_id' => $company->id, 'code' => 'MAIN'],
            [
                'name' => 'Main Branch',
                'phone' => '+1-555-0101',
                'email' => 'main-branch@salonos.com',
                'address' => '123 Demo Street',
                'city' => 'Demo City',
                'country' => 'US',
                'is_active' => true,
            ]
        );
    }
}
