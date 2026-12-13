<?php

namespace App\Mail;

use Illuminate\Support\Facades\Http;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\AbstractTransport;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\MessageConverter;
use Throwable;

class GoogleAppsScriptTransport extends AbstractTransport
{
    public function __construct(
        private readonly string $endpoint,
        private readonly string $secret,
        private readonly string $defaultFromName = 'KoraCart',
    ) {
        parent::__construct();
    }

    protected function doSend(SentMessage $message): void
    {
        if ($this->endpoint === '' || $this->secret === '') {
            throw new TransportException('Google Apps Script email relay is not configured.');
        }

        $scheme = parse_url($this->endpoint, PHP_URL_SCHEME);
        $host = parse_url($this->endpoint, PHP_URL_HOST);
        $path = parse_url($this->endpoint, PHP_URL_PATH) ?: '';
        $port = parse_url($this->endpoint, PHP_URL_PORT);
        $user = parse_url($this->endpoint, PHP_URL_USER);
        if (
            $scheme !== 'https'
            || $host !== 'script.google.com'
            || $port !== null
            || $user !== null
            || !preg_match('#^/macros/s/[^/]+/exec$#D', $path)
            || strlen($this->secret) < 32
        ) {
            throw new TransportException('The Google Apps Script endpoint or relay secret is not configured securely.');
        }

        $email = MessageConverter::toEmail($message->getOriginalMessage());
        if ($email->getAttachments() !== []) {
            throw new TransportException('The KoraCart Gmail relay does not support email attachments.');
        }

        $to = $this->addresses($email->getTo());
        $cc = $this->addresses($email->getCc());
        $bcc = $this->addresses($email->getBcc());
        $recipientCount = count($to) + count($cc) + count($bcc);

        if ($to === [] || $recipientCount > 50) {
            throw new TransportException('The email must have at least one To recipient and no more than 50 total recipients.');
        }

        $html = $email->getHtmlBody();
        $text = $email->getTextBody() ?? trim(strip_tags($html ?? ''));
        $from = $email->getFrom()[0] ?? null;
        $replyTo = $email->getReplyTo()[0] ?? null;

        $mailPayload = [
            'to' => $to,
            'cc' => $cc,
            'bcc' => $bcc,
            'subject' => (string) ($email->getSubject() ?? ''),
            'text' => $text,
            'html' => $html,
            'from_name' => ($from instanceof Address && $from->getName() !== '') ? $from->getName() : $this->defaultFromName,
            'reply_to' => $replyTo instanceof Address ? $replyTo->getAddress() : null,
        ];

        try {
            $encodedPayload = base64_encode(json_encode(
                $mailPayload,
                JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR
            ));
        } catch (Throwable $exception) {
            throw new TransportException('The email content could not be encoded for the Gmail relay.', 0, $exception);
        }

        $timestamp = (string) time();
        $nonce = bin2hex(random_bytes(16));
        $signature = hash_hmac('sha256', $timestamp.'.'.$nonce.'.'.$encodedPayload, $this->secret);

        try {
            // Apps Script ContentService returns a 302 to a one-time
            // script.googleusercontent.com URL. The original POST executes
            // doPost(); the redirected response must then be fetched with GET.
            $response = Http::acceptJson()
                ->asJson()
                ->timeout(20)
                ->withOptions(['allow_redirects' => false])
                ->post($this->endpoint, [
                    'timestamp' => $timestamp,
                    'nonce' => $nonce,
                    'payload' => $encodedPayload,
                    'signature' => $signature,
                ]);

            if (in_array($response->status(), [301, 302, 303, 307, 308], true)) {
                $location = $response->header('Location');
                $redirectScheme = $location ? parse_url($location, PHP_URL_SCHEME) : null;
                $redirectHost = $location ? parse_url($location, PHP_URL_HOST) : null;
                $redirectPort = $location ? parse_url($location, PHP_URL_PORT) : null;
                $redirectUser = $location ? parse_url($location, PHP_URL_USER) : null;
                if (
                    !$location
                    || $redirectScheme !== 'https'
                    || $redirectHost !== 'script.googleusercontent.com'
                    || $redirectPort !== null
                    || $redirectUser !== null
                ) {
                    throw new TransportException('Google Apps Script returned an unexpected redirect.');
                }

                $response = Http::acceptJson()
                    ->timeout(20)
                    ->withOptions(['allow_redirects' => false])
                    ->get($location);

                // Google occasionally makes the one-time ContentService URL
                // available a little after issuing the redirect. Retry only
                // this read-only GET; never repeat the side-effecting POST.
                for ($attempt = 0; $attempt < 2 && $response->status() === 404; $attempt++) {
                    usleep(500000 * ($attempt + 1));
                    $response = Http::acceptJson()
                        ->timeout(20)
                        ->withOptions(['allow_redirects' => false])
                        ->get($location);
                }
            }

            $response->throw();
        } catch (TransportException $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            throw new TransportException('KoraCart could not reach the Google Apps Script email relay.', 0, $exception);
        }

        if ($response->json('success') !== true) {
            $reason = (string) ($response->json('error') ?: 'The relay did not confirm delivery.');
            throw new TransportException('Google Apps Script email relay rejected the message: '.$reason);
        }
    }

    /** @param array<int, Address> $addresses */
    private function addresses(array $addresses): array
    {
        return array_values(array_map(
            static fn (Address $address): string => $address->getAddress(),
            $addresses
        ));
    }

    public function __toString(): string
    {
        return 'google-apps-script';
    }
}
