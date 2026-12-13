<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use App\Models\VendorProfile;
use App\Models\Shop;
use App\Models\Product;
use App\Models\Order;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MarketplaceAccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        foreach ([['Customer', 'customer'], ['Vendor', 'vendor'], ['Administrator', 'admin'], ['Delivery Personnel', 'delivery']] as [$name, $slug]) {
            Role::create(['name' => $name, 'slug' => $slug]);
        }
    }

    public function test_storefront_homepage_is_available_to_visitors(): void
    {
        $this->get(route('storefront.home'))->assertOk()->assertSee('KoraCart');
    }

    public function test_customer_registration_creates_a_customer_role(): void
    {
        $response = $this->post(route('register.store'), [
            'name' => 'Ada Buyer',
            'email' => 'ada@example.test',
            'phone' => '08012345678',
            'password' => 'StrongPass123',
            'password_confirmation' => 'StrongPass123',
        ]);

        $response->assertRedirect(route('storefront.home'));
        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', ['email' => 'ada@example.test']);
        $this->assertTrue(auth()->user()->hasRole('customer'));
    }

    public function test_customer_cannot_access_administrator_dashboard(): void
    {
        $customer = User::create(['name' => 'Buyer', 'email' => 'buyer@example.test', 'password' => 'StrongPass123', 'is_active' => true]);
        $customer->assignRole('customer');

        $this->actingAs($customer)->get(route('admin.dashboard'))->assertForbidden();
    }


    public function test_vendor_cannot_edit_another_vendors_product(): void
    {
        $vendorA = User::create(['name' => 'Vendor A', 'email' => 'vendor-a@example.test', 'password' => 'StrongPass123', 'is_active' => true]);
        $vendorA->assignRole('vendor');
        $profileA = VendorProfile::create(['user_id' => $vendorA->id, 'business_name' => 'Vendor A', 'status' => 'approved']);
        Shop::create(['vendor_id' => $profileA->id, 'name' => 'Shop A', 'slug' => 'shop-a', 'status' => 'active']);

        $vendorB = User::create(['name' => 'Vendor B', 'email' => 'vendor-b@example.test', 'password' => 'StrongPass123', 'is_active' => true]);
        $vendorB->assignRole('vendor');
        $profileB = VendorProfile::create(['user_id' => $vendorB->id, 'business_name' => 'Vendor B', 'status' => 'approved']);
        $shopB = Shop::create(['vendor_id' => $profileB->id, 'name' => 'Shop B', 'slug' => 'shop-b', 'status' => 'active']);
        $product = Product::create(['shop_id' => $shopB->id, 'name' => 'Private product', 'slug' => 'private-product', 'price_kobo' => 10000, 'stock_quantity' => 3, 'status' => 'active']);

        $this->actingAs($vendorA)->get(route('vendor.products.edit', $product))->assertForbidden();
    }

    public function test_customer_cannot_view_another_customers_order(): void
    {
        $owner = User::create(['name' => 'Order Owner', 'email' => 'owner@example.test', 'password' => 'StrongPass123', 'is_active' => true]);
        $owner->assignRole('customer');
        $other = User::create(['name' => 'Other Buyer', 'email' => 'other@example.test', 'password' => 'StrongPass123', 'is_active' => true]);
        $other->assignRole('customer');
        $order = Order::create([
            'customer_id' => $owner->id,
            'order_number' => 'KC-TEST-PRIVATE',
            'subtotal_kobo' => 10000,
            'delivery_fee_kobo' => 150000,
            'total_kobo' => 160000,
            'payment_status' => 'paid',
            'fulfilment_status' => 'processing',
            'shipping_name' => 'Order Owner',
            'shipping_phone' => '08000000000',
            'shipping_address' => '1 Market Road',
            'shipping_city' => 'Aba',
            'shipping_state' => 'Abia',
            'shipping_country' => 'Nigeria',
        ]);

        $this->actingAs($other)->get(route('orders.show', $order))->assertForbidden();
    }

    public function test_guest_is_redirected_from_vendor_dashboard(): void
    {
        $this->get(route('vendor.dashboard'))->assertRedirect(route('login'));
    }
}
