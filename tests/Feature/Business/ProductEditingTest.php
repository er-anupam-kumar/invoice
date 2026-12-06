<?php

namespace Tests\Feature\Business;

use App\Models\Business;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ProductEditingTest extends TestCase
{
    use RefreshDatabase;

    public function test_product_edit_updates_variant_details_and_preserves_existing_stock(): void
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
        $product = Product::create([
            'vendor_id' => $vendor->id,
            'business_id' => $business->id,
            'name' => 'Tea',
            'type' => 'product',
            'unit' => 'kg',
            'purchase_price' => 50,
            'selling_price' => 80,
            'gst_rate' => 5,
            'current_stock' => 3,
            'is_active' => true,
        ]);
        $variant = ProductVariant::create([
            'product_id' => $product->id,
            'vendor_id' => $vendor->id,
            'business_id' => $business->id,
            'name' => '500 g',
            'sku' => 'TEA-500',
            'unit' => 'pack',
            'purchase_price' => 30,
            'selling_price' => 45,
            'opening_stock' => 10,
            'current_stock' => 7,
            'minimum_stock' => 1,
            'is_active' => true,
        ]);

        $this->actingAs($owner)
            ->get(route('business.products.edit', $product))
            ->assertOk()
            ->assertSee('Edit product')
            ->assertSee('7.000 pack');

        $this->patch(route('business.products.update', $product), [
            'name' => 'Premium Tea',
            'sku' => null,
            'barcode' => null,
            'hsn_sac' => '0902',
            'unit' => 'kg',
            'purchase_price' => 55,
            'selling_price' => 90,
            'gst_rate' => 5,
            'description' => 'Updated product details',
            'variants' => [
                [
                    'id' => $variant->id,
                    'name' => '500 g',
                    'sku' => 'TEA-500',
                    'barcode' => null,
                    'unit' => 'pack',
                    'purchase_price' => 32,
                    'selling_price' => 50,
                    'gst_rate' => null,
                    'minimum_stock' => 2,
                    'is_active' => 1,
                ],
                [
                    'name' => '1 kg',
                    'sku' => 'TEA-1KG',
                    'barcode' => null,
                    'unit' => 'pack',
                    'purchase_price' => 55,
                    'selling_price' => 90,
                    'gst_rate' => null,
                    'minimum_stock' => 1,
                    'is_active' => 1,
                    'opening_stock' => 4,
                ],
            ],
        ])->assertRedirect(route('business.products.index'));

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'name' => 'Premium Tea',
            'current_stock' => 3,
        ]);
        $this->assertDatabaseHas('product_variants', [
            'id' => $variant->id,
            'selling_price' => 50,
            'current_stock' => 7,
            'minimum_stock' => 2,
        ]);
        $this->assertDatabaseHas('product_variants', [
            'product_id' => $product->id,
            'sku' => 'TEA-1KG',
            'opening_stock' => 4,
            'current_stock' => 4,
        ]);
        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $product->id,
            'quantity' => 4,
            'movement_type' => 'opening',
        ]);
    }

    public function test_product_edit_does_not_expose_another_business_product(): void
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
        $otherProduct = Product::create([
            'vendor_id' => $otherVendor->id,
            'business_id' => $otherBusiness->id,
            'name' => 'Private product',
            'type' => 'product',
        ]);

        $this->actingAs($owner)
            ->get(route('business.products.edit', $otherProduct))
            ->assertNotFound();
    }

    public function test_product_edit_rejects_renaming_a_product_to_an_existing_name(): void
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
        $product = Product::create([
            'vendor_id' => $vendor->id,
            'business_id' => $business->id,
            'name' => 'Tea',
            'type' => 'product',
            'unit' => 'kg',
            'purchase_price' => 50,
            'selling_price' => 80,
            'gst_rate' => 5,
            'current_stock' => 3,
            'is_active' => true,
        ]);
        Product::create([
            'vendor_id' => $vendor->id,
            'business_id' => $business->id,
            'name' => 'Coffee',
            'type' => 'product',
            'unit' => 'kg',
            'is_active' => true,
        ]);

        $this->actingAs($owner)
            ->patch(route('business.products.update', $product), [
                'name' => 'coffee',
                'sku' => null,
                'barcode' => null,
                'hsn_sac' => null,
                'unit' => 'kg',
                'purchase_price' => 50,
                'selling_price' => 80,
                'gst_rate' => 5,
                'description' => null,
            ])
            ->assertRedirect()
            ->assertSessionHasErrors([
                'name' => 'A product or service with this name already exists. Search the catalog and edit it to add variants instead of creating a duplicate.',
            ]);

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'name' => 'Tea',
        ]);
    }

    public function test_product_edit_rejects_duplicate_product_and_variant_barcodes(): void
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
        $product = Product::create([
            'vendor_id' => $vendor->id,
            'business_id' => $business->id,
            'name' => 'Tea',
            'type' => 'product',
            'barcode' => 'TEA',
            'unit' => 'kg',
            'purchase_price' => 50,
            'selling_price' => 80,
            'gst_rate' => 5,
            'is_active' => true,
        ]);
        $otherProduct = Product::create([
            'vendor_id' => $vendor->id,
            'business_id' => $business->id,
            'name' => 'Coffee',
            'type' => 'product',
            'barcode' => 'COF',
        ]);
        $variant = ProductVariant::create([
            'product_id' => $product->id,
            'vendor_id' => $vendor->id,
            'business_id' => $business->id,
            'name' => '500 g',
            'barcode' => 'TEA-500',
            'unit' => 'pack',
            'purchase_price' => 30,
            'selling_price' => 45,
            'opening_stock' => 0,
            'current_stock' => 0,
            'minimum_stock' => 0,
            'is_active' => true,
        ]);
        ProductVariant::create([
            'product_id' => $otherProduct->id,
            'vendor_id' => $vendor->id,
            'business_id' => $business->id,
            'name' => '500 g',
            'barcode' => 'COF-500',
            'unit' => 'pack',
            'purchase_price' => 30,
            'selling_price' => 45,
            'opening_stock' => 0,
            'current_stock' => 0,
            'minimum_stock' => 0,
            'is_active' => true,
        ]);

        $this->actingAs($owner)
            ->patch(route('business.products.update', $product), [
                'name' => 'Tea',
                'sku' => null,
                'barcode' => 'COF',
                'hsn_sac' => null,
                'unit' => 'kg',
                'purchase_price' => 50,
                'selling_price' => 80,
                'gst_rate' => 5,
                'description' => null,
                'variants' => [
                    [
                        'id' => $variant->id,
                        'name' => '500 g',
                        'sku' => null,
                        'barcode' => 'COF-500',
                        'unit' => 'pack',
                        'purchase_price' => 30,
                        'selling_price' => 45,
                        'gst_rate' => null,
                        'minimum_stock' => 0,
                        'is_active' => 1,
                    ],
                ],
            ])
            ->assertRedirect()
            ->assertSessionHasErrors(['barcode', 'variants.0.barcode']);

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'barcode' => 'TEA',
        ]);
        $this->assertDatabaseHas('product_variants', [
            'id' => $variant->id,
            'barcode' => 'TEA-500',
        ]);
    }
}
