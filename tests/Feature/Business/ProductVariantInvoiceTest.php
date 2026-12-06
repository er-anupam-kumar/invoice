<?php

namespace Tests\Feature\Business;

use App\Models\Business;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ProductVariantInvoiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_variant_catalog_suggests_hsn_and_invoice_sale_decrements_variant_stock(): void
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

        $productResponse = $this->actingAs($owner)->post(route('business.products.store'), [
            'name' => 'Rice',
            'type' => 'product',
            'sku' => 'RICE',
            'hsn_sac' => '1006',
            'unit' => 'kg',
            'purchase_price' => 10,
            'selling_price' => 20,
            'gst_rate' => 5,
            'variants' => [
                [
                    'name' => '500 g',
                    'sku' => 'RICE-500G',
                    'unit' => 'pack',
                    'purchase_price' => 6,
                    'selling_price' => 12,
                    'opening_stock' => 10,
                    'minimum_stock' => 1,
                ],
                [
                    'name' => '1 kg',
                    'sku' => 'RICE-1KG',
                    'unit' => 'pack',
                    'purchase_price' => 10,
                    'selling_price' => 20,
                    'opening_stock' => 5,
                    'minimum_stock' => 1,
                ],
            ],
        ]);
        self::assertSame(302, $productResponse->getStatusCode());
        self::assertSame(route('business.products.index'), $productResponse->headers->get('Location'));

        $product = Product::where('business_id', $business->id)->where('sku', 'RICE')->firstOrFail();
        $variant = ProductVariant::where('sku', 'RICE-500G')->firstOrFail();

        $invoiceFormResponse = $this->get(route('business.invoices.create'));
        self::assertSame(200, $invoiceFormResponse->getStatusCode());
        $invoiceFormResponse
            ->assertSee('1006')
            ->assertSee('500 g')
            ->assertSee('Estimated invoice total')
            ->assertSee('Grand total (tentative)');

        $customer = Customer::create([
            'vendor_id' => $vendor->id,
            'business_id' => $business->id,
            'name' => 'Walk-in Customer',
            'is_active' => true,
        ]);

        $invoiceResponse = $this->post(route('business.invoices.store'), [
            'customer_id' => $customer->id,
            'invoice_type' => 'tax_invoice',
            'invoice_date' => '2026-12-06',
            'place_of_supply_state_code' => '10',
            'items' => [
                [
                    'product_id' => $product->id,
                    'variant_id' => $variant->id,
                    'description' => 'Rice - 500 g',
                    'hsn_sac' => 'WRONG-HSN',
                    'quantity' => 2,
                    'unit' => 'pack',
                    'rate' => 12,
                    'discount' => 0,
                    'gst_rate' => 5,
                ],
            ],
        ]);
        self::assertSame(302, $invoiceResponse->getStatusCode());
        self::assertSame([], $invoiceResponse->baseResponse->getSession()->get('errors', []));
        self::assertSame(route('business.invoices.index'), $invoiceResponse->headers->get('Location'));

        $this->assertDatabaseHas('invoice_items', [
            'product_id' => $product->id,
            'variant_id' => $variant->id,
            'hsn_sac' => '1006',
        ]);
        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $product->id,
            'variant_id' => $variant->id,
            'quantity' => -2,
        ]);
        $this->assertDatabaseHas('product_variants', [
            'id' => $variant->id,
            'current_stock' => 8,
        ]);
        $this->assertSame(1, Invoice::where('business_id', $business->id)->count());
    }
}
