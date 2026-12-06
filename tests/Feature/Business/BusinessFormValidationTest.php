<?php

namespace Tests\Feature\Business;

use App\Models\User;
use App\Models\Vendor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class BusinessFormValidationTest extends TestCase
{
    use RefreshDatabase;

    public function test_business_form_values_are_retained_after_validation_failure(): void
    {
        $vendor = Vendor::create([
            'name' => 'Vendor',
            'owner_name' => 'Vendor Owner',
            'email' => 'vendor@example.com',
            'status' => 'active',
        ]);
        $owner = User::factory()->create(['vendor_id' => $vendor->id]);
        $owner->assignRole(Role::findOrCreate('Vendor Owner', 'web'));

        $response = $this->from(route('vendor.businesses.index'))->actingAs($owner)->post(route('vendor.businesses.store'), [
            'name' => 'My saved business name',
            'gstin' => 'INVALID',
            'invoice_start_number' => 1,
            'invoice_number_digits' => 6,
        ]);

        self::assertSame(302, $response->getStatusCode());
        self::assertSame(route('vendor.businesses.index'), $response->headers->get('Location'));
        $session = $response->baseResponse->getSession();
        $oldInput = $session->get('_old_input');
        self::assertSame('My saved business name', $oldInput['name'] ?? null);
        self::assertNotEmpty($session->get('errors'));
    }
}
