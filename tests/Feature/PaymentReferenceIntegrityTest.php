<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Payment;
use App\Models\Role;
use App\Models\User;
use App\Services\PaymentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PaymentReferenceIntegrityTest extends TestCase
{
    use RefreshDatabase;

    public function test_successful_gateway_response_with_a_different_reference_is_flagged_for_review(): void
    {
        Role::create(['name' => 'Customer', 'slug' => 'customer']);
        Role::create(['name' => 'Administrator', 'slug' => 'admin']);
        config([
            'services.paystack.secret_key' => 'sk_test_example',
            'services.paystack.payment_url' => 'https://api.paystack.co',
            'mail.delivery_enabled' => false,
            'mail.default' => 'array',
        ]);

        $customer = User::create([
            'name' => 'Payment Buyer',
            'email' => 'payment-buyer@example.test',
            'password' => 'StrongPass123',
            'is_active' => true,
        ]);
        $customer->assignRole('customer');
        $admin = User::create([
            'name' => 'Payment Admin',
            'email' => 'payment-admin@example.test',
            'password' => 'StrongPass123',
            'is_active' => true,
        ]);
        $admin->assignRole('admin');

        $order = Order::create([
            'customer_id' => $customer->id,
            'order_number' => 'KC-REFERENCE-MISMATCH',
            'subtotal_kobo' => 100000,
            'delivery_fee_kobo' => 150000,
            'total_kobo' => 250000,
            'payment_status' => 'pending',
            'fulfilment_status' => 'pending',
            'shipping_name' => 'Payment Buyer',
            'shipping_phone' => '08000000000',
            'shipping_address' => '1 Market Road',
            'shipping_city' => 'Aba',
            'shipping_state' => 'Abia',
            'shipping_country' => 'Nigeria',
        ]);
        $payment = Payment::create([
            'order_id' => $order->id,
            'reference' => 'KC-EXPECTED-REFERENCE',
            'amount_kobo' => 250000,
            'currency' => 'NGN',
            'gateway' => 'paystack',
            'status' => 'pending',
        ]);

        Http::fake([
            'api.paystack.co/transaction/verify/*' => Http::response([
                'status' => true,
                'data' => [
                    'id' => 123456789,
                    'reference' => 'KC-DIFFERENT-REFERENCE',
                    'status' => 'success',
                    'amount' => 250000,
                    'currency' => 'NGN',
                ],
            ], 200),
        ]);

        $result = app(PaymentService::class)->verify($payment->reference);
        $this->assertSame('reference_mismatch', $result->status);

        $this->assertDatabaseHas('payments', [
            'id' => $payment->id,
            'status' => 'reference_mismatch',
        ]);
        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'payment_status' => 'review_required',
        ]);
        $this->assertDatabaseHas('notifications', [
            'user_id' => $admin->id,
            'type' => 'payment_reference_mismatch',
        ]);
    }
}
