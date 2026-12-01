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
use Tests\TestCase;

class ShipmentEarningsTest extends TestCase
{
    use RefreshDatabase;

    public function test_vendor_earnings_are_released_only_after_delivery_confirmation(): void
    {
        foreach ([['Customer', 'customer'], ['Vendor', 'vendor'], ['Administrator', 'admin'], ['Delivery Personnel', 'delivery']] as [$name, $slug]) {
            Role::create(['name' => $name, 'slug' => $slug]);
        }
        config(['mail.default' => 'array']);

        $customer = User::create(['name' => 'Buyer', 'email' => 'buyer@example.test', 'password' => 'StrongPass123']);
        $customer->assignRole('customer');
        $seller = User::create(['name' => 'Seller', 'email' => 'seller@example.test', 'password' => 'StrongPass123']);
        $seller->assignRole('customer');
        $seller->assignRole('vendor');
        $vendor = VendorProfile::create(['user_id' => $seller->id, 'business_name' => 'Seller Shop', 'status' => 'approved']);
        $shop = Shop::create(['vendor_id' => $vendor->id, 'name' => 'Seller Shop', 'slug' => 'seller-shop', 'status' => 'active']);
        $admin = User::create(['name' => 'Admin', 'email' => 'admin@example.test', 'password' => 'StrongPass123']);
        $admin->assignRole('admin');
        $delivery = User::create(['name' => 'Courier', 'email' => 'courier@example.test', 'password' => 'StrongPass123']);
        $delivery->assignRole('delivery');

        $order = Order::create([
            'customer_id' => $customer->id,
            'order_number' => 'KC-SHIP-TEST',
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
            'vendor_id' => $vendor->id,
            'shop_id' => $shop->id,
            'vendor_order_number' => 'VOR-SHIP-TEST',
            'subtotal_kobo' => 100000,
            'delivery_fee_kobo' => 150000,
            'commission_rate' => 5,
            'commission_kobo' => 5000,
            'vendor_net_kobo' => 95000,
            'status' => 'ready_for_dispatch',
        ]);

        $service = app(ShipmentService::class);
        $shipment = $service->assign($vendorOrder, $delivery, $admin);
        $this->assertDatabaseCount('vendor_wallet_transactions', 0);

        $service->updateStatus($shipment, $delivery, 'picked_up');
        $service->updateStatus($shipment, $delivery, 'in_transit');
        $service->updateStatus($shipment, $delivery, 'out_for_delivery');
        $service->updateStatus($shipment, $delivery, 'delivered');

        $this->assertDatabaseHas('vendor_wallet_transactions', [
            'vendor_id' => $vendor->id,
            'reference' => 'SALE-VOR-SHIP-TEST',
            'amount_kobo' => 95000,
            'type' => 'credit',
        ]);
        $this->assertDatabaseHas('orders', ['id' => $order->id, 'fulfilment_status' => 'delivered']);
    }
}
