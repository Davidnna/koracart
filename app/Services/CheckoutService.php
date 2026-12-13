<?php

namespace App\Services;

use App\Models\Cart;
use App\Models\InventoryReservation;
use App\Models\Order;
use App\Models\Product;
use App\Models\Setting;
use App\Models\User;
use App\Models\VendorOrder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CheckoutService
{
    public function createOrder(User $customer, array $address, ?string $note = null): Order
    {
        return DB::transaction(function () use ($customer, $address, $note) {
            $cart = Cart::where('user_id', $customer->id)->where('status', 'active')
                ->with('items.product.shop.vendor')->lockForUpdate()->first();

            if (!$cart || $cart->items->isEmpty()) {
                throw ValidationException::withMessages(['cart' => 'Your shopping cart is empty.']);
            }

            $groups = [];
            $subtotal = 0;
            $deliveryTotal = 0;
            $reservationMinutes = (int) config('services.marketplace.reservation_minutes', 20);
            $deliveryFee = (int) config('services.marketplace.delivery_fee_kobo', 150000);
            $commissionRate = (float) Setting::valueFor('platform_commission_rate', config('services.marketplace.commission_rate', 5));

            foreach ($cart->items as $cartItem) {
                $product = Product::with('shop.vendor')->lockForUpdate()->find($cartItem->product_id);
                if (!$product || $product->status !== 'active' || $product->shop?->status !== 'active' || $product->shop?->vendor?->status !== 'approved' || !$product->shop?->vendor?->user?->is_active) {
                    throw ValidationException::withMessages(['cart' => 'One or more products are no longer available. Please review your cart.']);
                }

                $reserved = (int) InventoryReservation::where('product_id', $product->id)
                    ->where('status', 'reserved')->where('expires_at', '>', now())->sum('quantity');
                $available = max(0, $product->stock_quantity - $reserved);
                if ($cartItem->quantity > $available) {
                    throw ValidationException::withMessages(['cart' => "Insufficient stock for {$product->name}. Available quantity: {$available}."]);
                }

                $vendorId = $product->shop->vendor_id;
                $lineTotal = $product->price_kobo * $cartItem->quantity;
                $groups[$vendorId]['vendor'] = $product->shop->vendor;
                $groups[$vendorId]['shop'] = $product->shop;
                $groups[$vendorId]['items'][] = [
                    'product' => $product,
                    'quantity' => $cartItem->quantity,
                    'line_total' => $lineTotal,
                ];
                $groups[$vendorId]['subtotal'] = ($groups[$vendorId]['subtotal'] ?? 0) + $lineTotal;
                $subtotal += $lineTotal;
            }

            $deliveryTotal = count($groups) * $deliveryFee;
            $order = Order::create([
                'customer_id' => $customer->id,
                'order_number' => 'KC-'.now()->format('ymd').'-'.Str::upper(Str::random(7)),
                'subtotal_kobo' => $subtotal,
                'delivery_fee_kobo' => $deliveryTotal,
                'total_kobo' => $subtotal + $deliveryTotal,
                'currency' => 'NGN',
                'payment_status' => 'pending',
                'fulfilment_status' => 'pending',
                'shipping_name' => $address['recipient_name'],
                'shipping_phone' => $address['phone'],
                'shipping_address' => $address['address_line'],
                'shipping_city' => $address['city'],
                'shipping_state' => $address['state'],
                'shipping_postal_code' => $address['postal_code'] ?? null,
                'shipping_country' => $address['country'] ?? 'Nigeria',
                'customer_note' => $note,
            ]);

            foreach ($groups as $vendorId => $group) {
                $vendorOrder = VendorOrder::create([
                    'order_id' => $order->id,
                    'vendor_id' => $vendorId,
                    'shop_id' => $group['shop']->id,
                    'vendor_order_number' => 'VOR-'.now()->format('ymd').'-'.Str::upper(Str::random(7)),
                    'subtotal_kobo' => $group['subtotal'],
                    'delivery_fee_kobo' => $deliveryFee,
                    'commission_rate' => $commissionRate,
                    'commission_kobo' => 0,
                    'vendor_net_kobo' => 0,
                    'status' => 'pending_payment',
                ]);

                foreach ($group['items'] as $entry) {
                    $product = $entry['product'];
                    $vendorOrder->items()->create([
                        'product_id' => $product->id,
                        'product_name_snapshot' => $product->name,
                        'sku_snapshot' => $product->sku,
                        'unit_price_kobo' => $product->price_kobo,
                        'quantity' => $entry['quantity'],
                        'line_total_kobo' => $entry['line_total'],
                        'product_snapshot' => [
                            'name' => $product->name,
                            'sku' => $product->sku,
                            'price_kobo' => $product->price_kobo,
                            'shop_name' => $group['shop']->name,
                        ],
                    ]);

                    InventoryReservation::create([
                        'order_id' => $order->id,
                        'product_id' => $product->id,
                        'quantity' => $entry['quantity'],
                        'status' => 'reserved',
                        'expires_at' => now()->addMinutes($reservationMinutes),
                    ]);
                }
            }

            $cart->items()->delete();

            return $order->load('vendorOrders.items');
        }, 3);
    }
}
