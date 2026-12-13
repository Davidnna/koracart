<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\Role;
use App\Models\Shop;
use App\Models\User;
use App\Models\VendorOrder;
use App\Models\VendorProfile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VendorPortalViewsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        foreach ([['Customer', 'customer'], ['Vendor', 'vendor']] as [$name, $slug]) {
            Role::create(['name' => $name, 'slug' => $slug]);
        }
    }

    public function test_customer_can_open_vendor_application_pages(): void
    {
        $customer = User::create([
            'name' => 'Prospective Seller',
            'email' => 'prospective@example.test',
            'password' => 'StrongPass123',
            'is_active' => true,
        ]);
        $customer->assignRole('customer');

        $this->actingAs($customer)
            ->get(route('vendor.apply.form'))
            ->assertOk()
            ->assertSee('Start selling on KoraCart');

        $this->get(route('vendor.application'))
            ->assertOk()
            ->assertSee('No application submitted');
    }

    public function test_new_user_models_default_to_active(): void
    {
        $user = User::create([
            'name' => 'Default Active User',
            'email' => 'default-active@example.test',
            'password' => 'StrongPass123',
        ]);

        $this->assertTrue($user->is_active);
        $this->assertTrue($user->fresh()->is_active);
    }

    public function test_inactive_customer_cannot_open_vendor_application_pages(): void
    {
        $customer = User::create([
            'name' => 'Suspended Customer',
            'email' => 'suspended@example.test',
            'password' => 'StrongPass123',
            'is_active' => false,
        ]);
        $customer->assignRole('customer');

        $this->actingAs($customer)
            ->get(route('vendor.apply.form'))
            ->assertForbidden();
    }

    public function test_approved_vendor_can_open_all_seller_centre_pages(): void
    {
        $seller = User::create([
            'name' => 'Approved Seller',
            'email' => 'seller@example.test',
            'password' => 'StrongPass123',
            'is_active' => true,
        ]);
        $seller->assignRole('customer');
        $seller->assignRole('vendor');

        $profile = VendorProfile::create([
            'user_id' => $seller->id,
            'business_name' => 'Approved Seller Store',
            'status' => 'approved',
        ]);

        $shop = Shop::create([
            'vendor_id' => $profile->id,
            'name' => 'Approved Seller Store',
            'slug' => 'approved-seller-store',
            'status' => 'active',
        ]);

        $category = Category::create([
            'name' => 'Accessories',
            'slug' => 'accessories',
            'is_active' => true,
        ]);

        $product = Product::create([
            'shop_id' => $shop->id,
            'category_id' => $category->id,
            'name' => 'Test accessory',
            'slug' => 'test-accessory',
            'price_kobo' => 250000,
            'stock_quantity' => 12,
            'status' => 'active',
        ]);

        $customer = User::create([
            'name' => 'Marketplace Customer',
            'email' => 'buyer@example.test',
            'password' => 'StrongPass123',
            'is_active' => true,
        ]);
        $customer->assignRole('customer');

        $order = Order::create([
            'customer_id' => $customer->id,
            'order_number' => 'KC-VIEW-TEST',
            'subtotal_kobo' => 250000,
            'delivery_fee_kobo' => 150000,
            'total_kobo' => 400000,
            'payment_status' => 'paid',
            'fulfilment_status' => 'processing',
            'shipping_name' => 'Marketplace Customer',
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
            'vendor_order_number' => 'VOR-VIEW-TEST',
            'subtotal_kobo' => 250000,
            'delivery_fee_kobo' => 150000,
            'commission_rate' => 5,
            'commission_kobo' => 12500,
            'vendor_net_kobo' => 237500,
            'status' => 'paid',
        ]);

        $this->actingAs($seller);

        $this->get(route('vendor.dashboard'))->assertOk()->assertSee('Welcome, Approved Seller');
        $this->get(route('vendor.shop.edit'))->assertOk()->assertSee('Shop profile');
        $this->get(route('vendor.products.index'))->assertOk()->assertSee('Test accessory');
        $this->get(route('vendor.products.create'))->assertOk()->assertSee('Create product');
        $this->get(route('vendor.products.edit', $product))->assertOk()->assertSee('Edit product');
        $this->get(route('vendor.orders.index'))->assertOk()->assertSee('VOR-VIEW-TEST');
        $this->get(route('vendor.orders.show', $vendorOrder))->assertOk()->assertSee('Marketplace Customer');
        $this->get(route('vendor.finance.index'))->assertOk()->assertSee('Earnings & withdrawals');
    }
}
