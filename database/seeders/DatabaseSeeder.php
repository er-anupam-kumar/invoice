<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Vendor;
use App\Models\Business;
use App\Models\Customer;
use App\Models\Product;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        $permissions = [
            'View dashboard',
            'Manage business profile',
            'Manage staff',
            'Manage customers',
            'Manage suppliers',
            'Manage products',
            'Manage inventory',
            'Create invoices',
            'Edit invoices',
            'Delete invoices',
            'Cancel invoices',
            'Create quotations',
            'Manage purchases',
            'Manage payments',
            'Manage expenses',
            'View reports',
            'Export reports',
            'Manage business settings',
        ];

        foreach ($permissions as $permission) {
            Permission::findOrCreate($permission, 'web');
        }

        $superRole = Role::findOrCreate('Super Admin', 'web');
        $superRole->givePermissionTo(Permission::where('guard_name', 'web')->get());
        $ownerRole = Role::findOrCreate('Vendor Owner', 'web');
        $ownerRole->givePermissionTo(Permission::where('guard_name', 'web')->get());

        foreach ([
            'Business Manager',
            'Accountant',
            'Sales Executive',
            'Inventory Manager',
            'Custom Staff Role',
        ] as $roleName) {
            Role::findOrCreate($roleName, 'web');
        }

        $super = User::updateOrCreate(
            ['email' => 'admin@example.com'],
            [
                'name' => 'Platform Super Admin',
                'password' => Hash::make('Admin@123456'),
                'is_active' => true,
                'must_change_password' => false,
            ],
        );
        $super->assignRole($superRole);

        $vendor = Vendor::updateOrCreate(
            ['email' => 'vendor@example.com'],
            [
                'name' => 'Demo Vendor',
                'owner_name' => 'Demo Owner',
                'mobile' => '9999999999',
                'address' => 'Demo Address',
                'status' => 'active',
            ],
        );

        $owner = User::updateOrCreate(
            ['email' => 'owner@example.com'],
            [
                'vendor_id' => $vendor->id,
                'name' => 'Demo Vendor Owner',
                'password' => Hash::make('Owner@123456'),
                'is_active' => true,
                'must_change_password' => false,
            ],
        );
        $owner->assignRole($ownerRole);

        $business = Business::updateOrCreate(
            ['vendor_id' => $vendor->id, 'name' => 'Demo Retail Business'],
            [
                'legal_name' => 'Demo Retail Business LLP',
                'business_type' => 'Retail',
                'gst_registration_type' => 'Regular',
                'gstin' => '27ABCDE1234F1Z5',
                'pan' => 'ABCDE1234F',
                'email' => 'business@example.com',
                'phone' => '9999999999',
                'address' => '123 Demo Road',
                'state' => 'Maharashtra',
                'state_code' => '27',
                'pin_code' => '400001',
                'invoice_prefix' => 'INV',
                'invoice_start_number' => 1,
                'invoice_number_digits' => 6,
                'financial_year_format' => 'Y-Y',
                'is_active' => true,
            ],
        );

        $owner->businesses()->syncWithoutDetaching([$business->id]);

        $staff = User::updateOrCreate(
            ['email' => 'staff@example.com'],
            [
                'vendor_id' => $vendor->id,
                'name' => 'Demo Accountant',
                'password' => Hash::make('Staff@123456'),
                'is_active' => true,
                'must_change_password' => false,
            ],
        );
        $staff->assignRole('Accountant');
        $staff->businesses()->syncWithoutDetaching([$business->id]);

        $customer = Customer::firstOrCreate(
            ['business_id' => $business->id, 'name' => 'Demo Customer'],
            [
                'vendor_id' => $vendor->id,
                'business_name' => 'Demo Customer Pvt Ltd',
                'gstin' => '27FGHIJ5678K1Z2',
                'phone' => '8888888888',
                'billing_address' => '456 Customer Street',
                'state' => 'Maharashtra',
                'state_code' => '27',
            ],
        );

        Product::firstOrCreate(
            ['business_id' => $business->id, 'sku' => 'DEMO-001'],
            [
                'vendor_id' => $vendor->id,
                'name' => 'Demo Product',
                'hsn_sac' => '8471',
                'type' => 'product',
                'unit' => 'pcs',
                'purchase_price' => 800,
                'selling_price' => 1000,
                'gst_rate' => 18,
                'opening_stock' => 100,
                'current_stock' => 100,
                'minimum_stock' => 10,
            ],
        );
    }
}
