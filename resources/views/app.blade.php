<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#0a0a0a">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    {{-- PWA: installable on both Android (manifest + SW, standard since Chrome ~2015) and
         iOS (Safari's own apple-* tags, standard since iOS 11.3 -- iOS ignores manifest.json's
         own icons/display mode and needs these instead; no install-prompt API on iOS, only
         manual Share -> Add to Home Screen). --}}
    <link rel="manifest" href="/build/manifest.webmanifest">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="WeGrowTogetherr">
    <link rel="apple-touch-icon" href="/icons/apple-touch-icon.png">

    <title inertia>WeGrowTogetherr</title>
    @vite(['resources/js/app.js'])
    @inertiaHead
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { background: #0a0a0a; color: #fff; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif; }
        ::-webkit-scrollbar { width: 4px; }
        ::-webkit-scrollbar-track { background: #111; }
        ::-webkit-scrollbar-thumb { background: #00f5d4; border-radius: 2px; }
    </style>
</head>
<body>
    @inertia
</body>
</html>
