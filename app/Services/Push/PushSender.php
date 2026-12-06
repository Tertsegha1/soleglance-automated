<?php

namespace App\Services\Push;

use App\Models\PushSubscription;

interface PushSender
{
    /**
     * Deliver one payload to each subscription.
     *
     * @param  iterable<PushSubscription>  $subscriptions
     * @param  array{title: string, body: string, url: string, tag?: string}  $payload
     * @return array{sent: int, expired: list<int>} ids of subscriptions the push service says are gone
     */
    public function send(iterable $subscriptions, array $payload): array;
}
