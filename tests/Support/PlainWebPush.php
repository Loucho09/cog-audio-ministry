<?php

namespace Tests\Support;

use GuzzleHttp\Client;
use GuzzleHttp\Psr7\HttpFactory;
use GuzzleHttp\Psr7\Request;
use Illuminate\Support\Facades\Http;
use Minishlink\WebPush\WebPush;

/**
 * The real push client without the encryption, so tests run on a PC where PHP cannot make EC keys and can read what was sent
 * (Http::fake). The encrypted path has its own test in PhonePushEncryptionTest.
 */
class PlainWebPush extends WebPush
{
    public static function make(): self
    {
        return new self([], [], new Client(['handler' => Http::withOptions([])->buildHandlerStack()]), new HttpFactory, new HttpFactory);
    }

    protected function prepare(array $notifications): array
    {
        return array_map(function ($notification) {
            $options = $notification->getOptions($this->getDefaultOptions());

            return new Request('POST', $notification->getSubscription()->getEndpoint(), [
                'Content-Type' => 'application/json',
                'TTL' => (string) $options['TTL'],
                'Urgency' => (string) $options['urgency'],
            ], rtrim((string) $notification->getPayload(), "\x00\x02"));
        }, $notifications);
    }
}
