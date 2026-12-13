<?php

namespace Tests\Feature;

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class GoogleAppsScriptMailTransportTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'mail.from.address' => 'kora.cart.ng@gmail.com',
            'mail.from.name' => 'KoraCart',
            'mail.mailers.google_apps_script' => [
                'transport' => 'google_apps_script',
                'endpoint' => 'https://script.google.com/macros/s/test-deployment/exec',
                'secret' => 'test-relay-secret-with-at-least-32-characters',
                'from_name' => 'KoraCart',
            ],
        ]);
    }

    public function test_mail_is_sent_to_the_https_relay_with_a_signed_payload(): void
    {
        Http::fake([
            'script.google.com/macros/s/test-deployment/exec' => Http::response('', 302, [
                'Location' => 'https://script.googleusercontent.com/macros/echo?user_content_key=test-key',
            ]),
            'script.googleusercontent.com/macros/echo*' => Http::response(['success' => true], 200),
        ]);

        Mail::mailer('google_apps_script')->raw('Your order has been received.', function ($mail): void {
            $mail->to('buyer@example.test')->subject('KoraCart order confirmation');
        });

        Http::assertSent(function (Request $request): bool {
            if ($request->method() !== 'POST') {
                return false;
            }
            $body = $request->data();
            $this->assertSame('script.google.com', parse_url($request->url(), PHP_URL_HOST));
            $this->assertSame(
                hash_hmac('sha256', $body['timestamp'].'.'.$body['nonce'].'.'.$body['payload'], 'test-relay-secret-with-at-least-32-characters'),
                $body['signature']
            );

            $mail = json_decode(base64_decode($body['payload']), true, 512, JSON_THROW_ON_ERROR);
            $this->assertSame(['buyer@example.test'], $mail['to']);
            $this->assertSame('KoraCart order confirmation', $mail['subject']);
            $this->assertSame('Your order has been received.', $mail['text']);

            return true;
        });

        Http::assertSent(fn (Request $request): bool =>
            $request->method() === 'GET'
            && parse_url($request->url(), PHP_URL_HOST) === 'script.googleusercontent.com'
        );
    }

    public function test_insecure_http_relay_endpoint_is_rejected_before_transmission(): void
    {
        config(['mail.mailers.google_apps_script.endpoint' => 'http://script.google.com/macros/s/test-deployment/exec']);
        Http::fake();

        $this->expectException(\Symfony\Component\Mailer\Exception\TransportException::class);
        Mail::mailer('google_apps_script')->raw('Test body', function ($mail): void {
            $mail->to('buyer@example.test')->subject('Test');
        });
    }

    public function test_untrusted_redirect_host_is_rejected(): void
    {
        Http::fake([
            'script.google.com/macros/s/test-deployment/exec' => Http::response('', 302, [
                'Location' => 'https://attacker.example/collect',
            ]),
        ]);

        $this->expectException(\Symfony\Component\Mailer\Exception\TransportException::class);
        Mail::mailer('google_apps_script')->raw('Test body', function ($mail): void {
            $mail->to('buyer@example.test')->subject('Test');
        });
    }

    public function test_mail_relay_rejection_is_reported_as_a_transport_failure(): void
    {
        Http::fake([
            'script.google.com/macros/s/test-deployment/exec' => Http::response('', 302, [
                'Location' => 'https://script.googleusercontent.com/macros/echo?user_content_key=test-key',
            ]),
            'script.googleusercontent.com/macros/echo*' => Http::response(['success' => false, 'error' => 'daily_quota_exceeded'], 200),
        ]);

        $this->expectException(\Symfony\Component\Mailer\Exception\TransportException::class);

        Mail::mailer('google_apps_script')->raw('Test body', function ($mail): void {
            $mail->to('buyer@example.test')->subject('Test');
        });
    }
}
