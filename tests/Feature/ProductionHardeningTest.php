<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Role;
use App\Models\Shop;
use App\Models\User;
use App\Models\VendorOrder;
use App\Models\VendorProfile;
use App\Services\ShipmentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ProductionHardeningTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        foreach ([
            ['Administrator', 'admin'],
            ['Customer', 'customer'],
            ['Vendor', 'vendor'],
            ['Delivery Personnel', 'delivery'],
        ] as [$name, $slug]) {
            Role::create(['name' => $name, 'slug' => $slug]);
        }
    }

    public function test_admin_cannot_reject_an_already_approved_vendor(): void
    {
        $admin = User::create([
            'name' => 'Platform Admin',
            'email' => 'admin-hardening@example.test',
            'password' => 'StrongPass123',
            'is_active' => true,
        ]);
        $admin->assignRole('admin');

        $seller = User::create([
            'name' => 'Approved Seller',
            'email' => 'approved-seller@example.test',
            'password' => 'StrongPass123',
            'is_active' => true,
        ]);
        $seller->assignRole('customer');
        $seller->assignRole('vendor');

        $profile = VendorProfile::create([
            'user_id' => $seller->id,
            'business_name' => 'Approved Store',
            'status' => 'approved',
        ]);
        $shop = Shop::create([
            'vendor_id' => $profile->id,
            'name' => 'Approved Store',
            'slug' => 'approved-store-hardening',
            'status' => 'active',
        ]);

        $this->actingAs($admin)
            ->post(route('admin.vendors.reject', $profile), ['rejection_reason' => 'No longer required'])
            ->assertStatus(422);

        $this->assertDatabaseHas('vendor_profiles', ['id' => $profile->id, 'status' => 'approved']);
        $this->assertDatabaseHas('shops', ['id' => $shop->id, 'status' => 'active']);
        $this->assertTrue($seller->fresh()->hasRole('vendor'));
    }

    public function test_admin_can_reject_a_pending_vendor_application(): void
    {
        $admin = User::create([
            'name' => 'Platform Admin',
            'email' => 'admin-pending@example.test',
            'password' => 'StrongPass123',
            'is_active' => true,
        ]);
        $admin->assignRole('admin');

        $seller = User::create([
            'name' => 'Pending Seller',
            'email' => 'pending-seller@example.test',
            'password' => 'StrongPass123',
            'is_active' => true,
        ]);
        $seller->assignRole('customer');
        $profile = VendorProfile::create([
            'user_id' => $seller->id,
            'business_name' => 'Pending Store',
            'status' => 'pending',
        ]);

        $this->actingAs($admin)
            ->post(route('admin.vendors.reject', $profile), ['rejection_reason' => 'Incomplete application'])
            ->assertRedirect();

        $this->assertDatabaseHas('vendor_profiles', [
            'id' => $profile->id,
            'status' => 'rejected',
            'rejection_reason' => 'Incomplete application',
        ]);
        $this->assertFalse($seller->fresh()->hasRole('vendor'));
    }

    public function test_inactive_delivery_person_cannot_be_assigned_through_admin_route(): void
    {
        $admin = User::create([
            'name' => 'Platform Admin',
            'email' => 'admin-delivery@example.test',
            'password' => 'StrongPass123',
            'is_active' => true,
        ]);
        $admin->assignRole('admin');

        $customer = User::create([
            'name' => 'Buyer',
            'email' => 'buyer-delivery@example.test',
            'password' => 'StrongPass123',
            'is_active' => true,
        ]);
        $customer->assignRole('customer');

        $seller = User::create([
            'name' => 'Seller',
            'email' => 'seller-delivery@example.test',
            'password' => 'StrongPass123',
            'is_active' => true,
        ]);
        $seller->assignRole('customer');
        $seller->assignRole('vendor');
        $profile = VendorProfile::create([
            'user_id' => $seller->id,
            'business_name' => 'Dispatch Store',
            'status' => 'approved',
        ]);
        $shop = Shop::create([
            'vendor_id' => $profile->id,
            'name' => 'Dispatch Store',
            'slug' => 'dispatch-store-hardening',
            'status' => 'active',
        ]);

        $delivery = User::create([
            'name' => 'Suspended Courier',
            'email' => 'inactive-courier@example.test',
            'password' => 'StrongPass123',
            'is_active' => false,
        ]);
        $delivery->assignRole('delivery');

        $order = Order::create([
            'customer_id' => $customer->id,
            'order_number' => 'KC-DELIVERY-HARDENING',
            'subtotal_kobo' => 100000,
            'delivery_fee_kobo' => 150000,
            'total_kobo' => 250000,
            'payment_status' => 'paid',
            'fulfilment_status' => 'processing',
            'shipping_name' => 'Buyer',
            'shipping_phone' => '08000000000',
            'shipping_address' => '1 Market Road',
            'shipping_city' => 'Aba',
            'shipping_state' => 'Abia',
            'shipping_country' => 'Nigeria',
        ]);
        $vendorOrder = VendorOrder::create([
            'order_id' => $order->id,
            'vendor_id' => $profile->id,
            'shop_id' => $shop->id,
            'vendor_order_number' => 'VOR-DELIVERY-HARDENING',
            'subtotal_kobo' => 100000,
            'delivery_fee_kobo' => 150000,
            'commission_rate' => 5,
            'commission_kobo' => 5000,
            'vendor_net_kobo' => 95000,
            'status' => 'ready_for_dispatch',
        ]);

        $this->actingAs($admin)
            ->post(route('admin.deliveries.assign', $vendorOrder), ['delivery_person_id' => $delivery->id])
            ->assertNotFound();

        $this->assertDatabaseCount('shipments', 0);
        $this->assertDatabaseCount('delivery_assignments', 0);
    }

    public function test_shipment_service_rejects_inactive_delivery_person_even_when_called_directly(): void
    {
        $customer = User::create([
            'name' => 'Buyer',
            'email' => 'buyer-service@example.test',
            'password' => 'StrongPass123',
            'is_active' => true,
        ]);
        $customer->assignRole('customer');

        $seller = User::create([
            'name' => 'Seller',
            'email' => 'seller-service@example.test',
            'password' => 'StrongPass123',
            'is_active' => true,
        ]);
        $seller->assignRole('customer');
        $seller->assignRole('vendor');
        $profile = VendorProfile::create([
            'user_id' => $seller->id,
            'business_name' => 'Service Store',
            'status' => 'approved',
        ]);
        $shop = Shop::create([
            'vendor_id' => $profile->id,
            'name' => 'Service Store',
            'slug' => 'service-store-hardening',
            'status' => 'active',
        ]);
        $admin = User::create([
            'name' => 'Admin',
            'email' => 'admin-service@example.test',
            'password' => 'StrongPass123',
            'is_active' => true,
        ]);
        $admin->assignRole('admin');
        $delivery = User::create([
            'name' => 'Inactive Courier',
            'email' => 'inactive-service@example.test',
            'password' => 'StrongPass123',
            'is_active' => false,
        ]);
        $delivery->assignRole('delivery');
        $order = Order::create([
            'customer_id' => $customer->id,
            'order_number' => 'KC-SERVICE-HARDENING',
            'subtotal_kobo' => 100000,
            'delivery_fee_kobo' => 150000,
            'total_kobo' => 250000,
            'payment_status' => 'paid',
            'fulfilment_status' => 'processing',
            'shipping_name' => 'Buyer',
            'shipping_phone' => '08000000000',
            'shipping_address' => '1 Market Road',
            'shipping_city' => 'Aba',
            'shipping_state' => 'Abia',
            'shipping_country' => 'Nigeria',
        ]);
        $vendorOrder = VendorOrder::create([
            'order_id' => $order->id,
            'vendor_id' => $profile->id,
            'shop_id' => $shop->id,
            'vendor_order_number' => 'VOR-SERVICE-HARDENING',
            'subtotal_kobo' => 100000,
            'delivery_fee_kobo' => 150000,
            'commission_rate' => 5,
            'commission_kobo' => 5000,
            'vendor_net_kobo' => 95000,
            'status' => 'ready_for_dispatch',
        ]);

        try {
            app(ShipmentService::class)->assign($vendorOrder, $delivery, $admin);
            $this->fail('An inactive delivery person should not be assignable.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('delivery_person_id', $exception->errors());
        }

        $this->assertDatabaseCount('shipments', 0);
    }
}
