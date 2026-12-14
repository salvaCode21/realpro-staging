<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#ffffff">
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
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/js/app.js'])
    @inertiaHead
</head>
<body>
    @inertia
</body>
</html>
