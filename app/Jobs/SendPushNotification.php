<?php

namespace App\Jobs;

use App\Models\PushSubscription;
use App\Services\Push\PushSender;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Str;

/** Send one notification to every device on which a user turned notifications on. */
class SendPushNotification implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public int $tries = 3;

    public array $backoff = [30, 300];

    /** @param  array{title: string, body: string, url: string, tag?: string}  $payload */
    public function __construct(public int $userId, public array $payload)
    {
        $this->payload['title'] = Str::limit($payload['title'], 80);
        $this->payload['body'] = Str::limit($payload['body'], 180);
    }

    public function handle(PushSender $sender): void
    {
        $subscriptions = PushSubscription::where('user_id', $this->userId)->get();
        if ($subscriptions->isEmpty()) {
            return;
        }

        $result = $sender->send($subscriptions, $this->payload);

        // The push service says these installs are gone (app removed, permission revoked).
        if ($result['expired']) {
            PushSubscription::whereIn('id', $result['expired'])->delete();
        }
        if ($result['sent']) {
            PushSubscription::where('user_id', $this->userId)->whereNotIn('id', $result['expired'])->update(['last_used_at' => now()]);
        }
    }
}
