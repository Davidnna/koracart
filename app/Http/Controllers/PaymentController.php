<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Services\PaymentService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use RuntimeException;

class PaymentController extends Controller
{
    public function callback(Request $request, PaymentService $payments)
    {
        $reference = (string) $request->query('reference', $request->query('trxref', ''));
        if (!$reference) return redirect()->route('storefront.home')->with('error', 'No payment reference was supplied.');
        try {
            $payment = $payments->verify($reference);
            $order = Order::findOrFail($payment->order_id);
            if ($payment->status === 'success') return redirect()->route('orders.show', $order)->with('success', 'Payment confirmed. Your order is being processed.');
            if ($payment->status === 'late_success') return redirect()->route('orders.show', $order)->with('error', 'Payment was received after the stock reservation expired. Your transaction has been flagged for review.');
            if (in_array($payment->status, ['duplicate_success', 'inventory_review', 'amount_mismatch', 'reference_mismatch'], true)) return redirect()->route('orders.show', $order)->with('error', 'The payment has been flagged for manual review. Do not make another payment for this order.');
            return redirect()->route('orders.show', $order)->with('error', 'Payment was not confirmed. You may retry payment while the order reservation remains active.');
        } catch (RuntimeException $exception) {
            return redirect()->route('storefront.home')->with('error', $exception->getMessage());
        }
    }


    public function retry(Request $request, Order $order, PaymentService $payments)
    {
        abort_unless($order->customer_id === $request->user()->id, 403);
        abort_unless($order->payment_status === 'pending' && $order->fulfilment_status === 'pending', 422, 'This order is no longer eligible for payment retry.');
        abort_if($order->reservations()->where('status', 'reserved')->where('expires_at', '<=', now())->exists(), 422, 'The stock reservation has expired. Please place a new order.');
        try {
            $payment = $payments->initiate($order);
            return redirect()->away($payment->authorization_url);
        } catch (RuntimeException $exception) {
            return back()->with('error', 'Payment could not be restarted: '.$exception->getMessage());
        }
    }

    public function webhook(Request $request, PaymentService $payments): Response
    {
        try {
            $payments->verifyWebhook($request->getContent(), $request->header('Paystack-Signature'), $request->header('X-Paystack-Signature'));
            return response('OK', 200);
        } catch (RuntimeException $exception) {
            report($exception);
            return response('Invalid webhook', 401);
        }
    }
}
