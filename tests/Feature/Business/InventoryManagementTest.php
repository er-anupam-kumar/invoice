<?php

namespace Tests\Feature\Business;

use App\Models\Business;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\StockAdjustment;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class InventoryManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_variant_adjustments_update_stock_and_reject_negative_balance(): void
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
        ]);
        $variant = ProductVariant::create([
            'product_id' => $product->id,
            'vendor_id' => $vendor->id,
            'business_id' => $business->id,
            'name' => '500 g',
            'unit' => 'pack',
            'opening_stock' => 10,
            'current_stock' => 10,
            'minimum_stock' => 1,
        ]);

        $this->actingAs($owner)
            ->post(route('business.inventory.adjustments.store'), [
                'product_id' => $product->id,
                'variant_id' => $variant->id,
                'quantity_change' => -3,
                'reason' => 'Damaged packs',
            ])
            ->assertRedirect(route('business.inventory.index'));

        $this->assertDatabaseHas('product_variants', [
            'id' => $variant->id,
            'current_stock' => 7,
        ]);
        $this->assertDatabaseHas('stock_adjustments', [
            'product_id' => $product->id,
            'variant_id' => $variant->id,
            'quantity_change' => -3,
            'reason' => 'Damaged packs',
        ]);

        $this->from(route('business.inventory.index'))
            ->post(route('business.inventory.adjustments.store'), [
                'product_id' => $product->id,
                'variant_id' => $variant->id,
                'quantity_change' => -8,
                'reason' => 'Invalid over-adjustment',
            ])
            ->assertRedirect(route('business.inventory.index'))
            ->assertSessionHasErrors(['quantity_change' => 'This adjustment would make stock negative.']);

        $this->assertSame(1, StockAdjustment::where('business_id', $business->id)->count());
        $this->assertDatabaseHas('product_variants', [
            'id' => $variant->id,
            'current_stock' => 7,
        ]);
    }
}
