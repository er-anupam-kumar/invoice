<?php

namespace Tests\Feature\Billing;

use App\Models\Business;
use App\Models\BusinessBankAccount;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;
use Tests\TestCase;

class InvoicePdfViewTest extends TestCase
{
    public function test_invoice_pdf_renders_vendor_bill_details_and_tax_summary(): void
    {
        $business = new Business([
            'name' => 'A S Traders',
            'legal_name' => 'A S Traders',
            'gstin' => '10ABCDE1234F1Z5',
            'state' => 'Bihar',
            'state_code' => '10',
            'address' => 'Ground Floor, Patna, Bihar',
        ]);
        $business->setRelation('bankAccounts', new Collection([
            new BusinessBankAccount([
                'account_name' => 'Rajkumari Devi',
                'account_number' => '1234567890',
                'ifsc_code' => 'PUNB0BMG806',
                'bank_name' => 'Bihar Gramin Bank',
                'branch_name' => 'Tola Khadda',
            ]),
        ]));

        $customer = new Customer([
            'name' => 'Rajkumari Devi',
            'business_name' => 'Rajkumari Devi',
            'gstin' => 'NA',
            'state' => 'Bihar',
            'state_code' => '10',
            'billing_address' => 'Bahuarwa Khurd',
        ]);

        $invoice = new Invoice([
            'number' => '122',
            'type' => 'tax_invoice',
            'invoice_date' => CarbonImmutable::parse('2026-10-11'),
            'date_of_supply' => CarbonImmutable::parse('2026-09-01'),
            'purchase_order_date' => CarbonImmutable::parse('2026-09-30'),
            'reference_number' => 'PO-122',
            'dispatch_from' => 'Rajkumari Devi, Bihar',
            'place_of_supply' => '10',
            'subtotal' => '1000.00',
            'discount_total' => '0.00',
            'taxable_value' => '1000.00',
            'cgst_total' => '90.00',
            'sgst_total' => '90.00',
            'igst_total' => '0.00',
            'round_off' => '0.00',
            'grand_total' => '1180.00',
            'balance_due' => '1180.00',
        ]);
        $invoice->setRelation('customer', $customer);
        $invoice->setRelation('items', new Collection([
            new InvoiceItem([
                'description' => 'DAL MASUR',
                'hsn_sac' => '0713',
                'quantity' => '10.000',
                'unit' => 'KG',
                'rate' => '100.00',
                'taxable_amount' => '1000.00',
                'gst_rate' => '18.00',
                'cgst' => '90.00',
                'sgst' => '90.00',
                'igst' => '0.00',
                'line_total' => '1180.00',
            ]),
        ]));

        $html = view('billing.invoices.pdf', [
            'invoice' => $invoice,
            'business' => $business,
            'amountInWords' => 'ONE THOUSAND ONE HUNDRED EIGHTY RUPEES ONLY',
        ])->render();

        $this->assertStringContainsString('TAX INVOICE', $html);
        $this->assertStringContainsString('A S Traders', $html);
        $this->assertStringContainsString('.seller-header td { border: 1px solid #444; padding: 7px; text-align: left;', $html);
        $this->assertStringContainsString('.seller-name { font-size: 22px;', $html);
        $this->assertStringContainsString('text-align: left;', $html);
        $this->assertStringContainsString('<td class="nowrap" style="width: 18%">', $html);
        $this->assertStringContainsString('DAL MASUR', $html);
        $this->assertStringContainsString('<table class="word-summary">', $html);
        $this->assertStringContainsString('Bihar Gramin Bank', $html);
        $this->assertStringContainsString('₹ 1,180.00', $html);
        $this->assertStringContainsString('ONE THOUSAND ONE HUNDRED EIGHTY RUPEES ONLY', $html);
        $this->assertStringContainsString('CGST', $html);
        $this->assertStringContainsString('SGST', $html);
        $this->assertStringNotContainsString('IGST', $html);
    }

    public function test_inter_state_invoice_pdf_shows_igst_without_cgst_or_sgst(): void
    {
        $business = new Business([
            'name' => 'A S Traders',
            'legal_name' => 'A S Traders',
            'state' => 'Bihar',
            'state_code' => '10',
        ]);
        $business->setRelation('bankAccounts', new Collection());

        $customer = new Customer([
            'name' => 'Interstate Customer',
            'state' => 'Maharashtra',
            'state_code' => '27',
        ]);

        $invoice = new Invoice([
            'number' => '123',
            'type' => 'tax_invoice',
            'invoice_date' => CarbonImmutable::parse('2026-10-11'),
            'place_of_supply' => '27',
            'subtotal' => '1000.00',
            'discount_total' => '0.00',
            'taxable_value' => '1000.00',
            'cgst_total' => '0.00',
            'sgst_total' => '0.00',
            'igst_total' => '180.00',
            'round_off' => '0.00',
            'grand_total' => '1180.00',
            'balance_due' => '1180.00',
        ]);
        $invoice->setRelation('customer', $customer);
        $invoice->setRelation('items', new Collection([
            new InvoiceItem([
                'description' => 'DAL MASUR',
                'hsn_sac' => '0713',
                'quantity' => '10.000',
                'unit' => 'KG',
                'rate' => '100.00',
                'taxable_amount' => '1000.00',
                'gst_rate' => '18.00',
                'cgst' => '0.00',
                'sgst' => '0.00',
                'igst' => '180.00',
                'line_total' => '1180.00',
            ]),
        ]));

        $html = view('billing.invoices.pdf', [
            'invoice' => $invoice,
            'business' => $business,
            'amountInWords' => 'ONE THOUSAND ONE HUNDRED EIGHTY RUPEES ONLY',
        ])->render();

        $this->assertStringContainsString('IGST', $html);
        $this->assertStringNotContainsString('CGST', $html);
        $this->assertStringNotContainsString('SGST', $html);
    }
}
