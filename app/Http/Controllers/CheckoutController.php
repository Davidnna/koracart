<?php

namespace App\Http\Controllers;

use App\Models\Address;
use App\Models\Cart;
use App\Services\CheckoutService;
use App\Services\PaymentService;
use Illuminate\Http\Request;
use RuntimeException;

class CheckoutController extends Controller
{
    public function create(Request $request)
    {
        $cart = Cart::where('user_id', $request->user()->id)->with('items.product.shop')->first();
        if (!$cart || $cart->items->isEmpty()) {
            return redirect()->route('cart.index')->with('error', 'Your cart is empty.');
        }
        $addresses = Address::where('user_id', $request->user()->id)->latest()->get();
        return view('checkout.create', compact('cart', 'addresses'));
    }

    public function store(Request $request, CheckoutService $checkout, PaymentService $payments)
    {
        $data = $request->validate([
            'recipient_name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'max:30'],
            'address_line' => ['required', 'string', 'max:255'],
            'city' => ['required', 'string', 'max:100'],
            'state' => ['required', 'string', 'max:100'],
            'postal_code' => ['nullable', 'string', 'max:20'],
            'customer_note' => ['nullable', 'string', 'max:1000'],
            'save_address' => ['nullable', 'boolean'],
        ]);

        if ($request->boolean('save_address')) {
            Address::create([
                'user_id' => $request->user()->id,
                'recipient_name' => $data['recipient_name'],
                'phone' => $data['phone'],
                'address_line' => $data['address_line'],
                'city' => $data['city'],
                'state' => $data['state'],
                'postal_code' => $data['postal_code'] ?? null,
                'country' => 'Nigeria',
            ]);
        }

        $order = $checkout->createOrder($request->user(), $data, $data['customer_note'] ?? null);
        try {
            $payment = $payments->initiate($order);
            return redirect()->away($payment->authorization_url);
        } catch (RuntimeException $exception) {
            return redirect()->route('orders.show', $order)->with('error', 'Your order was created, but payment could not be started: '.$exception->getMessage());
        }
    }
}
