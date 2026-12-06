<?php

return [
    /*
     * VAPID keys identify this server to browser push services. Leave them
     * empty and the app generates a pair on first start and keeps it in
     * storage/app/private/vapid.json. Set them only if several servers must
     * share one pair. Changing keys invalidates every existing subscription.
     */
    'public_key' => env('VAPID_PUBLIC_KEY'),
    'private_key' => env('VAPID_PRIVATE_KEY'),

    // Contact the push services can use about abuse: a mailto: or https: URL.
    'subject' => env('VAPID_SUBJECT', 'mailto:' . env('ADMIN_EMAIL', 'admin@soleglance.local')),

    // Browser push services (Chrome/Android, Firefox, Safari/iOS, Edge). The
    // server only ever sends to these, so a forged subscription cannot make
    // it call other hosts.
    'allowed_hosts' => ['fcm.googleapis.com', 'android.googleapis.com', '.push.services.mozilla.com',
        '.push.apple.com', '.notify.windows.com'],

    // Seconds a push service should keep trying to deliver an undelivered message.
    'ttl' => 6 * 3600,
];
