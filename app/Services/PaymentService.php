<?php

namespace App\Services;

use App\Models\InventoryReservation;
use App\Models\Order;
use App\Models\Payment;
use App\Models\PaymentEvent;
use App\Jobs\ProcessPaystackPayment;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

class PaymentService
{
    public function __construct(private readonly NotificationService $notifications) {}

    public function initiate(Order $order): Payment
    {
        if ($order->payment_status === 'paid') {
            throw new RuntimeException('This order has already been paid.');
        }

        $secret = config('services.paystack.secret_key');
        if (!$secret) {
            throw new RuntimeException('Paystack is not configured. Add PAYSTACK_SECRET_KEY to the environment before accepting payments.');
        }

        $payment = Payment::create([
            'order_id' => $order->id,
            'reference' => 'KC'.now()->format('ymdHis').Str::upper(Str::random(8)),
            'amount_kobo' => $order->total_kobo,
            'currency' => 'NGN',
            'gateway' => 'paystack',
            'status' => 'initialising',
        ]);

        try {
            $response = Http::withToken($secret)->acceptJson()->timeout(20)->post(rtrim(config('services.paystack.payment_url'), '/').'/transaction/initialize', [
                'email' => $order->customer->email,
                'amount' => $payment->amount_kobo,
                'reference' => $payment->reference,
                'currency' => 'NGN',
                'callback_url' => route('payments.callback'),
                'metadata' => [
                    'order_id' => $order->id,
                    'order_number' => $order->order_number,
                    'customer_id' => $order->customer_id,
                ],
            ]);
        } catch (\Throwable $exception) {
            $payment->update(['status' => 'initialisation_failed', 'response_payload' => ['message' => 'Paystack connection failed.']]);
            throw new RuntimeException('KoraCart could not connect to Paystack. Please try again.', 0, $exception);
        }

        if (!$response->successful() || !$response->json('status') || !$response->json('data.authorization_url')) {
            $payment->update(['status' => 'initialisation_failed', 'response_payload' => ['message' => $response->json('message')]]);
            throw new RuntimeException($response->json('message') ?: 'Paystack could not initialise this payment. Please try again.');
        }

        $payment->update([
            'status' => 'pending',
            'authorization_url' => $response->json('data.authorization_url'),
            'response_payload' => ['reference' => $payment->reference, 'authorization_url' => $response->json('data.authorization_url'), 'status' => 'initialized'],
        ]);

        return $payment->fresh();
    }

    public function verify(string $reference): Payment
    {
        $payment = Payment::where('reference', $reference)->firstOrFail();
        if (in_array($payment->status, [
            'success',
            'late_success',
            'duplicate_success',
            'inventory_review',
            'amount_mismatch',
            'reference_mismatch',
        ], true)) {
            return $payment;
        }

        $secret = config('services.paystack.secret_key');
        if (!$secret) {
            throw new RuntimeException('Paystack verification is unavailable because the secret key is not configured.');
        }

        try {
            $response = Http::withToken($secret)->acceptJson()->timeout(20)
                ->get(rtrim(config('services.paystack.payment_url'), '/').'/transaction/verify/'.urlencode($reference));
        } catch (\Throwable $exception) {
            throw new RuntimeException('KoraCart could not reach Paystack to verify this payment. Please retry shortly.', 0, $exception);
        }

        if (!$response->successful() || !$response->json('status')) {
            throw new RuntimeException($response->json('message') ?: 'Unable to verify payment with Paystack.');
        }

        $data = $response->json('data', []);
        $gatewayReference = (string) ($data['reference'] ?? '');
        if ($gatewayReference === '' || !hash_equals($payment->reference, $gatewayReference)) {
            $payment->update([
                'status' => 'reference_mismatch',
                'response_payload' => [
                    'requested_reference' => $payment->reference,
                    'gateway_reference' => $gatewayReference ?: null,
                    'status' => $data['status'] ?? null,
                ],
            ]);
            $payment->order()->update(['payment_status' => 'review_required']);
            User::whereHas('roles', fn ($query) => $query->where('slug', 'admin'))->get()->each(
                fn ($admin) => $this->notifications->send(
                    $admin,
                    'payment_reference_mismatch',
                    'Payment reference mismatch',
                    'A Paystack verification returned a different transaction reference for '.$payment->reference.'. Manual review is required.',
                    ['payment_id' => $payment->id]
                )
            );

            return $payment->fresh();
        }

        if (($data['status'] ?? null) !== 'success') {
            $payment->update(['status' => 'failed', 'response_payload' => ['reference' => $reference, 'status' => $data['status'] ?? null, 'message' => $data['gateway_response'] ?? null]]);
            return $payment->fresh();
        }

        if ((int) ($data['amount'] ?? 0) !== (int) $payment->amount_kobo || ($data['currency'] ?? '') !== 'NGN') {
            $payment->update(['status' => 'amount_mismatch', 'response_payload' => ['reference' => $reference, 'amount' => $data['amount'] ?? null, 'currency' => $data['currency'] ?? null, 'status' => $data['status'] ?? null]]);
            $payment->order()->update(['payment_status' => 'review_required']);
            User::whereHas('roles', fn ($query) => $query->where('slug', 'admin'))->get()->each(fn ($admin) => $this->notifications->send($admin, 'payment_mismatch', 'Payment amount mismatch', 'A Paystack verification did not match the order amount for '.$reference.'.', ['payment_id' => $payment->id]));
            return $payment->fresh();
        }

        $safePayload = [
            'reference' => $reference,
            'transaction_id' => $data['id'] ?? null,
            'status' => $data['status'] ?? null,
            'amount' => $data['amount'] ?? null,
            'currency' => $data['currency'] ?? null,
            'channel' => $data['channel'] ?? null,
            'paid_at' => $data['paid_at'] ?? null,
            'gateway_response' => $data['gateway_response'] ?? null,
        ];
        return $this->settle($payment, $data, $safePayload);
    }

    public function verifyWebhook(string $rawBody, ?string $modernSignature, ?string $legacySignature): ?Payment
    {
        $signatureValid = false;

        if ($modernSignature) {
            $webhookSecrets = config('services.paystack.webhook_secrets', []);
            if (!$webhookSecrets) {
                $singleSecret = config('services.paystack.webhook_secret');
                $webhookSecrets = $singleSecret ? [$singleSecret] : [];
            }
            if (!$webhookSecrets) {
                throw new RuntimeException('Paystack webhook signing secret is not configured.');
            }

            $timestamp = null;
            $signatures = [];
            foreach (explode(',', $modernSignature) as $part) {
                [$key, $value] = array_pad(explode('=', trim($part), 2), 2, null);
                if ($key === 't') $timestamp = $value;
                if ($key === 'v1' && $value) $signatures[] = $value;
            }

            if (!$timestamp || !ctype_digit($timestamp) || abs(time() - (int) $timestamp) > 300) {
                throw new RuntimeException('The Paystack webhook timestamp is missing or outside the permitted time window.');
            }

            foreach ($webhookSecrets as $webhookSecret) {
                $expected = hash_hmac('sha512', $timestamp.'.'.$rawBody, $webhookSecret);
                foreach ($signatures as $entry) {
                    $parts = explode(':', $entry, 2);
                    $candidate = count($parts) === 2 ? $parts[1] : $parts[0];
                    if (preg_match('/^[0-9a-f]{128}$/D', $candidate) && hash_equals($expected, $candidate)) {
                        $signatureValid = true;
                        break 2;
                    }
                }
            }
        } elseif ($legacySignature) {
            $secret = config('services.paystack.secret_key');
            if (!$secret) throw new RuntimeException('Paystack secret key is not configured for legacy webhook verification.');
            $signatureValid = hash_equals(hash_hmac('sha512', $rawBody, $secret), $legacySignature);
        }

        if (!$signatureValid) {
            throw new RuntimeException('Invalid Paystack webhook signature.');
        }

        $payload = json_decode($rawBody, true) ?: [];
        $event = data_get($payload, 'event', 'unknown');
        $reference = data_get($payload, 'data.reference');

        if ($event === 'ping') return null;
        if (!$reference && !in_array($event, ['charge.success', 'charge.failed'], true)) return null;
        if (!$reference) throw new RuntimeException('The Paystack webhook payload does not contain a payment reference.');

        $payment = Payment::where('reference', $reference)->firstOrFail();
        $eventKey = hash('sha256', $rawBody);
        PaymentEvent::firstOrCreate(['event_key' => $eventKey], [
            'payment_id' => $payment->id,
            'event_type' => $event,
            'signature_valid' => true,
            'payload' => [
                'event' => $event,
                'reference' => $reference,
                'transaction_id' => data_get($payload, 'data.id'),
                'status' => data_get($payload, 'data.status'),
                'amount' => data_get($payload, 'data.amount'),
                'currency' => data_get($payload, 'data.currency'),
            ],
        ]);

        if (in_array($event, ['charge.success', 'charge.failed'], true)) {
            $pendingJob = ProcessPaystackPayment::dispatch($reference);
            if (config('queue.default') === 'sync') {
                // Render Free has no separate worker; acknowledge the webhook
                // before processing the payment verification job.
                $pendingJob->afterResponse();
            } else {
                // Local Docker uses the database queue and its queue worker.
                $pendingJob->afterCommit();
            }
        }

        return $payment->fresh();
    }

    private function settle(Payment $payment, array $gatewayData, array $fullPayload): Payment
    {
        return DB::transaction(function () use ($payment, $gatewayData, $fullPayload) {
            $lockedPayment = Payment::whereKey($payment->id)->lockForUpdate()->firstOrFail();
            if ($lockedPayment->status === 'success' || $lockedPayment->status === 'late_success') {
                return $lockedPayment;
            }

            $order = Order::whereKey($lockedPayment->order_id)->lockForUpdate()->firstOrFail();
            if ($order->payment_status === 'paid') {
                $lockedPayment->update([
                    'status' => 'duplicate_success',
                    'gateway_transaction_id' => (string) ($gatewayData['id'] ?? ''),
                    'response_payload' => $fullPayload,
                    'paid_at' => now(),
                ]);
                $message = 'An additional successful payment was detected for an order that is already paid. Support will review the transaction.';
                $this->notifications->send($order->customer_id, 'duplicate_payment_review', 'Additional payment received', $message, ['order_id' => $order->id, 'payment_id' => $lockedPayment->id]);
                User::whereHas('roles', fn ($query) => $query->where('slug', 'admin'))->get()->each(fn ($admin) => $this->notifications->send($admin, 'duplicate_payment_alert', 'Duplicate payment requires review', 'A second successful payment was detected for '.$order->order_number.'.', ['order_id' => $order->id, 'payment_id' => $lockedPayment->id]));
                return $lockedPayment->fresh();
            }
            $reservations = InventoryReservation::where('order_id', $order->id)->lockForUpdate()->get();
            $reservationExpired = $reservations->isEmpty() || $reservations->contains(fn ($r) => $r->status !== 'reserved' || $r->expires_at->isPast());

            $lockedPayment->update([
                'gateway_transaction_id' => (string) ($gatewayData['id'] ?? ''),
                'response_payload' => $fullPayload,
                'paid_at' => now(),
                'status' => $reservationExpired || in_array($order->fulfilment_status, ['expired', 'cancelled'], true) ? 'late_success' : 'success',
            ]);

            if ($lockedPayment->status === 'late_success') {
                $order->update(['payment_status' => 'review_required']);
                $message = 'Your payment was received after the order reservation expired. KoraCart support will review the transaction.';
                $this->notifications->send($order->customer_id, 'payment_review', 'Payment received; order under review', $message, ['order_id' => $order->id]);
                User::whereHas('roles', fn ($query) => $query->where('slug', 'admin'))->get()->each(fn ($admin) => $this->notifications->send($admin, 'late_payment_alert', 'Late payment requires review', 'A successful payment arrived after stock reservations expired for '.$order->order_number.'.', ['order_id' => $order->id, 'payment_id' => $lockedPayment->id]));
                return $lockedPayment->fresh();
            }

            $lockedProducts = [];
            foreach ($reservations as $reservation) {
                $product = Product::whereKey($reservation->product_id)->lockForUpdate()->firstOrFail();
                if ($product->stock_quantity < $reservation->quantity) {
                    $lockedPayment->update(['status' => 'inventory_review']);
                    $order->update(['payment_status' => 'review_required']);
                    $message = 'Payment was successful, but stock availability changed before fulfilment. Support will contact you.';
                    $this->notifications->send($order->customer_id, 'inventory_payment_review', 'Order requires support review', $message, ['order_id' => $order->id]);
                    User::whereHas('roles', fn ($query) => $query->where('slug', 'admin'))->get()->each(fn ($admin) => $this->notifications->send($admin, 'inventory_payment_alert', 'Paid order has an inventory conflict', 'Order '.$order->order_number.' requires manual inventory and payment review.', ['order_id' => $order->id, 'payment_id' => $lockedPayment->id]));
                    return $lockedPayment->fresh();
                }
                $lockedProducts[$reservation->id] = $product;
            }
            foreach ($reservations as $reservation) {
                $lockedProducts[$reservation->id]->decrement('stock_quantity', $reservation->quantity);
                $reservation->update(['status' => 'committed', 'committed_at' => now()]);
            }

            $order->update(['payment_status' => 'paid', 'fulfilment_status' => 'processing']);

            foreach ($order->vendorOrders as $vendorOrder) {
                $commission = (int) floor($vendorOrder->subtotal_kobo * ((float) $vendorOrder->commission_rate / 100));
                $vendorNet = $vendorOrder->subtotal_kobo - $commission;
                $vendorOrder->update([
                    'status' => 'paid',
                    'commission_kobo' => $commission,
                    'vendor_net_kobo' => $vendorNet,
                ]);
                $vendorOrder->commission()->firstOrCreate([], [
                    'vendor_id' => $vendorOrder->vendor_id,
                    'rate_snapshot' => $vendorOrder->commission_rate,
                    'commission_amount_kobo' => $commission,
                    'status' => 'earned',
                ]);
                $this->notifications->send($vendorOrder->vendor->user_id, 'new_order', 'New paid order', 'A new order is ready for processing.', ['vendor_order_id' => $vendorOrder->id]);
            }

            $this->notifications->send($order->customer_id, 'payment_success', 'Payment confirmed', 'Your payment was verified successfully. Your vendors are preparing your orders.', ['order_id' => $order->id]);

            return $lockedPayment->fresh();
        }, 3);
    }
}
