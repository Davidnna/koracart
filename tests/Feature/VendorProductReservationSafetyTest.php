<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\InventoryReservation;
use App\Models\Order;
use App\Models\Product;
use App\Models\Role;
use App\Models\Shop;
use App\Models\User;
use App\Models\VendorProfile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VendorProductReservationSafetyTest extends TestCase
{
    use RefreshDatabase;

    public function test_vendor_cannot_reduce_stock_below_active_unpaid_reservations(): void
    {
        Role::firstOrCreate(['slug' => 'vendor'], ['name' => 'Vendor']);
        Role::firstOrCreate(['slug' => 'customer'], ['name' => 'Customer']);

        $seller = User::create(['name' => 'Seller', 'email' => 'stock-seller@example.test', 'password' => 'StrongPass123']);
        $seller->assignRole('customer');
        $seller->assignRole('vendor');
        $vendor = VendorProfile::create(['user_id' => $seller->id, 'business_name' => 'Stock Seller', 'status' => 'approved']);
        $shop = Shop::create(['vendor_id' => $vendor->id, 'name' => 'Stock Shop', 'slug' => 'stock-shop', 'status' => 'active']);
        $category = Category::create(['name' => 'Accessories', 'slug' => 'stock-accessories', 'is_active' => true]);
        $product = Product::create([
            'shop_id' => $shop->id,
            'category_id' => $category->id,
            'name' => 'Reserved Product',
            'slug' => 'reserved-product',
            'price_kobo' => 100000,
            'stock_quantity' => 10,
            'status' => 'active',
        ]);

        $customer = User::create(['name' => 'Buyer', 'email' => 'stock-buyer@example.test', 'password' => 'StrongPass123']);
        $customer->assignRole('customer');
        $order = Order::create([
            'customer_id' => $customer->id,
            'order_number' => 'KC-STOCK-RESERVATION',
            'subtotal_kobo' => 400000,
            'delivery_fee_kobo' => 150000,
            'total_kobo' => 550000,
            'payment_status' => 'pending',
            'fulfilment_status' => 'pending',
            'shipping_name' => 'Buyer',
            'shipping_phone' => '08000000000',
            'shipping_address' => '1 Market Road',
            'shipping_city' => 'Aba',
            'shipping_state' => 'Abia',
            'shipping_country' => 'Nigeria',
        ]);
        InventoryReservation::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'quantity' => 4,
            'status' => 'reserved',
            'expires_at' => now()->addMinutes(15),
        ]);

        $this->actingAs($seller)
            ->put(route('vendor.products.update', $product), [
                'name' => $product->name,
                'category_id' => $category->id,
                'price_naira' => 1000,
                'stock_quantity' => 3,
            ])
            ->assertSessionHasErrors('stock_quantity');

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'stock_quantity' => 10,
        ]);
    }
}
