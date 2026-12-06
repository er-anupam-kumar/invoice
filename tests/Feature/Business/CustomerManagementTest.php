<?php

namespace Tests\Feature\Business;

use App\Models\Business;
use App\Models\Customer;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class CustomerManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_vendor_owner_can_manage_business_customers_and_inactive_customers_are_not_invoice_options(): void
    {
        $vendor = Vendor::create([
            'name' => 'Vendor',
            'owner_name' => 'Owner',
            'email' => 'owner@example.com',
            'status' => 'active',
        ]);
        $business = Business::create([
            'vendor_id' => $vendor->id,
            'name' => 'Retail Business',
            'state' => 'Bihar',
            'state_code' => '10',
        ]);
        $owner = User::factory()->create(['vendor_id' => $vendor->id]);
        $owner->assignRole(Role::findOrCreate('Vendor Owner', 'web'));
        $this->actingAs($owner);

        $createResponse = $this->post(route('business.customers.store'), [
            'name' => 'Asha Stores',
            'business_name' => 'Asha Stores Pvt Ltd',
            'gstin' => '10ABCDE1234F1Z5',
            'email' => 'asha@example.com',
            'phone' => '98765 43210',
            'state' => 'Bihar',
            'state_code' => '10',
            'billing_address' => 'Main Road',
            'opening_balance' => 125.50,
        ]);

        $createResponse->assertRedirect(route('business.customers.index'));
        $customer = Customer::where('business_id', $business->id)->firstOrFail();
        $this->assertDatabaseHas('customers', [
            'id' => $customer->id,
            'vendor_id' => $vendor->id,
            'business_id' => $business->id,
            'gstin' => '10ABCDE1234F1Z5',
            'is_active' => true,
        ]);

        $this->get(route('business.customers.index'))
            ->assertOk()
            ->assertSee('Asha Stores')
            ->assertSee('asha@example.com');

        $this->get(route('business.customers.index', ['search' => '9876543210']))
            ->assertOk()
            ->assertSee('Asha Stores');

        $this->patch(route('business.customers.update', $customer), [
            'name' => 'Asha Retail',
            'business_name' => 'Asha Stores Pvt Ltd',
            'gstin' => '10ABCDE1234F1Z5',
            'email' => 'accounts@example.com',
            'phone' => '9876543210',
            'state' => 'Bihar',
            'state_code' => '10',
            'billing_address' => 'Main Road',
            'opening_balance' => 125.50,
        ])->assertRedirect(route('business.customers.index'));

        $this->patch(route('business.customers.status', $customer))
            ->assertRedirect();
        $this->assertDatabaseHas('customers', [
            'id' => $customer->id,
            'name' => 'Asha Retail',
            'email' => 'accounts@example.com',
            'is_active' => false,
        ]);

        $this->get(route('business.invoices.create'))
            ->assertOk()
            ->assertDontSee('Asha Retail');
    }

    public function test_customer_management_rejects_another_business_customer(): void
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
        $otherCustomer = Customer::create([
            'vendor_id' => $otherVendor->id,
            'business_id' => $otherBusiness->id,
            'name' => 'Private Customer',
        ]);

        $this->actingAs($owner)
            ->get(route('business.customers.edit', $otherCustomer))
            ->assertNotFound();
    }

    public function test_customer_creation_rejects_a_mobile_number_already_saved_in_another_format(): void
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
        Customer::create([
            'vendor_id' => $vendor->id,
            'business_id' => $business->id,
            'name' => 'Existing Customer',
            'phone' => '98765 43210',
        ]);

        $this->actingAs($owner)
            ->post(route('business.customers.store'), [
                'name' => 'Duplicate Customer',
                'phone' => '+91 98765-43210',
            ])
            ->assertRedirect()
            ->assertSessionHasErrors([
                'phone' => 'A customer with this mobile number already exists. Search by mobile number and edit the existing customer instead.',
            ]);

        $this->assertDatabaseCount('customers', 1);
    }

    public function test_customer_edit_rejects_another_customers_mobile_number(): void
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
        $customer = Customer::create([
            'vendor_id' => $vendor->id,
            'business_id' => $business->id,
            'name' => 'Customer One',
            'phone' => '9876543210',
        ]);
        Customer::create([
            'vendor_id' => $vendor->id,
            'business_id' => $business->id,
            'name' => 'Customer Two',
            'phone' => '9123456789',
        ]);

        $this->actingAs($owner)
            ->patch(route('business.customers.update', $customer), [
                'name' => 'Customer One',
                'phone' => '0 91234 56789',
            ])
            ->assertRedirect()
            ->assertSessionHasErrors([
                'phone' => 'A customer with this mobile number already exists. Search by mobile number and edit the existing customer instead.',
            ]);

        $this->assertDatabaseHas('customers', [
            'id' => $customer->id,
            'phone' => '9876543210',
        ]);
    }
}
