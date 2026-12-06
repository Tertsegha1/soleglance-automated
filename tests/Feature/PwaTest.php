<?php

use App\Jobs\SendPushNotification;
use App\Models\Conversation;
use App\Models\PushSubscription;
use App\Models\User;
use App\Notifications\FriendRequestReceived;
use App\Services\Push\PushSender;
use App\Services\Push\VapidKeys;
use Illuminate\Support\Facades\Bus;

const FCM = 'https://fcm.googleapis.com/fcm/send/abc123';

function subscribe(User $user, string $endpoint = FCM): \Illuminate\Testing\TestResponse
{
    return test()->actingAs($user)->postJson('/push/subscriptions', [
        'endpoint' => $endpoint,
        'keys' => ['p256dh' => 'BPublicKeyBase64Url', 'auth' => 'authSecret'],
        'contentEncoding' => 'aes128gcm',
    ]);
}

/** Records what would have been pushed; reports chosen subscriptions as expired. */
class FakePushSender implements PushSender
{
    public array $sent = [];

    public array $expire = [];

    public function send(iterable $subscriptions, array $payload): array
    {
        $ids = collect($subscriptions)->pluck('id')->all();
        $this->sent[] = ['ids' => $ids, 'payload' => $payload];

        return ['sent' => count(array_diff($ids, $this->expire)), 'expired' => array_values(array_intersect($ids, $this->expire))];
    }
}

test('the manifest describes an installable app with the required icons', function () {
    $m = json_decode(file_get_contents(public_path('manifest.webmanifest')), true, flags: JSON_THROW_ON_ERROR);

    expect($m['display'])->toBe('standalone')
        ->and($m['start_url'])->toStartWith('/feed')
        ->and(collect($m['icons'])->pluck('sizes')->all())->toContain('192x192', '512x512')
        ->and(collect($m['icons'])->pluck('purpose')->all())->toContain('maskable');
    foreach ($m['icons'] as $icon) {
        expect(file_exists(public_path(ltrim($icon['src'], '/'))))->toBeTrue();
    }
    expect(file_exists(public_path('sw.js')))->toBeTrue();
});

test('every page links the manifest, and the offline page works signed out', function () {
    $this->get('/')->assertSee('manifest.webmanifest', false);
    $this->get('/login')->assertSee('manifest.webmanifest', false)->assertSee('name="sg-user" content=""', false);
    $user = User::factory()->create();
    $this->actingAs($user)->get('/feed')->assertSee('manifest.webmanifest', false)
        ->assertSee('name="sg-user" content="' . $user->id . '"', false)
        ->assertSee('aria-label="Main"', false); // phone bottom navigation
    auth()->logout();
    $this->get('/offline')->assertOk()->assertSee("You're offline", false);
});

test('the get-the-app page needs a signed-in user', function () {
    $this->get('/get-app')->assertRedirect('/login');
    $this->actingAs(User::factory()->create())->get('/get-app')->assertOk()->assertSee('Turn on notifications');
});

test('the public key is generated once and reused', function () {
    $path = sys_get_temp_dir() . '/sg-vapid-' . uniqid() . '.json';
    $keys = new VapidKeys($path);

    expect($keys->ensure())->toBeTrue();
    $first = $keys->publicKey();
    expect((new VapidKeys($path))->publicKey())->toBe($first)
        ->and($keys->ensure())->toBeFalse()
        ->and(strlen($first))->toBeGreaterThan(80);
    @unlink($path);
});

test('the key endpoint returns the configured public key', function () {
    config(['webpush.public_key' => 'PUB', 'webpush.private_key' => 'PRIV']);
    $this->actingAs(User::factory()->create())->getJson('/push/key')->assertExactJson(['publicKey' => 'PUB']);
});

test('a device can subscribe, re-subscribe and unsubscribe', function () {
    $user = User::factory()->create();

    subscribe($user)->assertCreated();
    subscribe($user)->assertCreated(); // the browser re-sends on every visit: no duplicate
    expect($user->pushSubscriptions()->count())->toBe(1)
        ->and($user->pushSubscriptions()->first()->toArray())->not->toHaveKey('auth_token');

    $this->actingAs($user)->deleteJson('/push/subscriptions', ['endpoint' => FCM])->assertOk();
    expect($user->pushSubscriptions()->count())->toBe(0);
});

test('a device that changes hands belongs to whoever signed in last', function () {
    [$a, $b] = User::factory()->count(2)->create();
    subscribe($a);
    subscribe($b);

    expect(PushSubscription::count())->toBe(1)->and(PushSubscription::first()->user_id)->toBe($b->id);
});

test('subscriptions are only accepted for real browser push services', function (string $endpoint) {
    subscribe(User::factory()->create(), $endpoint)->assertUnprocessable()->assertJsonValidationErrors('endpoint');
})->with([
    'plain http' => 'http://fcm.googleapis.com/fcm/send/x',
    'internal host' => 'https://169.254.169.254/latest/meta-data',
    'look-alike host' => 'https://fcm.googleapis.com.evil.test/x',
    'not a url' => 'nonsense',
]);

test('other push services are accepted', function (string $endpoint) {
    subscribe(User::factory()->create(), $endpoint)->assertCreated();
})->with([
    'firefox' => 'https://updates.push.services.mozilla.com/wpush/v2/abc',
    'safari' => 'https://web.push.apple.com/QGx',
    'edge' => 'https://wns2-par02p.notify.windows.com/w/?token=abc',
]);

test('in-app notifications are pushed to subscribed devices only', function () {
    Bus::fake([SendPushNotification::class]);
    [$from, $subscribed, $other] = User::factory()->count(3)->create();
    subscribe($subscribed);

    $subscribed->notify(new FriendRequestReceived($from));
    $other->notify(new FriendRequestReceived($from));

    Bus::assertDispatchedTimes(SendPushNotification::class, 1);
    Bus::assertDispatched(SendPushNotification::class, fn ($job) => $job->userId === $subscribed->id
        && $job->payload['title'] === 'Friend request'
        && str_contains($job->payload['body'], $from->name)
        && str_starts_with($job->payload['url'], '/notifications/'));
});

test('a chat message pushes a notification without the message text', function () {
    Bus::fake([SendPushNotification::class]);
    [$me, $friend] = User::factory()->count(2)->create();
    befriend($me, $friend);
    $conversation = Conversation::between($me, $friend);

    $this->actingAs($me)->postJson(route('chat.send', $conversation), ['body' => 'my secret plans'])->assertCreated();

    Bus::assertDispatched(SendPushNotification::class, fn ($job) => $job->userId === $friend->id
        && !str_contains(json_encode($job->payload), 'secret'));
});

test('the push job delivers and removes subscriptions the push service reports gone', function () {
    $fake = new FakePushSender;
    app()->instance(PushSender::class, $fake);
    $user = User::factory()->create();
    subscribe($user, FCM);
    subscribe($user, 'https://updates.push.services.mozilla.com/wpush/v2/gone');
    $gone = PushSubscription::where('endpoint', 'like', '%gone')->value('id');
    $fake->expire = [$gone];

    (new SendPushNotification($user->id, ['title' => 'Hi', 'body' => str_repeat('x', 500), 'url' => '/feed']))->handle($fake);

    expect($fake->sent[0]['ids'])->toHaveCount(2)
        ->and(mb_strlen($fake->sent[0]['payload']['body']))->toBeLessThanOrEqual(183)
        ->and(PushSubscription::pluck('id')->all())->not->toContain($gone)
        ->and(PushSubscription::first()->last_used_at)->not->toBeNull();
});

test('deleting an account deletes its devices', function () {
    $user = User::factory()->create();
    subscribe($user);
    $user->delete();
    expect(PushSubscription::count())->toBe(0);
});

test('the real sender encrypts, signs and handles push service replies', function () {
    // A browser-style subscription key pair (P-256) and auth secret.
    $ec = openssl_pkey_new(['curve_name' => 'prime256v1', 'private_key_type' => OPENSSL_KEYTYPE_EC]);
    $d = openssl_pkey_get_details($ec)['ec'];
    $b64 = fn (string $bin) => rtrim(strtr(base64_encode($bin), '+/', '-_'), '=');
    $p256dh = $b64("\x04" . str_pad($d['x'], 32, "\0", STR_PAD_LEFT) . str_pad($d['y'], 32, "\0", STR_PAD_LEFT));

    $user = User::factory()->create();
    foreach (['ok', 'gone'] as $name) {
        $s = new PushSubscription(['endpoint' => "https://fcm.googleapis.com/fcm/send/{$name}", 'endpoint_hash' => $name,
            'public_key' => $p256dh, 'auth_token' => $b64(random_bytes(16)), 'content_encoding' => 'aes128gcm']);
        $s->user()->associate($user)->save();
    }

    $requests = [];
    $stack = \GuzzleHttp\HandlerStack::create(new \GuzzleHttp\Handler\MockHandler([
        new \GuzzleHttp\Psr7\Response(201),
        new \GuzzleHttp\Psr7\Response(410),
    ]));
    $stack->push(\GuzzleHttp\Middleware::history($requests));
    $keys = new VapidKeys(sys_get_temp_dir() . '/sg-vapid-' . uniqid() . '.json');
    $sender = new \App\Services\Push\WebPushSender($keys, new \GuzzleHttp\Client(['handler' => $stack]));

    $result = $sender->send($user->pushSubscriptions()->orderBy('id')->get(), ['title' => 'T', 'body' => 'B', 'url' => '/feed']);

    expect($result['sent'])->toBe(1)
        ->and($result['expired'])->toBe([PushSubscription::where('endpoint_hash', 'gone')->value('id')])
        ->and($requests)->toHaveCount(2);
    $req = $requests[0]['request'];
    expect($req->getHeaderLine('Content-Encoding'))->toBe('aes128gcm')
        ->and($req->getHeaderLine('Authorization'))->toStartWith('vapid t=')
        ->and((string) $req->getBody())->not->toContain('"title"'); // encrypted, not plain JSON
});
