<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Company;
use App\Models\Sale;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class ServicesAndPosTest extends TestCase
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

    private function makeCompanyUser(string $role, ?int $branchId = null): User
    {
        $admin = $this->companyAdmin();
        $this->registrar()->setPermissionsTeamId($admin->company_id);

        $user = User::create([
            'company_id' => $admin->company_id,
            'branch_id' => $branchId,
            'name' => $role.' Test User',
            'email' => strtolower($role).'-'.uniqid().'@salonos.com',
            'password' => bcrypt('password'),
        ]);
        $user->assignRole($role);

        return $user;
    }

    /** @test */
    public function company_admin_can_create_a_service_category(): void
    {
        $admin = $this->companyAdmin();

        $this->actingAs($admin)
            ->post(route('service-categories.store'), ['name' => 'Hair Care'])
            ->assertRedirect(route('service-categories.index'));

        $this->assertDatabaseHas('service_categories', [
            'company_id' => $admin->company_id,
            'name' => 'Hair Care',
        ]);
    }

    /** @test */
    public function company_admin_can_create_a_service_with_price_and_duration(): void
    {
        $admin = $this->companyAdmin();
        $branch = Branch::where('company_id', $admin->company_id)->first();

        $this->actingAs($admin)
            ->post(route('services.store'), [
                'name' => 'Classic Haircut',
                'duration_minutes' => 45,
                'price' => 25.50,
                'branches' => [$branch->id],
            ])
            ->assertRedirect(route('services.index'));

        $this->assertDatabaseHas('services', [
            'company_id' => $admin->company_id,
            'name' => 'Classic Haircut',
            'duration_minutes' => 45,
            'price' => 25.50,
        ]);

        $service = Service::where('name', 'Classic Haircut')->firstOrFail();
        $this->assertTrue($service->branches->contains($branch->id));
    }

    /** @test */
    public function company_admin_cannot_edit_another_companys_service(): void
    {
        $admin = $this->companyAdmin();

        $otherCompany = Company::create(['name' => 'Other Co', 'slug' => 'other-co-2', 'email' => 'other2@salonos.com']);
        $otherService = Service::create([
            'company_id' => $otherCompany->id,
            'name' => 'Foreign Service',
            'duration_minutes' => 30,
            'price' => 10,
        ]);

        $this->actingAs($admin)
            ->get(route('services.edit', $otherService))
            ->assertForbidden();
    }

    /** @test */
    public function employee_cannot_create_services_but_can_view_them(): void
    {
        $employee = $this->makeCompanyUser('Employee');

        $this->actingAs($employee)->get(route('services.create'))->assertForbidden();
        $this->actingAs($employee)->get(route('services.index'))->assertOk();
    }

    /** @test */
    public function cashier_can_complete_a_pos_sale_with_correct_totals(): void
    {
        $admin = $this->companyAdmin();
        $branch = Branch::where('company_id', $admin->company_id)->first();
        $cashier = $this->makeCompanyUser('Cashier', $branch->id);

        $this->registrar()->setPermissionsTeamId($admin->company_id);

        $service = Service::create([
            'company_id' => $admin->company_id,
            'name' => 'Beard Trim',
            'duration_minutes' => 20,
            'price' => 15.00,
        ]);
        $service->branches()->attach($branch->id);

        $response = $this->actingAs($cashier)->post(route('sales.store'), [
            'branch_id' => $branch->id,
            'payment_method' => 'cash',
            'discount_amount' => 5,
            'tax_amount' => 2,
            'services' => [
                ['id' => $service->id, 'quantity' => 3],
            ],
        ]);

        $sale = Sale::firstOrFail();
        $response->assertRedirect(route('sales.show', $sale));

        // 3 x 15.00 = 45.00 subtotal, -5 discount, +2 tax = 42.00 total.
        $this->assertEquals(45.00, (float) $sale->subtotal);
        $this->assertEquals(42.00, (float) $sale->total_amount);
        $this->assertEquals($cashier->id, $sale->user_id);
        $this->assertEquals($branch->id, $sale->branch_id);
    }

    /** @test */
    public function cashier_cannot_sell_a_service_belonging_to_another_company(): void
    {
        $admin = $this->companyAdmin();
        $branch = Branch::where('company_id', $admin->company_id)->first();
        $cashier = $this->makeCompanyUser('Cashier', $branch->id);

        $otherCompany = Company::create(['name' => 'Other Co', 'slug' => 'other-co-3', 'email' => 'other3@salonos.com']);
        $foreignService = Service::create([
            'company_id' => $otherCompany->id,
            'name' => 'Foreign Massage',
            'duration_minutes' => 60,
            'price' => 99,
        ]);

        $this->actingAs($cashier)->post(route('sales.store'), [
            'branch_id' => $branch->id,
            'payment_method' => 'cash',
            'services' => [
                ['id' => $foreignService->id, 'quantity' => 1],
            ],
        ])->assertNotFound();

        $this->assertDatabaseCount('sales', 0);
    }

    /** @test */
    public function employee_cannot_access_pos_or_create_sales(): void
    {
        $employee = $this->makeCompanyUser('Employee');

        $this->actingAs($employee)->get(route('pos.create'))->assertForbidden();
        $this->actingAs($employee)->post(route('sales.store'), [])->assertForbidden();
    }

    /** @test */
    public function only_a_permitted_role_can_refund_a_sale(): void
    {
        $admin = $this->companyAdmin();
        $branch = Branch::where('company_id', $admin->company_id)->first();
        $cashier = $this->makeCompanyUser('Cashier', $branch->id);

        $sale = Sale::create([
            'company_id' => $admin->company_id,
            'branch_id' => $branch->id,
            'user_id' => $cashier->id,
            'reference' => 'SALE-TEST0001',
            'subtotal' => 10,
            'discount_amount' => 0,
            'tax_amount' => 0,
            'total_amount' => 10,
            'payment_method' => 'cash',
            'status' => 'paid',
            'sold_at' => now(),
        ]);

        // Cashier's seeded permissions do not include sales.refund.
        $this->actingAs($cashier)
            ->post(route('sales.refund', $sale))
            ->assertForbidden();

        $this->actingAs($admin)
            ->post(route('sales.refund', $sale))
            ->assertRedirect(route('sales.show', $sale));

        $this->assertEquals('refunded', $sale->fresh()->status);
    }
}
