<?php

namespace Tests\Feature;

use App\Models\Cart;
use App\Models\Category;
use App\Models\Product;
use App\Models\Role;
use App\Models\Shop;
use App\Models\User;
use App\Models\VendorProfile;
use App\Services\CheckoutService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MultiVendorCheckoutTest extends TestCase
{
    use RefreshDatabase;

    public function test_one_customer_checkout_is_split_into_vendor_orders(): void
    {
        foreach ([['Customer', 'customer'], ['Vendor', 'vendor']] as [$name, $slug]) {
            Role::create(['name' => $name, 'slug' => $slug]);
        }

        $customer = User::create(['name' => 'Customer One', 'email' => 'customer@example.test', 'password' => 'StrongPass123']);
        $customer->assignRole('customer');

        $category = Category::create(['name' => 'Electronics', 'slug' => 'electronics', 'is_active' => true]);
        $cart = Cart::create(['user_id' => $customer->id, 'status' => 'active']);

        foreach ([['Vendor A', 'vendor-a@example.test', 10000], ['Vendor B', 'vendor-b@example.test', 20000]] as [$business, $email, $price]) {
            $seller = User::create(['name' => $business, 'email' => $email, 'password' => 'StrongPass123']);
            $seller->assignRole('customer');
            $seller->assignRole('vendor');
            $profile = VendorProfile::create(['user_id' => $seller->id, 'business_name' => $business, 'status' => 'approved']);
            $shop = Shop::create(['vendor_id' => $profile->id, 'name' => $business.' Shop', 'slug' => strtolower(str_replace(' ', '-', $business)).'-shop', 'status' => 'active']);
            $product = Product::create(['shop_id' => $shop->id, 'category_id' => $category->id, 'name' => $business.' Product', 'slug' => strtolower(str_replace(' ', '-', $business)).'-product', 'price_kobo' => $price, 'stock_quantity' => 10, 'status' => 'active']);
            $cart->items()->create(['product_id' => $product->id, 'quantity' => 1]);
        }

        $order = app(CheckoutService::class)->createOrder($customer, [
            'recipient_name' => 'Customer One',
            'phone' => '08000000000',
            'address_line' => '1 Market Road',
            'city' => 'Aba',
            'state' => 'Abia',
            'country' => 'Nigeria',
        ]);

        $this->assertCount(2, $order->vendorOrders);
        $this->assertSame(30000, $order->subtotal_kobo);
        $this->assertSame(300000, $order->delivery_fee_kobo);
        $this->assertSame(330000, $order->total_kobo);
        $this->assertDatabaseCount('inventory_reservations', 2);
        $this->assertDatabaseCount('cart_items', 0);
    }
}
