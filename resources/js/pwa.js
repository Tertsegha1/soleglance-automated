// Installable-app support: service worker, saved-page hygiene, install prompt,
// push notifications and the offline banner.

const PAGES_CACHE = 'sg-pages';
let deferredPrompt = null;

const csrf = () => document.querySelector('meta[name="csrf-token"]')?.content ?? '';
const pushSupported = () => 'serviceWorker' in navigator && 'PushManager' in window && 'Notification' in window;

function platform() {
    const ua = navigator.userAgent;
    if (/iPhone|iPad|iPod/.test(ua) || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1)) return 'ios';
    if (/Android/.test(ua)) return 'android';
    return 'desktop';
}

const isInstalled = () => window.matchMedia('(display-mode: standalone)').matches || navigator.standalone === true;

async function clearSavedPages() {
    if ('caches' in window) await caches.delete(PAGES_CACHE);
    navigator.serviceWorker?.controller?.postMessage('clear-pages');
}

// Saved pages show one account's private view. Drop them when nobody is
// signed in or when a different account signs in on this device.
function guardSavedPages() {
    const user = document.querySelector('meta[name="sg-user"]')?.content ?? '';
    const previous = localStorage.getItem('sg-user');
    if (!user || (previous !== null && previous !== user)) clearSavedPages();
    if (user) localStorage.setItem('sg-user', user);
    else localStorage.removeItem('sg-user');
}

function base64UrlToBytes(s) {
    const pad = '='.repeat((4 - (s.length % 4)) % 4);
    const raw = atob((s + pad).replace(/-/g, '+').replace(/_/g, '/'));
    return Uint8Array.from(raw, (c) => c.charCodeAt(0));
}

async function currentSubscription() {
    if (!pushSupported()) return null;
    const reg = await navigator.serviceWorker.getRegistration();
    return reg ? reg.pushManager.getSubscription() : null;
}

async function sendSubscription(sub) {
    const res = await fetch('/push/subscriptions', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': csrf() },
        body: JSON.stringify({ ...sub.toJSON(), contentEncoding: (PushManager.supportedContentEncodings || ['aes128gcm'])[0] }),
    });
    if (!res.ok) throw new Error('The server did not accept this device.');
}

async function forgetSubscription(sub, keepalive = false) {
    await fetch('/push/subscriptions', {
        method: 'DELETE',
        keepalive,
        headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': csrf() },
        body: JSON.stringify({ endpoint: sub.endpoint }),
    }).catch(() => {});
    await sub.unsubscribe().catch(() => {});
}

// On log-out: delete saved pages and stop this device receiving the
// account's notifications, then let the form submit.
function hookLogout() {
    document.addEventListener('submit', (e) => {
        const form = e.target;
        if (!(form instanceof HTMLFormElement) || !/\/logout$/.test(new URL(form.action, location.href).pathname)) return;
        if (form.dataset.cleaned) return;
        e.preventDefault();
        form.dataset.cleaned = '1';
        const cleanup = Promise.all([
            clearSavedPages(),
            currentSubscription().then((sub) => sub && forgetSubscription(sub, true)),
        ]);
        Promise.race([cleanup, new Promise((r) => setTimeout(r, 1500))]).finally(() => form.submit());
    }, true);
}

function offlineBanner() {
    const banner = document.getElementById('offline-banner');
    if (!banner) return;
    const update = () => banner.classList.toggle('hidden', navigator.onLine);
    window.addEventListener('online', update);
    window.addEventListener('offline', update);
    update();
}

export function initPwa(Alpine) {
    guardSavedPages();
    hookLogout();

    const secure = window.isSecureContext;
    if ('serviceWorker' in navigator && secure) {
        window.addEventListener('load', () => navigator.serviceWorker.register('/sw.js').catch(() => {}));
    }

    window.addEventListener('beforeinstallprompt', (e) => {
        e.preventDefault();
        deferredPrompt = e;
        window.dispatchEvent(new CustomEvent('sg-can-install'));
    });
    window.addEventListener('appinstalled', () => { deferredPrompt = null; });

    document.addEventListener('DOMContentLoaded', offlineBanner);

    Alpine.data('pwaInstall', () => ({
        installed: isInstalled(),
        canPrompt: Boolean(deferredPrompt),
        platform: platform(),
        push: 'unsupported',
        busy: false,
        error: '',

        async init() {
            window.addEventListener('sg-can-install', () => { this.canPrompt = true; });
            if (!pushSupported() || !secure) return;
            if (Notification.permission === 'denied') { this.push = 'denied'; return; }
            const sub = await currentSubscription();
            this.push = sub ? 'on' : 'off';
            if (sub) sendSubscription(sub).catch(() => {}); // keep the server's copy linked to this account
        },

        async install() {
            if (!deferredPrompt) return;
            deferredPrompt.prompt();
            const { outcome } = await deferredPrompt.userChoice;
            deferredPrompt = null;
            this.canPrompt = false;
            if (outcome === 'accepted') this.installed = true;
        },

        async enablePush() {
            this.busy = true;
            this.error = '';
            try {
                const permission = await Notification.requestPermission();
                if (permission !== 'granted') {
                    this.push = permission === 'denied' ? 'denied' : 'off';
                    return;
                }
                const reg = await navigator.serviceWorker.ready;
                const { publicKey } = await (await fetch('/push/key', { headers: { Accept: 'application/json' } })).json();
                const sub = await reg.pushManager.subscribe({ userVisibleOnly: true, applicationServerKey: base64UrlToBytes(publicKey) });
                await sendSubscription(sub);
                this.push = 'on';
            } catch (e) {
                this.error = e.message || 'Could not turn on notifications.';
            } finally {
                this.busy = false;
            }
        },

        async disablePush() {
            this.busy = true;
            const sub = await currentSubscription();
            if (sub) await forgetSubscription(sub);
            this.push = 'off';
            this.busy = false;
        },
    }));
}
