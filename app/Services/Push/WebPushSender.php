<?php

namespace App\Services\Push;

use GuzzleHttp\Client;
use Illuminate\Support\Facades\Log;
use Minishlink\WebPush\Subscription;
use Minishlink\WebPush\WebPush;
use Psr\Http\Client\ClientInterface;

class WebPushSender implements PushSender
{
    public function __construct(private VapidKeys $keys, private ?ClientInterface $client = null)
    {
    }

    public function send(iterable $subscriptions, array $payload): array
    {
        $byEndpoint = [];
        $webPush = new WebPush(
            ['VAPID' => ['subject' => config('webpush.subject')] + $this->keys->get()],
            ['TTL' => (int) config('webpush.ttl'), 'urgency' => 'normal'],
            $this->client ?? new Client(['timeout' => 10, 'connect_timeout' => 5]),
        );
        $webPush->setReuseVAPIDHeaders(true);

        $json = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        foreach ($subscriptions as $s) {
            $byEndpoint[$s->endpoint] = $s->id;
            $webPush->queueNotification(Subscription::create([
                'endpoint' => $s->endpoint,
                'publicKey' => $s->public_key,
                'authToken' => $s->auth_token,
                'contentEncoding' => $s->content_encoding,
            ]), $json);
        }

        $sent = 0;
        $expired = [];
        foreach ($webPush->flush() as $report) {
            if ($report->isSuccess()) {
                $sent++;
            } elseif ($report->isSubscriptionExpired()) {
                $expired[] = $byEndpoint[$report->getEndpoint()] ?? null;
            } else {
                Log::warning('Web push failed', ['host' => parse_url($report->getEndpoint(), PHP_URL_HOST), 'reason' => $report->getReason()]);
            }
        }

        return ['sent' => $sent, 'expired' => array_values(array_filter($expired))];
    }
}
