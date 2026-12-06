<x-app-layout title="Get the app">
    <div class="max-w-2xl mx-auto space-y-4" x-data="pwaInstall" x-cloak>
        <x-card class="p-5">
            <div class="flex items-center gap-4">
                <img src="/icons/icon-192.png" alt="" class="h-14 w-14">
                <div>
                    <h1 class="font-semibold text-lg">SoleGlance on your phone</h1>
                    <p class="text-sm text-slate-600">Install it like an app: its own icon, full screen, saved pages for weak connections, and notifications.</p>
                </div>
            </div>

            <div class="mt-5">
                <template x-if="installed">
                    <p class="rounded-lg bg-emerald-50 text-emerald-800 text-sm p-3">You're using the installed app.</p>
                </template>

                <template x-if="!installed && canPrompt">
                    <button type="button" @click="install()" class="w-full sm:w-auto rounded-lg bg-indigo-600 px-5 py-3 text-white font-medium hover:bg-indigo-700">Install SoleGlance</button>
                </template>

                <template x-if="!installed && !canPrompt && platform === 'ios'">
                    <ol class="list-decimal list-inside space-y-2 text-sm text-slate-700">
                        <li>Open this page in <strong>Safari</strong>.</li>
                        <li>Tap the <strong>Share</strong> button
                            <svg class="inline h-5 w-5 -mt-1 text-indigo-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3v12m0-12 4 4m-4-4-4 4M5 12v7a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2v-7"/></svg>.</li>
                        <li>Choose <strong>Add to Home Screen</strong>, then <strong>Add</strong>.</li>
                    </ol>
                </template>

                <template x-if="!installed && !canPrompt && platform === 'android'">
                    <ol class="list-decimal list-inside space-y-2 text-sm text-slate-700">
                        <li>Open this page in <strong>Chrome</strong>.</li>
                        <li>Tap the <strong>⋮</strong> menu.</li>
                        <li>Choose <strong>Install app</strong> (or <strong>Add to Home screen</strong>).</li>
                    </ol>
                </template>

                <template x-if="!installed && !canPrompt && platform === 'desktop'">
                    <p class="text-sm text-slate-700">On a computer, use the install icon at the right of the address bar in Chrome or Edge. On your phone, open
                        <strong>{{ url('/get-app') }}</strong> and follow the steps shown there.</p>
                </template>
            </div>
        </x-card>

        <x-card class="p-5">
            <h2 class="font-semibold">Notifications on this device</h2>
            <p class="text-sm text-slate-600 mt-1">Friend requests, comments, messages and, for health officers, outbreak signals. Message notifications never show the message text.</p>

            <div class="mt-4 text-sm">
                <template x-if="push === 'unsupported'">
                    <p class="text-slate-600">This browser can't receive notifications<span x-show="platform === 'ios'">. On iPhone, install the app first (iOS 16.4 or later), then open it from the home screen and come back here</span>.</p>
                </template>
                <template x-if="push === 'denied'">
                    <p class="text-amber-700">Notifications are blocked for this site. Allow them in the browser or phone settings, then reload.</p>
                </template>
                <template x-if="push === 'off'">
                    <button type="button" @click="enablePush()" :disabled="busy" class="rounded-lg bg-indigo-600 px-4 py-2.5 text-white font-medium hover:bg-indigo-700 disabled:opacity-50">Turn on notifications</button>
                </template>
                <template x-if="push === 'on'">
                    <div class="flex flex-wrap items-center gap-3">
                        <span class="rounded-full bg-emerald-50 text-emerald-800 px-3 py-1">On for this device</span>
                        <button type="button" @click="disablePush()" :disabled="busy" class="text-slate-600 underline">Turn off</button>
                    </div>
                </template>
                <p x-show="error" x-text="error" class="mt-2 text-rose-700"></p>
            </div>
        </x-card>

        <x-card class="p-5 text-sm text-slate-600 space-y-2">
            <h2 class="font-semibold text-slate-900">Using it offline</h2>
            <p>Your feed, trending topics, health signals, notifications, friends and messages are saved on this device when you open them, so they still show on a weak or absent connection. Posting, reacting and sending messages need a connection.</p>
            <p>Saved pages are deleted from the device when you log out.</p>
        </x-card>
    </div>
</x-app-layout>
