<?php

namespace Tests\Feature\Business;

use App\Models\Business;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Purchase;
use App\Models\Supplier;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class SupplierPurchaseTest extends TestCase
{
    use RefreshDatabase;

    public function test_recording_supplier_purchase_adds_stock_and_saves_supplier_reference(): void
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
        $supplierResponse = $this->actingAs($owner)->post(route('business.suppliers.store'), [
            'name' => 'Grain Wholesale',
            'gstin' => '10ABCDE1234F1Z5',
            'email' => 'sales@grain.example',
            'phone' => '9876543210',
            'opening_balance' => 0,
        ]);
        $supplierResponse->assertRedirect(route('business.suppliers.index'));
        $supplier = Supplier::where('business_id', $business->id)->firstOrFail();
        $product = Product::create([
            'vendor_id' => $vendor->id,
            'business_id' => $business->id,
            'name' => 'Rice',
            'type' => 'product',
            'unit' => 'kg',
            'purchase_price' => 10,
            'selling_price' => 15,
            'gst_rate' => 5,
            'is_active' => true,
        ]);
        $variant = ProductVariant::create([
            'product_id' => $product->id,
            'vendor_id' => $vendor->id,
            'business_id' => $business->id,
            'name' => '5 kg bag',
            'unit' => 'bag',
            'purchase_price' => 45,
            'selling_price' => 65,
            'opening_stock' => 5,
            'current_stock' => 5,
            'minimum_stock' => 1,
            'is_active' => true,
        ]);

        $this->get(route('business.purchases.create'))
            ->assertOk()
            ->assertSee('Grain Wholesale')
            ->assertSee('Rice');

        $purchaseResponse = $this->post(route('business.purchases.store'), [
            'supplier_id' => $supplier->id,
            'purchase_date' => '2026-12-06',
            'reference' => 'SUP-INV-44',
            'items' => [
                [
                    'product_id' => $product->id,
                    'variant_id' => $variant->id,
                    'quantity' => 2,
                    'rate' => 10,
                    'gst_rate' => 5,
                ],
            ],
        ]);

        $purchaseResponse->assertRedirect(route('business.purchases.index'));
        $purchase = Purchase::where('business_id', $business->id)->firstOrFail();
        $this->assertDatabaseHas('purchases', [
            'id' => $purchase->id,
            'reference' => 'SUP-INV-44',
            'status' => 'received',
            'subtotal' => 20,
            'tax_total' => 1,
            'grand_total' => 21,
        ]);
        $this->assertDatabaseHas('purchase_items', [
            'purchase_id' => $purchase->id,
            'product_id' => $product->id,
            'variant_id' => $variant->id,
            'quantity' => 2,
        ]);
        $this->assertDatabaseHas('product_variants', [
            'id' => $variant->id,
            'current_stock' => 7,
        ]);
        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $product->id,
            'variant_id' => $variant->id,
            'quantity' => 2,
            'movement_type' => 'purchase',
        ]);
    }
}
