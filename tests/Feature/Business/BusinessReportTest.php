<?php

namespace Tests\Feature\Business;

use App\Models\Business;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class BusinessReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_report_is_date_filtered_and_scoped_to_the_current_business(): void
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
        $business = Business::create(['vendor_id' => $vendor->id, 'name' => 'Business A']);
        $otherBusiness = Business::create(['vendor_id' => $otherVendor->id, 'name' => 'Business B']);
        $owner = User::factory()->create(['vendor_id' => $vendor->id]);
        $owner->assignRole(Role::findOrCreate('Vendor Owner', 'web'));
        $customer = Customer::create([
            'vendor_id' => $vendor->id,
            'business_id' => $business->id,
            'name' => 'Asha Stores',
        ]);
        Invoice::create([
            'vendor_id' => $vendor->id,
            'business_id' => $business->id,
            'customer_id' => $customer->id,
            'number' => 'INV-000001',
            'type' => 'tax_invoice',
            'status' => 'issued',
            'invoice_date' => '2026-12-05',
            'subtotal' => 100,
            'discount_total' => 10,
            'taxable_value' => 90,
            'cgst_total' => 9,
            'sgst_total' => 9,
            'grand_total' => 108,
            'amount_received' => 20,
            'balance_due' => 88,
        ]);
        Invoice::create([
            'vendor_id' => $vendor->id,
            'business_id' => $business->id,
            'customer_id' => $customer->id,
            'number' => 'QUO-000002',
            'type' => 'quotation',
            'status' => 'issued',
            'invoice_date' => '2026-12-05',
            'grand_total' => 500,
            'balance_due' => 500,
        ]);
        Invoice::create([
            'vendor_id' => $otherVendor->id,
            'business_id' => $otherBusiness->id,
            'number' => 'INV-OTHER',
            'type' => 'tax_invoice',
            'status' => 'issued',
            'invoice_date' => '2026-12-05',
            'grand_total' => 900,
            'balance_due' => 900,
        ]);

        $this->actingAs($owner)
            ->get(route('business.reports.index', ['from' => '2026-12-01', 'to' => '2026-12-06']))
            ->assertOk()
            ->assertSee('₹ 108.00')
            ->assertSee('₹ 88.00')
            ->assertDontSee('₹ 900.00')
            ->assertDontSee('₹ 500.00');

        $this->get(route('business.reports.export', ['from' => '2026-12-01', 'to' => '2026-12-06']))
            ->assertDownload('business-report-20261201-20261206.csv');
    }
}
