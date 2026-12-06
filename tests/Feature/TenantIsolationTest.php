<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\User;
use App\Models\Vendor;
use App\Services\Tenancy\BusinessContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class TenantIsolationTest extends TestCase
{
    use RefreshDatabase;

    public function test_vendor_owner_can_only_resolve_own_businesses(): void
    {
        $vendorA = Vendor::create(['name' => 'A', 'owner_name' => 'Owner A', 'email' => 'a@example.com', 'status' => 'active']);
        $vendorB = Vendor::create(['name' => 'B', 'owner_name' => 'Owner B', 'email' => 'b@example.com', 'status' => 'active']);
        $businessA = Business::create(['vendor_id' => $vendorA->id, 'name' => 'A Business']);
        $businessB = Business::create(['vendor_id' => $vendorB->id, 'name' => 'B Business']);

        $owner = User::factory()->create(['vendor_id' => $vendorA->id]);
        $ownerRole = Role::findOrCreate('Vendor Owner', 'web');
        $owner->assignRole($ownerRole);

        $context = app(BusinessContext::class);

        $this->assertTrue($context->ensureOwnedBy($owner, $businessA));
        $this->assertFalse($context->ensureOwnedBy($owner, $businessB));
    }
}
