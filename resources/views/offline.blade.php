{{-- Cached by the service worker at install, so it must not depend on the
     signed-in user or on built assets: styles are inline. --}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#4f46e5">
    <title>Offline · SoleGlance</title>
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    <style>
        body { margin: 0; min-height: 100vh; display: grid; place-items: center; background: #f8fafc; color: #0f172a;
               font-family: system-ui, -apple-system, "Segoe UI", Roboto, sans-serif; padding: 1.5rem; box-sizing: border-box; }
        main { max-width: 22rem; text-align: center; }
        img { width: 72px; height: 72px; }
        h1 { font-size: 1.25rem; margin: 1rem 0 .5rem; }
        p { color: #475569; font-size: .95rem; line-height: 1.5; margin: 0 0 1rem; }
        button { background: #4f46e5; color: #fff; border: 0; border-radius: .6rem; padding: .75rem 1.25rem; font-size: 1rem; cursor: pointer; }
        a { color: #4f46e5; }
    </style>
</head>
<body>
<main>
    <img src="/favicon.svg" alt="">
    <h1>You're offline</h1>
    <p>This page hasn't been saved on your phone yet. Pages you opened recently, like your feed, still work without a connection.</p>
    <button type="button" onclick="location.reload()">Try again</button>
    <p style="margin-top:1rem"><a href="/feed">Open saved feed</a></p>
</main>
<script>window.addEventListener('online', () => location.reload());</script>
</body>
</html>
