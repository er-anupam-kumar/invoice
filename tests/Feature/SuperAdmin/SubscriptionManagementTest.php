<?php

namespace Tests\Feature\SuperAdmin;

use App\Models\Business;
use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Models\Vendor;
use App\Models\VendorSubscription;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class SubscriptionManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_super_admin_can_create_plans_and_replace_a_vendor_subscription(): void
    {
        $this->travelTo('2026-12-06 12:00:00');
        $admin = User::factory()->create();
        $admin->assignRole(Role::findOrCreate('Super Admin', 'web'));
        $vendor = Vendor::create([
            'name' => 'Vendor',
            'owner_name' => 'Owner',
            'email' => 'owner@example.com',
            'status' => 'active',
        ]);
        $this->actingAs($admin);

        $this->post(route('super.subscription-plans.store'), [
            'name' => 'Growth',
            'code' => 'growth',
            'monthly_price' => 999,
            'yearly_price' => 9990,
            'max_businesses' => 3,
            'max_staff' => 10,
            'features' => "GST invoices\nInventory",
        ])->assertRedirect(route('super.subscriptions.index'));

        $plan = SubscriptionPlan::where('code', 'growth')->firstOrFail();
        $this->assertSame(['GST invoices', 'Inventory'], $plan->features);

        $this->post(route('super.subscriptions.assign'), [
            'vendor_id' => $vendor->id,
            'subscription_plan_id' => $plan->id,
            'status' => 'trialing',
            'starts_at' => '2026-12-01',
            'ends_at' => '2026-12-31',
            'notes' => 'Initial trial',
        ])->assertRedirect(route('super.subscriptions.index'));

        $firstSubscription = VendorSubscription::where('vendor_id', $vendor->id)->firstOrFail();
        $this->assertDatabaseHas('vendor_subscriptions', [
            'id' => $firstSubscription->id,
            'status' => 'trialing',
        ]);
        $this->assertSame('2026-12-31', $firstSubscription->trial_ends_at->toDateString());

        $this->post(route('super.subscriptions.assign'), [
            'vendor_id' => $vendor->id,
            'subscription_plan_id' => $plan->id,
            'status' => 'active',
            'starts_at' => '2026-12-06',
            'ends_at' => null,
        ])->assertRedirect(route('super.subscriptions.index'));

        $this->assertDatabaseHas('vendor_subscriptions', [
            'id' => $firstSubscription->id,
            'status' => 'cancelled',
        ]);
        $this->assertDatabaseHas('vendor_subscriptions', [
            'vendor_id' => $vendor->id,
            'status' => 'active',
            'canceled_at' => null,
        ]);
        $activeSubscription = VendorSubscription::where('vendor_id', $vendor->id)
            ->where('status', 'active')
            ->firstOrFail();
        $this->assertSame('2026-12-06', $activeSubscription->starts_at->toDateString());

        $owner = User::factory()->create(['vendor_id' => $vendor->id]);
        $owner->assignRole(Role::findOrCreate('Vendor Owner', 'web'));
        $this->actingAs($owner)
            ->get(route('vendor.subscription.index'))
            ->assertOk()
            ->assertSee('Growth')
            ->assertSee('₹ 999.00');
    }

    public function test_active_plan_limits_business_and_staff_creation(): void
    {
        $this->travelTo('2026-12-06 12:00:00');
        $vendor = Vendor::create([
            'name' => 'Vendor',
            'owner_name' => 'Owner',
            'email' => 'owner@example.com',
            'status' => 'active',
        ]);
        $plan = SubscriptionPlan::create([
            'name' => 'Starter',
            'code' => 'starter',
            'monthly_price' => 100,
            'max_businesses' => 1,
            'max_staff' => 1,
            'is_active' => true,
        ]);
        VendorSubscription::create([
            'vendor_id' => $vendor->id,
            'subscription_plan_id' => $plan->id,
            'status' => 'active',
            'starts_at' => '2026-12-01',
        ]);
        $owner = User::factory()->create(['vendor_id' => $vendor->id]);
        $owner->assignRole(Role::findOrCreate('Vendor Owner', 'web'));
        $this->actingAs($owner);

        $businessData = [
            'name' => 'First Business',
            'invoice_start_number' => 1,
            'invoice_number_digits' => 6,
        ];
        $this->post(route('vendor.businesses.store'), $businessData)
            ->assertRedirect(route('vendor.businesses.index'));
        $business = Business::where('vendor_id', $vendor->id)->firstOrFail();

        $this->get(route('business.invoices.index'))->assertOk();

        $this->from(route('vendor.businesses.index'))
            ->post(route('vendor.businesses.store'), array_merge($businessData, ['name' => 'Second Business']))
            ->assertRedirect(route('vendor.businesses.index'))
            ->assertSessionHasErrors(['subscription' => 'Your current plan allows up to 1 active businesses.']);

        Role::findOrCreate('Accountant', 'web');
        $staffData = [
            'name' => 'First Staff',
            'email' => 'first-staff@example.com',
            'role' => 'Accountant',
            'business_ids' => [$business->id],
        ];
        $this->post(route('vendor.staff.store'), $staffData)->assertRedirect();

        $this->from(route('vendor.staff.index'))
            ->post(route('vendor.staff.store'), array_merge($staffData, [
                'name' => 'Second Staff',
                'email' => 'second-staff@example.com',
            ]))
            ->assertRedirect(route('vendor.staff.index'))
            ->assertSessionHasErrors(['subscription' => 'Your current plan allows up to 1 active staff accounts.']);
    }

    public function test_vendor_onboarding_creates_an_initial_business(): void
    {
        Role::findOrCreate('Vendor Owner', 'web');
        $admin = User::factory()->create();
        $admin->assignRole(Role::findOrCreate('Super Admin', 'web'));

        $this->actingAs($admin)
            ->post(route('super.vendors.store'), [
                'name' => 'Vendor',
                'owner_name' => 'Business Owner',
                'email' => 'owner@example.com',
                'status' => 'active',
                'business_name' => 'Retail Business',
                'business_legal_name' => 'Retail Business Pvt Ltd',
                'business_gstin' => '10ABCDE1234F1Z5',
                'business_state' => 'Bihar',
                'business_state_code' => '10',
                'business_address' => 'Patna, Bihar',
            ])
            ->assertRedirect(route('super.vendors.index'));

        $vendor = Vendor::where('email', 'owner@example.com')->firstOrFail();
        $this->assertDatabaseHas('businesses', [
            'vendor_id' => $vendor->id,
            'name' => 'Retail Business',
            'legal_name' => 'Retail Business Pvt Ltd',
            'gstin' => '10ABCDE1234F1Z5',
            'state_code' => '10',
            'address' => 'Patna, Bihar',
        ]);
        $this->assertDatabaseHas('users', [
            'vendor_id' => $vendor->id,
            'email' => 'owner@example.com',
        ]);
    }

    public function test_expired_subscription_redirects_vendor_from_business_work_to_subscription_page(): void
    {
        $this->travelTo('2026-12-06 12:00:00');
        $owner = $this->createVendorOwnerWithSubscription('active', '2026-12-05');

        $this->actingAs($owner)
            ->get(route('business.invoices.index'))
            ->assertRedirect(route('vendor.subscription.index'))
            ->assertSessionHas('error', 'Your subscription has expired or is inactive. Please contact the platform administrator to restore access.');

        $this->get(route('vendor.subscription.index'))
            ->assertOk()
            ->assertSee('There is no current active subscription assigned to your vendor account.');
    }

    public function test_past_due_subscription_redirects_vendor_from_vendor_management(): void
    {
        $this->travelTo('2026-12-06 12:00:00');
        $owner = $this->createVendorOwnerWithSubscription('past_due', '2026-12-31');

        $this->actingAs($owner)
            ->get(route('vendor.staff.index'))
            ->assertRedirect(route('vendor.subscription.index'))
            ->assertSessionHas('error', 'Your subscription has expired or is inactive. Please contact the platform administrator to restore access.');
    }

    public function test_inactive_plan_redirects_vendor_from_business_work(): void
    {
        $this->travelTo('2026-12-06 12:00:00');
        $owner = $this->createVendorOwnerWithSubscription('active', null, false);

        $this->actingAs($owner)
            ->get(route('business.invoices.index'))
            ->assertRedirect(route('vendor.subscription.index'))
            ->assertSessionHas('error', 'Your subscription has expired or is inactive. Please contact the platform administrator to restore access.');
    }

    public function test_vendor_without_subscription_history_keeps_existing_access(): void
    {
        $vendor = Vendor::create([
            'name' => 'Vendor',
            'owner_name' => 'Owner',
            'email' => 'owner@example.com',
            'status' => 'active',
        ]);
        $owner = User::factory()->create(['vendor_id' => $vendor->id]);
        $owner->assignRole(Role::findOrCreate('Vendor Owner', 'web'));

        $this->actingAs($owner)
            ->get(route('vendor.businesses.index'))
            ->assertOk();
    }

    private function createVendorOwnerWithSubscription(string $status, ?string $endsAt, bool $planIsActive = true): User
    {
        $vendor = Vendor::create([
            'name' => 'Vendor',
            'owner_name' => 'Owner',
            'email' => 'owner@example.com',
            'status' => 'active',
        ]);
        $plan = SubscriptionPlan::create([
            'name' => 'Starter',
            'code' => 'starter',
            'monthly_price' => 100,
            'is_active' => $planIsActive,
        ]);
        VendorSubscription::create([
            'vendor_id' => $vendor->id,
            'subscription_plan_id' => $plan->id,
            'status' => $status,
            'starts_at' => '2026-12-01',
            'ends_at' => $endsAt,
        ]);
        $owner = User::factory()->create(['vendor_id' => $vendor->id]);
        $owner->assignRole(Role::findOrCreate('Vendor Owner', 'web'));

        return $owner;
    }
}
