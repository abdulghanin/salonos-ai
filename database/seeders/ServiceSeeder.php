<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\Company;
use App\Models\Service;
use App\Models\ServiceCategory;
use Illuminate\Database\Seeder;

/**
 * Demo catalog data only, so the POS screen has something to sell out of
 * the box. Not part of the multi-tenancy/auth core — safe to remove or
 * replace per-company later.
 */
class ServiceSeeder extends Seeder
{
    public function run(): void
    {
        $company = Company::where('email', 'admin@salonos.com')->firstOrFail();
        $branch = Branch::where('company_id', $company->id)->where('code', 'MAIN')->firstOrFail();

        $hairCategory = ServiceCategory::firstOrCreate(
            ['company_id' => $company->id, 'slug' => 'hair'],
            ['name' => 'Hair', 'is_active' => true]
        );

        $nailsCategory = ServiceCategory::firstOrCreate(
            ['company_id' => $company->id, 'slug' => 'nails'],
            ['name' => 'Nails', 'is_active' => true]
        );

        $services = [
            ['category' => $hairCategory, 'name' => 'Classic Haircut', 'duration_minutes' => 30, 'price' => 25.00],
            ['category' => $hairCategory, 'name' => 'Beard Trim', 'duration_minutes' => 15, 'price' => 12.00],
            ['category' => $nailsCategory, 'name' => 'Manicure', 'duration_minutes' => 40, 'price' => 20.00],
        ];

        foreach ($services as $data) {
            $service = Service::firstOrCreate(
                ['company_id' => $company->id, 'name' => $data['name']],
                [
                    'service_category_id' => $data['category']->id,
                    'duration_minutes' => $data['duration_minutes'],
                    'price' => $data['price'],
                    'is_active' => true,
                ]
            );

            if (! $service->branches->contains($branch->id)) {
                $service->branches()->attach($branch->id);
            }
        }
    }
}
