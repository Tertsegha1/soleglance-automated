<?php

namespace App\Http\Controllers;

use App\Models\PushSubscription;
use App\Services\Push\VapidKeys;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class PushSubscriptionController extends Controller
{
    public function key(VapidKeys $keys): JsonResponse
    {
        return response()->json(['publicKey' => $keys->publicKey()]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            // Push services are always HTTPS; refusing anything else stops the
            // server being used to send requests to arbitrary hosts.
            'endpoint' => ['required', 'string', 'max:2000', 'url:https', function ($attr, $value, $fail) {
                if (!self::isPushService((string) parse_url((string) $value, PHP_URL_HOST))) {
                    $fail('This browser push service is not supported.');
                }
            }],
            'keys.p256dh' => ['required', 'string', 'max:255'],
            'keys.auth' => ['required', 'string', 'max:255'],
            'contentEncoding' => ['nullable', 'in:aes128gcm,aesgcm'],
        ]);

        // An endpoint belongs to one browser install; if another account used
        // it before on this device, it now belongs to whoever signed in.
        $subscription = PushSubscription::firstOrNew(['endpoint_hash' => PushSubscription::hashEndpoint($data['endpoint'])]);
        $subscription->fill([
            'endpoint' => $data['endpoint'],
            'public_key' => $data['keys']['p256dh'],
            'auth_token' => $data['keys']['auth'],
            'content_encoding' => $data['contentEncoding'] ?? 'aes128gcm',
            'user_agent' => Str::limit((string) $request->userAgent(), 250, ''),
        ]);
        $subscription->user()->associate($request->user())->save();

        return response()->json(['ok' => true], 201);
    }

    public static function isPushService(string $host): bool
    {
        $host = strtolower($host);
        foreach (config('webpush.allowed_hosts') as $allowed) {
            if (str_starts_with($allowed, '.') ? str_ends_with($host, $allowed) : $host === $allowed) {
                return true;
            }
        }

        return false;
    }

    public function destroy(Request $request): JsonResponse
    {
        $data = $request->validate(['endpoint' => ['required', 'string', 'max:2000']]);
        $request->user()->pushSubscriptions()
            ->where('endpoint_hash', PushSubscription::hashEndpoint($data['endpoint']))->delete();

        return response()->json(['ok' => true]);
    }
}
