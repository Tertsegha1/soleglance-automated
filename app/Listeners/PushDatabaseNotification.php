<?php

namespace App\Listeners;

use App\Jobs\SendPushNotification;
use App\Models\PushSubscription;
use App\Models\User;
use Illuminate\Notifications\Events\NotificationSent;

/**
 * Every in-app notification is also pushed to the user's phone(s), so the
 * notification classes do not each need a push channel. Tapping the push
 * opens the notification route, which marks it read and redirects onward.
 */
class PushDatabaseNotification
{
    private const TITLES = [
        'friend_request' => 'Friend request',
        'friend_accepted' => 'New friend',
        'comment' => 'New comment',
        'reaction' => 'New reaction',
        'health_alert' => 'Health signal',
        'misinformation_review' => 'Post needs review',
        'system' => 'System check',
        'suspended' => 'Account update',
        'reinstated' => 'Account update',
    ];

    public function handle(NotificationSent $event): void
    {
        if ($event->channel !== 'database' || !$event->notifiable instanceof User) {
            return;
        }
        if (!PushSubscription::where('user_id', $event->notifiable->id)->exists()) {
            return;
        }

        $data = method_exists($event->notification, 'toArray') ? $event->notification->toArray($event->notifiable) : [];
        $kind = $data['kind'] ?? 'notification';

        SendPushNotification::dispatch($event->notifiable->id, [
            'title' => self::TITLES[$kind] ?? 'SoleGlance',
            'body' => $data['message'] ?? 'You have a new notification.',
            'url' => route('notifications.open', $event->notification->id, false),
            'tag' => $kind,
        ]);
    }
}
