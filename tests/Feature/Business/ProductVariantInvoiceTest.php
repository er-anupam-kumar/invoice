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
                    'opening_stock' => 1,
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
        $otherBusiness = Business::create([
            'vendor_id' => $vendor->id,
            'name' => 'Other Retail Business',
            'state_code' => '10',
        ]);
        Product::create([
            'vendor_id' => $vendor->id,
            'business_id' => $otherBusiness->id,
            'name' => 'Rice from another business',
            'sku' => 'RICE-OTHER',
            'type' => 'product',
            'unit' => 'kg',
            'selling_price' => 20,
            'gst_rate' => 5,
            'current_stock' => 0,
            'is_active' => true,
        ]);
        $customer = Customer::create([
            'vendor_id' => $vendor->id,
            'business_id' => $business->id,
            'name' => 'Walk-in Customer',
            'phone' => '98765 43210',
            'is_active' => true,
        ]);
        Customer::create([
            'vendor_id' => $vendor->id,
            'business_id' => $otherBusiness->id,
            'name' => 'Walk-in Customer from another business',
            'phone' => '9876543210',
            'is_active' => true,
        ]);

        $invoiceFormResponse = $this->get(route('business.invoices.create'));
        self::assertSame(200, $invoiceFormResponse->getStatusCode());
        $invoiceFormResponse
            ->assertSee('1006')
            ->assertDontSee('Search customers by name or mobile number')
            ->assertDontSee('Manage customers')
            ->assertDontSee('RICE-500G')
            ->assertDontSee('Walk-in Customer')
            ->assertSee('placeholder="Type a name or mobile number"', false)
            ->assertSee('Search product, SKU or barcode')
            ->assertSee('placeholder="Enter item description"', false)
            ->assertSee('<label class="save-product-option"', false)
            ->assertSee('<span class="save-product-label">Save this item to products</span>', false)
            ->assertDontSee('name="items[0][sku]"', false)
            ->assertDontSee('name="items[0][opening_stock]"', false)
            ->assertSee('id="add-item"', false)
            ->assertSee('data-bs-target="#additional-invoice-details"', false)
            ->assertSee('class="collapse" id="additional-invoice-details"', false)
            ->assertSee('id="new-customer-fields"', false)
            ->assertSee('col-12 col-md-4 col-lg', false)
            ->assertSee('min-height: 25vh', false)
            ->assertSee('class="card-body invoice-footer-body"', false)
            ->assertSee('id="customer-suggestions"', false)
            ->assertSee('data-role="product-suggestions"', false)
            ->assertSee("const businessStateCode = String('10');", false)
            ->assertDontSee('Estimated invoice total')
            ->assertDontSee('Intra-state · CGST + SGST')
            ->assertDontSee('Inter-state · IGST')
            ->assertSee('Grand total (tentative)');

        $productSearchResponse = $this->getJson(route('business.invoices.search.products', ['q' => 'RICE']));
        self::assertSame(200, $productSearchResponse->getStatusCode(), $productSearchResponse->getContent());
        $productSearchResults = $productSearchResponse->json();
        self::assertCount(1, $productSearchResults);
        self::assertSame($product->id, $productSearchResults[0]['id']);
        self::assertSame('500 g', $productSearchResults[0]['variants'][0]['name']);
        $customerSearchResponse = $this->getJson(route('business.invoices.search.customers', ['q' => 'Walk-in']));
        self::assertSame(200, $customerSearchResponse->getStatusCode(), $customerSearchResponse->getContent());
        $customerSearchResults = $customerSearchResponse->json();
        self::assertCount(1, $customerSearchResults);
        self::assertSame($customer->id, $customerSearchResults[0]['id']);
        $customerPhoneSearchResponse = $this->getJson(route('business.invoices.search.customers', ['q' => '+91 9876543210']));
        self::assertSame(200, $customerPhoneSearchResponse->getStatusCode(), $customerPhoneSearchResponse->getContent());
        self::assertSame($customer->id, $customerPhoneSearchResponse->json()[0]['id']);
        $phoneMatchResponse = $this->getJson(route('business.invoices.customer-phone-match', ['phone' => '+91 9876543210']));
        self::assertSame(200, $phoneMatchResponse->getStatusCode(), $phoneMatchResponse->getContent());
        self::assertSame($customer->id, $phoneMatchResponse->json()['customer']['id']);
        $noPhoneMatchResponse = $this->getJson(route('business.invoices.customer-phone-match', ['phone' => '9991234567']));
        self::assertNull($noPhoneMatchResponse->json()['customer']);
        for ($index = 1; $index <= 12; $index++) {
            Product::create([
                'vendor_id' => $vendor->id,
                'business_id' => $business->id,
                'name' => 'Bulk search product '.$index,
                'type' => 'product',
                'unit' => 'pcs',
                'selling_price' => 10,
                'gst_rate' => 0,
                'current_stock' => 0,
                'is_active' => true,
            ]);
            Customer::create([
                'vendor_id' => $vendor->id,
                'business_id' => $business->id,
                'name' => 'Bulk search customer '.$index,
                'is_active' => true,
            ]);
        }
        $bulkSearchResponse = $this->getJson(route('business.invoices.search.products', ['q' => 'Bulk search product']));
        self::assertSame(200, $bulkSearchResponse->getStatusCode(), $bulkSearchResponse->getContent());
        $bulkSearchResults = $bulkSearchResponse->json();
        self::assertCount(10, $bulkSearchResults);
        $bulkCustomerSearchResponse = $this->getJson(route('business.invoices.search.customers', ['q' => 'Bulk search customer']));
        self::assertSame(200, $bulkCustomerSearchResponse->getStatusCode(), $bulkCustomerSearchResponse->getContent());
        self::assertCount(10, $bulkCustomerSearchResponse->json());
        $this->getJson(route('business.invoices.search.customers', ['q' => 'x']))
            ->assertUnprocessable();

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
            'current_stock' => -1,
        ]);
        $this->assertSame(1, Invoice::where('business_id', $business->id)->count());
    }

    public function test_invoice_can_create_a_customer_and_catalog_product_inline(): void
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

        $response = $this->post(route('business.invoices.store'), [
            'new_customer_enabled' => '1',
            'new_customer' => [
                'name' => 'Walk-in Customer',
                'business_name' => 'Walk-in Store',
                'phone' => '9876543210',
                'email' => 'walkin@example.com',
                'gstin' => '10ABCDE1234F1Z5',
            ],
            'invoice_type' => 'tax_invoice',
            'invoice_date' => '2026-12-06',
            'place_of_supply_state_code' => '10',
            'items' => [
                [
                    'save_as_product' => '1',
                    'description' => 'New rice',
                    'hsn_sac' => '1006',
                    'quantity' => 2,
                    'unit' => 'kg',
                    'rate' => 20,
                    'discount' => 0,
                    'gst_rate' => 5,
                ],
            ],
        ]);

        $response->assertRedirect(route('business.invoices.index'));
        $response->assertSessionHasNoErrors();

        $customer = Customer::where('business_id', $business->id)->where('email', 'walkin@example.com')->firstOrFail();
        $product = Product::where('business_id', $business->id)->where('name', 'New rice')->firstOrFail();
        $invoice = Invoice::where('business_id', $business->id)->firstOrFail();
        $this->assertDatabaseHas('invoices', [
            'id' => $invoice->id,
            'customer_id' => $customer->id,
        ]);
        $this->assertDatabaseHas('invoice_items', [
            'invoice_id' => $invoice->id,
            'product_id' => $product->id,
            'hsn_sac' => '1006',
        ]);
        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'sku' => null,
            'opening_stock' => 999999,
            'current_stock' => 999997,
        ]);
        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $product->id,
            'quantity' => 999999,
            'movement_type' => 'opening',
        ]);
        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $product->id,
            'quantity' => -2,
            'movement_type' => 'sale',
        ]);

        $this->get(route('business.customers.edit', $customer))
            ->assertOk()
            ->assertSee('Edit customer')
            ->assertSee('Walk-in Customer')
            ->assertSee('walkin@example.com');
        $this->get(route('business.products.edit', $product))
            ->assertOk()
            ->assertSee('Edit product')
            ->assertSee('New rice')
            ->assertDontSee('INLINE-RICE');
        $this->get(route('business.invoices.create'))
            ->assertOk()
            ->assertDontSee('Walk-in Customer')
            ->assertDontSee('9876543210')
            ->assertDontSee('New rice');
    }

    public function test_invoice_does_not_adjust_stock_for_a_catalog_service(): void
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
        $customer = Customer::create([
            'vendor_id' => $vendor->id,
            'business_id' => $business->id,
            'name' => 'Walk-in Customer',
            'is_active' => true,
        ]);
        $service = Product::create([
            'vendor_id' => $vendor->id,
            'business_id' => $business->id,
            'name' => 'Consultation',
            'type' => 'service',
            'unit' => 'hour',
            'selling_price' => 50,
            'gst_rate' => 0,
            'current_stock' => 0,
            'is_active' => true,
        ]);

        $response = $this->actingAs($owner)->post(route('business.invoices.store'), [
            'customer_id' => $customer->id,
            'invoice_type' => 'tax_invoice',
            'invoice_date' => '2026-12-06',
            'place_of_supply_state_code' => '10',
            'items' => [
                [
                    'product_id' => $service->id,
                    'description' => 'Consultation',
                    'quantity' => 1,
                    'unit' => 'hour',
                    'rate' => 50,
                    'discount' => 0,
                    'gst_rate' => 0,
                ],
            ],
        ]);

        $response->assertRedirect(route('business.invoices.index'));
        $response->assertSessionHasNoErrors();
        $this->assertDatabaseHas('invoice_items', [
            'product_id' => $service->id,
            'description' => 'Consultation',
        ]);
        $this->assertDatabaseHas('products', [
            'id' => $service->id,
            'current_stock' => 0,
        ]);
        $this->assertDatabaseMissing('stock_movements', ['product_id' => $service->id]);
    }

    public function test_invoice_assigns_default_stock_to_a_new_product_without_stock_input(): void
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

        $this->actingAs($owner)
            ->post(route('business.invoices.store'), [
                'new_customer_enabled' => '1',
                'new_customer' => ['name' => 'Unpersisted Customer'],
                'invoice_type' => 'tax_invoice',
                'invoice_date' => '2026-12-06',
                'place_of_supply_state_code' => '10',
                'items' => [
                    [
                        'save_as_product' => '1',
                        'description' => 'Unpersisted product',
                        'quantity' => 2,
                        'unit' => 'pcs',
                        'rate' => 10,
                        'discount' => 0,
                        'gst_rate' => 0,
                    ],
                ],
            ])
            ->assertRedirect(route('business.invoices.index'))
            ->assertSessionHasNoErrors();

        $product = Product::where('business_id', $business->id)->where('name', 'Unpersisted product')->firstOrFail();
        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'sku' => null,
            'opening_stock' => 999999,
            'current_stock' => 999997,
        ]);
        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $product->id,
            'quantity' => 999999,
            'movement_type' => 'opening',
        ]);
        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $product->id,
            'quantity' => -2,
            'movement_type' => 'sale',
        ]);
        $this->assertDatabaseCount('invoices', 1);
    }

    public function test_product_creation_rejects_a_duplicate_name_ignoring_case(): void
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
        Product::create([
            'vendor_id' => $vendor->id,
            'business_id' => $business->id,
            'name' => 'Rice',
            'type' => 'product',
            'unit' => 'kg',
            'purchase_price' => 10,
            'selling_price' => 20,
            'gst_rate' => 5,
            'current_stock' => 0,
            'is_active' => true,
        ]);

        $this->actingAs($owner)
            ->post(route('business.products.store'), [
                'name' => 'rIcE',
                'type' => 'product',
                'unit' => 'kg',
                'purchase_price' => 10,
                'selling_price' => 20,
                'gst_rate' => 5,
                'opening_stock' => 0,
                'minimum_stock' => 0,
            ])
            ->assertRedirect()
            ->assertSessionHasErrors([
                'name' => 'A product or service with this name already exists. Search the catalog and edit it to add variants instead of creating a duplicate.',
            ]);

        $this->assertDatabaseCount('products', 1);
    }

    public function test_invoice_rejects_creating_a_customer_with_an_existing_mobile_number(): void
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
        Customer::create([
            'vendor_id' => $vendor->id,
            'business_id' => $business->id,
            'name' => 'Existing Customer',
            'phone' => '98765 43210',
            'is_active' => true,
        ]);

        $this->actingAs($owner)
            ->post(route('business.invoices.store'), [
                'new_customer_enabled' => '1',
                'new_customer' => [
                    'name' => 'Duplicate Customer',
                    'phone' => '+91 98765-43210',
                ],
                'invoice_type' => 'tax_invoice',
                'invoice_date' => '2026-12-06',
                'place_of_supply_state_code' => '10',
                'items' => [
                    [
                        'description' => 'Custom item',
                        'quantity' => 1,
                        'unit' => 'pcs',
                        'rate' => 10,
                        'discount' => 0,
                        'gst_rate' => 0,
                    ],
                ],
            ])
            ->assertRedirect()
            ->assertSessionHasErrors([
                'new_customer.phone' => 'A customer with this mobile number already exists. Select the existing customer instead.',
            ]);

        $this->assertDatabaseCount('invoices', 0);
        $this->assertDatabaseCount('customers', 1);
    }

    public function test_invoice_rejects_saving_a_product_that_already_exists_in_the_catalog(): void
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
        $customer = Customer::create([
            'vendor_id' => $vendor->id,
            'business_id' => $business->id,
            'name' => 'Walk-in Customer',
            'is_active' => true,
        ]);
        Product::create([
            'vendor_id' => $vendor->id,
            'business_id' => $business->id,
            'name' => 'Rice',
            'type' => 'product',
            'unit' => 'kg',
            'purchase_price' => 10,
            'selling_price' => 20,
            'gst_rate' => 5,
            'current_stock' => 10,
            'is_active' => true,
        ]);

        $this->actingAs($owner)
            ->post(route('business.invoices.store'), [
                'customer_id' => $customer->id,
                'invoice_type' => 'tax_invoice',
                'invoice_date' => '2026-12-06',
                'place_of_supply_state_code' => '10',
                'items' => [
                    [
                        'save_as_product' => '1',
                        'description' => 'rIcE',
                        'quantity' => 1,
                        'unit' => 'kg',
                        'rate' => 20,
                        'discount' => 0,
                        'gst_rate' => 5,
                    ],
                ],
            ])
            ->assertRedirect()
            ->assertSessionHasErrors([
                'items.0.description' => 'This product already exists in your catalog. Select it from the product list, or edit it to add a variant.',
            ]);

        $this->assertDatabaseCount('invoices', 0);
        $this->assertDatabaseCount('products', 1);
    }

    public function test_invoice_can_be_edited_and_recalculates_totals_and_stock(): void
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
        $customer = Customer::create([
            'vendor_id' => $vendor->id,
            'business_id' => $business->id,
            'name' => 'Walk-in Customer',
            'is_active' => true,
        ]);
        $product = Product::create([
            'vendor_id' => $vendor->id,
            'business_id' => $business->id,
            'name' => 'Rice',
            'type' => 'product',
            'unit' => 'kg',
            'selling_price' => 10,
            'gst_rate' => 0,
            'current_stock' => 3,
            'is_active' => true,
        ]);
        $invoice = Invoice::create([
            'vendor_id' => $vendor->id,
            'business_id' => $business->id,
            'customer_id' => $customer->id,
            'number' => 'INV-EDIT-1',
            'type' => 'tax_invoice',
            'status' => 'issued',
            'invoice_date' => '2026-12-06',
            'place_of_supply' => '10',
            'subtotal' => 20,
            'taxable_value' => 20,
            'grand_total' => 20,
            'balance_due' => 20,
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

        $this->actingAs($owner)
            ->get(route('business.invoices.edit', $invoice))
            ->assertOk()
            ->assertSee('Edit invoice');

        $this->put(route('business.invoices.update', $invoice), [
            'customer_id' => $customer->id,
            'invoice_type' => 'tax_invoice',
            'invoice_date' => '2026-12-06',
            'place_of_supply_state_code' => '10',
            'items' => [
                [
                    'product_id' => $product->id,
                    'description' => 'Premium rice',
                    'quantity' => 3,
                    'unit' => 'kg',
                    'rate' => 20,
                    'discount' => 0,
                    'gst_rate' => 5,
                ],
            ],
        ])->assertRedirect(route('business.invoices.index'));

        $this->assertDatabaseHas('invoices', [
            'id' => $invoice->id,
            'grand_total' => 63,
            'balance_due' => 63,
        ]);
        $this->assertDatabaseHas('invoice_items', [
            'invoice_id' => $invoice->id,
            'description' => 'Premium rice',
            'quantity' => 3,
        ]);
        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'current_stock' => 2,
        ]);
        $this->assertDatabaseHas('stock_movements', [
            'reference_type' => Invoice::class,
            'reference_id' => $invoice->id,
            'quantity' => 2,
            'movement_type' => 'adjustment',
        ]);
        $this->assertDatabaseHas('stock_movements', [
            'reference_type' => Invoice::class,
            'reference_id' => $invoice->id,
            'quantity' => -3,
            'movement_type' => 'sale',
        ]);
    }
}
