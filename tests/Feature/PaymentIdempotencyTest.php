<?php

namespace Tests\Feature;

use App\Models\InventoryReservation;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Role;
use App\Models\Shop;
use App\Models\User;
use App\Models\VendorOrder;
use App\Models\VendorProfile;
use App\Services\PaymentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PaymentIdempotencyTest extends TestCase
{
    use RefreshDatabase;

    public function test_repeated_successful_payment_attempts_do_not_deduct_stock_twice(): void
    {
        foreach ([['Customer', 'customer'], ['Vendor', 'vendor']] as [$name, $slug]) {
            Role::create(['name' => $name, 'slug' => $slug]);
        }
        config(['services.paystack.secret_key' => 'sk_test_example', 'services.paystack.payment_url' => 'https://api.paystack.co']);
        config(['mail.default' => 'array']);

        Http::fake(function ($request) {
            $reference = basename(parse_url($request->url(), PHP_URL_PATH));
            return Http::response([
                'status' => true,
                'data' => ['id' => 123456, 'reference' => $reference, 'status' => 'success', 'amount' => 100000, 'currency' => 'NGN', 'channel' => 'card', 'paid_at' => now()->toISOString()],
            ], 200);
        });

        $customer = User::create(['name' => 'Buyer', 'email' => 'buyer@example.test', 'password' => 'StrongPass123']);
        $customer->assignRole('customer');
        $seller = User::create(['name' => 'Seller', 'email' => 'seller@example.test', 'password' => 'StrongPass123']);
        $seller->assignRole('customer');
        $seller->assignRole('vendor');
        $vendor = VendorProfile::create(['user_id' => $seller->id, 'business_name' => 'Seller Shop', 'status' => 'approved']);
        $shop = Shop::create(['vendor_id' => $vendor->id, 'name' => 'Seller Shop', 'slug' => 'seller-shop', 'status' => 'active']);
        $product = Product::create(['shop_id' => $shop->id, 'name' => 'Test product', 'slug' => 'test-product', 'price_kobo' => 100000, 'stock_quantity' => 10, 'status' => 'active']);

        $order = Order::create([
            'customer_id' => $customer->id,
            'order_number' => 'KC-PAYMENT-TEST',
            'subtotal_kobo' => 100000,
            'delivery_fee_kobo' => 0,
            'total_kobo' => 100000,
            'payment_status' => 'pending',
            'fulfilment_status' => 'pending',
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
            'vendor_order_number' => 'VOR-PAYMENT-TEST',
            'subtotal_kobo' => 100000,
            'delivery_fee_kobo' => 0,
            'commission_rate' => 5,
            'commission_kobo' => 0,
            'vendor_net_kobo' => 0,
            'status' => 'pending_payment',
        ]);
        InventoryReservation::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'quantity' => 2,
            'status' => 'reserved',
            'expires_at' => now()->addMinutes(20),
        ]);
        $first = Payment::create(['order_id' => $order->id, 'reference' => 'REF-ONE', 'amount_kobo' => 100000, 'currency' => 'NGN', 'gateway' => 'paystack', 'status' => 'pending']);

        app(PaymentService::class)->verify($first->reference);

        $this->assertDatabaseHas('products', ['id' => $product->id, 'stock_quantity' => 8]);
        $this->assertDatabaseHas('orders', ['id' => $order->id, 'payment_status' => 'paid']);
        $this->assertDatabaseHas('vendor_orders', ['id' => $vendorOrder->id, 'status' => 'paid', 'commission_kobo' => 5000]);
        $this->assertDatabaseCount('vendor_wallet_transactions', 0);

        $second = Payment::create(['order_id' => $order->id, 'reference' => 'REF-TWO', 'amount_kobo' => 100000, 'currency' => 'NGN', 'gateway' => 'paystack', 'status' => 'pending']);
        app(PaymentService::class)->verify($second->reference);

        $this->assertDatabaseHas('payments', ['id' => $second->id, 'status' => 'duplicate_success']);
        $this->assertDatabaseHas('products', ['id' => $product->id, 'stock_quantity' => 8]);
    }
}
