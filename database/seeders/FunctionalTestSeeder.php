<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Creates disposable identities for the isolated GitHub Actions browser suite.
 * Never run this seeder against the production database.
 */
class FunctionalTestSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([
            ['name' => 'Customer', 'slug' => 'customer'],
            ['name' => 'Vendor', 'slug' => 'vendor'],
            ['name' => 'Administrator', 'slug' => 'admin'],
            ['name' => 'Delivery Personnel', 'slug' => 'delivery'],
        ] as $role) {
            Role::firstOrCreate(['slug' => $role['slug']], ['name' => $role['name']]);
        }

        $customer = User::updateOrCreate(['email' => 'qa.customer@koracart.test'], [
            'name' => 'KoraCart QA Customer',
            'phone' => '08000000001',
            'password' => 'CustomerTest123!',
            'is_active' => true,
        ]);
        $customer->assignRole('customer');

        $vendorApplicant = User::updateOrCreate(['email' => 'qa.vendor@koracart.test'], [
            'name' => 'KoraCart QA Vendor',
            'phone' => '08000000002',
            'password' => 'VendorTest123!',
            'is_active' => true,
        ]);
        $vendorApplicant->assignRole('customer');

        $deliveryPerson = User::updateOrCreate(['email' => 'qa.delivery@koracart.test'], [
            'name' => 'KoraCart QA Delivery Personnel',
            'phone' => '08000000003',
            'password' => 'DeliveryTest123!',
            'is_active' => true,
        ]);
        $deliveryPerson->assignRole('delivery');
    }
}
