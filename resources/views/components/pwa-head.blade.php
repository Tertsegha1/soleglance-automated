{{-- Installable-app metadata shared by every layout. --}}
<link rel="manifest" href="/manifest.webmanifest">
<meta name="theme-color" content="#4f46e5">
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-title" content="SoleGlance">
<meta name="apple-mobile-web-app-status-bar-style" content="default">
<link rel="apple-touch-icon" href="/icons/apple-touch-icon.png">
{{-- Which account the cached pages belong to (empty when signed out); see resources/js/pwa.js. --}}
<meta name="sg-user" content="{{ auth()->id() }}">
