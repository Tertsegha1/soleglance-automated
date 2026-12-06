/* SoleGlance service worker.
 *
 * - App shell (offline page, icons) is cached at install.
 * - Built assets under /build/ have content hashes in their names, so they are
 *   served cache-first.
 * - Pages are fetched network-first. A copy of the main reading pages is kept
 *   on the device so they still open on a weak or absent connection; anything
 *   else falls back to the offline page. The page cache holds the signed-in
 *   user's view, so the app clears it on log-out and when a different account
 *   signs in (resources/js/pwa.js).
 * - Push messages become system notifications; tapping one opens its page.
 */
const VERSION = 'v1';
const SHELL = `sg-shell-${VERSION}`;
const ASSETS = 'sg-assets';
const PAGES = 'sg-pages';
const OFFLINE_URL = '/offline';
const NETWORK_TIMEOUT_MS = 6000;
const MAX_PAGES = 40;

const SHELL_FILES = [
    OFFLINE_URL,
    '/favicon.svg',
    '/manifest.webmanifest',
    '/icons/icon-192.png',
    '/icons/badge-96.png',
];

// Pages worth reading offline. Everything else (admin, settings, auth,
// reports, actions) always goes to the network.
const CACHEABLE_PAGE = /^\/(feed|trending|topic|health|friends|notifications|search|messages(\/\d+)?|posts\/\d+|@[A-Za-z0-9_]+)$/;

self.addEventListener('install', (event) => {
    event.waitUntil(caches.open(SHELL).then((c) => c.addAll(SHELL_FILES)).then(() => self.skipWaiting()));
});

self.addEventListener('activate', (event) => {
    const keep = new Set([SHELL, ASSETS, PAGES]);
    event.waitUntil(
        caches.keys()
            .then((keys) => Promise.all(keys.filter((k) => !keep.has(k)).map((k) => caches.delete(k))))
            .then(() => self.clients.claim()),
    );
});

self.addEventListener('message', (event) => {
    if (event.data === 'clear-pages') {
        event.waitUntil(caches.delete(PAGES));
    }
});

self.addEventListener('fetch', (event) => {
    const req = event.request;
    if (req.method !== 'GET') return;
    const url = new URL(req.url);
    if (url.origin !== self.location.origin) return;

    if (url.pathname.startsWith('/build/') || url.pathname.startsWith('/icons/')) {
        event.respondWith(cacheFirst(req));
    } else if (req.mode === 'navigate') {
        event.respondWith(page(req, url));
    }
});

async function cacheFirst(req) {
    const hit = await caches.match(req);
    if (hit) return hit;
    const res = await fetch(req);
    if (res.ok) (await caches.open(ASSETS)).put(req, res.clone());
    return res;
}

async function page(req, url) {
    const cacheable = CACHEABLE_PAGE.test(url.pathname);
    try {
        const res = await withTimeout(fetch(req), cacheable ? NETWORK_TIMEOUT_MS : 0);
        if (cacheable && res.ok && !res.redirected && res.type === 'basic') {
            const cache = await caches.open(PAGES);
            await cache.put(req, res.clone());
            trim(cache);
        }
        return res;
    } catch (e) {
        if (cacheable) {
            const cache = await caches.open(PAGES);
            const hit = (await cache.match(req)) || (await cache.match(req, { ignoreSearch: true }));
            if (hit) return hit;
        }
        return (await caches.match(OFFLINE_URL)) || Response.error();
    }
}

function withTimeout(promise, ms) {
    if (!ms) return promise;
    return new Promise((resolve, reject) => {
        const t = setTimeout(() => reject(new Error('timeout')), ms);
        promise.then((r) => { clearTimeout(t); resolve(r); }, (e) => { clearTimeout(t); reject(e); });
    });
}

async function trim(cache) {
    const keys = await cache.keys();
    await Promise.all(keys.slice(0, Math.max(0, keys.length - MAX_PAGES)).map((k) => cache.delete(k)));
}

self.addEventListener('push', (event) => {
    let data = {};
    try { data = event.data ? event.data.json() : {}; } catch (e) { data = { body: event.data && event.data.text() }; }
    const title = data.title || 'SoleGlance';
    event.waitUntil(self.registration.showNotification(title, {
        body: data.body || '',
        icon: '/icons/icon-192.png',
        badge: '/icons/badge-96.png',
        tag: data.tag || undefined,
        renotify: Boolean(data.tag),
        data: { url: data.url || '/notifications' },
    }));
});

self.addEventListener('notificationclick', (event) => {
    event.notification.close();
    const target = new URL(event.notification.data?.url || '/notifications', self.location.origin);
    if (target.origin !== self.location.origin) return; // only ever open our own pages
    event.waitUntil((async () => {
        const windows = await self.clients.matchAll({ type: 'window', includeUncontrolled: true });
        for (const w of windows) {
            if (new URL(w.url).origin === self.location.origin && 'focus' in w) {
                await w.focus();
                return w.navigate ? w.navigate(target.href) : undefined;
            }
        }
        return self.clients.openWindow(target.href);
    })());
});
