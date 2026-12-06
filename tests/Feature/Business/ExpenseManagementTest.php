<?php

namespace Tests\Feature\Business;

use App\Models\Business;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ExpenseManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_vendor_owner_can_record_and_delete_a_business_expense(): void
    {
        $vendor = Vendor::create([
            'name' => 'Vendor',
            'owner_name' => 'Owner',
            'email' => 'owner@example.com',
            'status' => 'active',
        ]);
        $business = Business::create(['vendor_id' => $vendor->id, 'name' => 'Retail Business']);
        $owner = User::factory()->create(['vendor_id' => $vendor->id]);
        $owner->assignRole(Role::findOrCreate('Vendor Owner', 'web'));

        $this->actingAs($owner)
            ->post(route('business.expenses.store'), [
                'category_name' => 'Utilities',
                'expense_date' => '2026-12-06',
                'amount' => 1250,
                'method' => 'bank_transfer',
                'reference' => 'UTL-12',
                'notes' => 'Electricity bill',
            ])
            ->assertRedirect(route('business.expenses.index'));

        $expense = Expense::where('business_id', $business->id)->firstOrFail();
        $this->assertDatabaseHas('expense_categories', [
            'id' => $expense->category_id,
            'vendor_id' => $vendor->id,
            'business_id' => $business->id,
            'name' => 'Utilities',
        ]);
        $this->assertDatabaseHas('expenses', [
            'id' => $expense->id,
            'business_id' => $business->id,
            'amount' => 1250,
            'method' => 'bank_transfer',
        ]);

        $this->get(route('business.expenses.index'))
            ->assertOk()
            ->assertSee('Utilities')
            ->assertSee('Electricity bill')
            ->assertSee('₹ 1,250.00');

        $this->delete(route('business.expenses.destroy', $expense))
            ->assertRedirect();
        $this->assertSoftDeleted('expenses', ['id' => $expense->id]);
    }

    public function test_expense_cannot_use_another_business_category(): void
    {
        $vendor = Vendor::create([
            'name' => 'Vendor A',
            'owner_name' => 'Owner A',
            'email' => 'owner-a@example.com',
            'status' => 'active',
        ]);
        $otherVendor = Vendor::create([
            'name' => 'Vendor B',
            'owner_name' => 'Owner B',
            'email' => 'owner-b@example.com',
            'status' => 'active',
        ]);
        Business::create(['vendor_id' => $vendor->id, 'name' => 'Business A']);
        $otherBusiness = Business::create(['vendor_id' => $otherVendor->id, 'name' => 'Business B']);
        $owner = User::factory()->create(['vendor_id' => $vendor->id]);
        $owner->assignRole(Role::findOrCreate('Vendor Owner', 'web'));
        $otherCategory = ExpenseCategory::create([
            'vendor_id' => $otherVendor->id,
            'business_id' => $otherBusiness->id,
            'name' => 'Private',
        ]);

        $this->actingAs($owner)
            ->from(route('business.expenses.index'))
            ->post(route('business.expenses.store'), [
                'category_id' => $otherCategory->id,
                'expense_date' => '2026-12-06',
                'amount' => 100,
                'method' => 'cash',
            ])
            ->assertRedirect(route('business.expenses.index'))
            ->assertSessionHasErrors(['category_id' => 'Choose an expense category available to this business.']);

        $this->assertSame(0, Expense::count());
    }
}
