<?php

namespace Tests\Feature\Business;

use App\Models\Business;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Product;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class InvoicePaymentTest extends TestCase
{
    use RefreshDatabase;

    public function test_partial_and_final_receipts_update_invoice_balance_and_status(): void
    {
        [$owner, $business, $invoice] = $this->createOutstandingInvoice();
        $this->actingAs($owner);

        $this->post(route('business.payments.store'), [
            'invoice_id' => $invoice->id,
            'amount' => 40,
            'payment_date' => '2026-12-06',
            'method' => 'upi',
            'reference' => 'UPI-001',
        ])->assertRedirect(route('business.payments.index'));

        $this->assertDatabaseHas('invoices', [
            'id' => $invoice->id,
            'status' => 'issued',
            'amount_received' => 40,
            'balance_due' => 60,
        ]);
        $this->assertDatabaseHas('payments', [
            'business_id' => $business->id,
            'type' => 'receipt',
            'party_id' => $invoice->customer_id,
            'amount' => 40,
            'reference' => 'UPI-001',
        ]);

        $this->post(route('business.payments.store'), [
            'invoice_id' => $invoice->id,
            'amount' => 60,
            'payment_date' => '2026-12-06',
            'method' => 'cash',
        ])->assertRedirect(route('business.payments.index'));

        $this->assertDatabaseHas('invoices', [
            'id' => $invoice->id,
            'status' => 'paid',
            'amount_received' => 100,
            'balance_due' => 0,
        ]);
        $this->assertSame(2, Payment::where('business_id', $business->id)->count());
        $this->assertDatabaseCount('payment_allocations', 2);
    }

    public function test_payment_cannot_exceed_invoice_balance(): void
    {
        [$owner, $business, $invoice] = $this->createOutstandingInvoice();
        $this->actingAs($owner);

        $this->from(route('business.payments.create'))
            ->post(route('business.payments.store'), [
                'invoice_id' => $invoice->id,
                'amount' => 100.01,
                'payment_date' => '2026-12-06',
                'method' => 'cash',
            ])
            ->assertRedirect(route('business.payments.create'))
            ->assertSessionHasErrors(['amount' => 'The payment cannot exceed the invoice balance due.']);

        $this->assertSame(0, Payment::where('business_id', $business->id)->count());
        $this->assertDatabaseHas('invoices', [
            'id' => $invoice->id,
            'amount_received' => 0,
            'balance_due' => 100,
            'status' => 'issued',
        ]);
    }

    public function test_paid_part_invoice_can_be_cancelled_without_reversing_receipts_or_stock(): void
    {
        [$owner, $business, $invoice] = $this->createOutstandingInvoice();
        $product = Product::create([
            'vendor_id' => $business->vendor_id,
            'business_id' => $business->id,
            'name' => 'Rice',
            'type' => 'product',
            'unit' => 'kg',
            'selling_price' => 10,
            'gst_rate' => 0,
            'current_stock' => 3,
            'is_active' => true,
        ]);
        $invoice->items()->create([
            'product_id' => $product->id,
            'description' => 'Rice',
            'quantity' => 2,
            'unit' => 'kg',
            'rate' => 10,
            'taxable_amount' => 20,
            'gst_rate' => 0,
            'cgst' => 0,
            'sgst' => 0,
            'igst' => 0,
            'line_total' => 20,
        ]);
        $this->actingAs($owner);

        $this->post(route('business.payments.store'), [
            'invoice_id' => $invoice->id,
            'amount' => 40,
            'payment_date' => '2026-12-06',
            'method' => 'upi',
        ])->assertRedirect(route('business.payments.index'));

        $this->get(route('business.invoices.edit', $invoice))->assertForbidden();
        $this->patch(route('business.invoices.cancel', $invoice))
            ->assertRedirect(route('business.invoices.index'));

        $this->assertDatabaseHas('invoices', [
            'id' => $invoice->id,
            'status' => 'cancelled',
            'amount_received' => 40,
            'balance_due' => 60,
        ]);
        $this->assertDatabaseHas('payments', [
            'business_id' => $business->id,
            'amount' => 40,
            'party_id' => $invoice->customer_id,
        ]);
        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'current_stock' => 3,
        ]);

        $this->from(route('business.payments.create'))
            ->post(route('business.payments.store'), [
                'invoice_id' => $invoice->id,
                'amount' => 10,
                'payment_date' => '2026-12-06',
                'method' => 'cash',
            ])
            ->assertRedirect(route('business.payments.create'))
            ->assertSessionHasErrors('invoice_id');

        $this->assertSame(1, Payment::where('business_id', $business->id)->count());
    }

    /**
     * @return array{User, Business, Invoice}
     */
    private function createOutstandingInvoice(): array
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
            'name' => 'Asha Stores',
        ]);
        $invoice = Invoice::create([
            'vendor_id' => $vendor->id,
            'business_id' => $business->id,
            'customer_id' => $customer->id,
            'number' => 'INV-000001',
            'type' => 'tax_invoice',
            'status' => 'issued',
            'invoice_date' => '2026-12-06',
            'subtotal' => 100,
            'taxable_value' => 100,
            'grand_total' => 100,
            'amount_received' => 0,
            'balance_due' => 100,
        ]);

        return [$owner, $business, $invoice];
    }
}
