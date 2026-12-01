<?php

namespace Tests\Feature;

use App\Services\PaymentService;
use Tests\TestCase;

class PaystackWebhookSignatureTest extends TestCase
{
    public function test_modern_paystack_webhook_signature_is_verified_with_timestamp(): void
    {
        config(['services.paystack.webhook_secret' => 'whsec_test_signing_secret', 'services.paystack.webhook_secrets' => ['whsec_test_signing_secret']]);
        $body = '{"event":"ping"}';
        $timestamp = (string) time();
        $signature = hash_hmac('sha512', $timestamp.'.'.$body, 'whsec_test_signing_secret');

        $result = app(PaymentService::class)->verifyWebhook($body, 't='.$timestamp.',v1=key_test:'.$signature, null);

        $this->assertNull($result);
    }

    public function test_legacy_paystack_webhook_signature_remains_supported(): void
    {
        config(['services.paystack.webhook_secret' => null, 'services.paystack.webhook_secrets' => [], 'services.paystack.secret_key' => 'sk_test_legacy_secret']);
        $body = '{"event":"ping"}';
        $signature = hash_hmac('sha512', $body, 'sk_test_legacy_secret');

        $result = app(PaymentService::class)->verifyWebhook($body, null, $signature);

        $this->assertNull($result);
    }

    public function test_webhook_secret_rotation_accepts_any_active_signature(): void
    {
        config(['services.paystack.webhook_secrets' => ['whsec_old_secret', 'whsec_new_secret']]);
        $body = '{"event":"ping"}';
        $timestamp = (string) time();
        $signature = hash_hmac('sha512', $timestamp.'.'.$body, 'whsec_new_secret');

        $result = app(PaymentService::class)->verifyWebhook($body, 't='.$timestamp.',v1=old:'.str_repeat('a', 128).',v1=new:'.$signature, null);

        $this->assertNull($result);
    }

    public function test_invalid_webhook_signature_is_rejected(): void
    {
        config(['services.paystack.webhook_secret' => 'whsec_test_signing_secret', 'services.paystack.webhook_secrets' => ['whsec_test_signing_secret']]);

        $this->expectException(\RuntimeException::class);
        app(PaymentService::class)->verifyWebhook('{"event":"ping"}', 't='.time().',v1=key_test:invalid', null);
    }
}
