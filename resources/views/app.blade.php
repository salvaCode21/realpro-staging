@php
    // SEO + tracking (19 Dec 2026): tags come from Admin > Marketing (App\Services\Marketing).
    $seo = \App\Services\Marketing::meta(request());
    $mk = \App\Services\Marketing::settings();
    $trk = \App\Services\Marketing::trackersFor(request());
@endphp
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
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Ubuntu:ital,wght@0,300;0,400;0,500;0,700;1,400;1,500&family=Ubuntu+Mono:wght@400;700&display=swap">
    <link rel="manifest" href="/build/manifest.webmanifest">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="WeGrowTogetherr">
    <link rel="apple-touch-icon" href="/icons/apple-touch-icon.png">

    <title inertia>{{ $seo['title'] }}</title>
    @if ($seo['description'])<meta name="description" content="{{ $seo['description'] }}">@endif
    <meta name="robots" content="{{ $seo['robots'] }}">
    <link rel="canonical" href="{{ $seo['canonical'] }}">
    <meta property="og:site_name" content="{{ $seo['site_name'] }}">
    <meta property="og:type" content="{{ $seo['type'] === 'product' ? 'website' : $seo['type'] }}">
    <meta property="og:title" content="{{ $seo['title'] }}">
    @if ($seo['description'])<meta property="og:description" content="{{ $seo['description'] }}">@endif
    <meta property="og:url" content="{{ $seo['canonical'] }}">
    <meta property="og:locale" content="en_IN">
    @if ($seo['image'])<meta property="og:image" content="{{ $seo['image'] }}">@endif
    <meta name="twitter:card" content="{{ $seo['image'] ? 'summary_large_image' : 'summary' }}">
    @if (!empty($mk['gsc_verification']))<meta name="google-site-verification" content="{{ $mk['gsc_verification'] }}">@endif
    @if (!empty($mk['bing_verification']))<meta name="msvalidate.01" content="{{ $mk['bing_verification'] }}">@endif
    @if ($seo['schema'])<script type="application/ld+json">{!! $seo['schema'] !!}</script>@endif

    @if (!empty($trk['gtm_id']))
    <script>(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src='https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);})(window,document,'script','dataLayer','{{ $trk['gtm_id'] }}');</script>
    @endif
    @if (!empty($trk['ga4_id']))
    {{-- GA4 "enhanced measurement" counts the in-app page changes (history events) by itself. --}}
    <script async src="https://www.googletagmanager.com/gtag/js?id={{ $trk['ga4_id'] }}"></script>
    <script>window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments);}gtag('js',new Date());gtag('config','{{ $trk['ga4_id'] }}');</script>
    @endif
    @if (!empty($trk['meta_pixel_id']))
    <script>!function(f,b,e,v,n,t,s){if(f.fbq)return;n=f.fbq=function(){n.callMethod?n.callMethod.apply(n,arguments):n.queue.push(arguments)};if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';n.queue=[];t=b.createElement(e);t.async=!0;t.src=v;s=b.getElementsByTagName(e)[0];s.parentNode.insertBefore(t,s)}(window,document,'script','https://connect.facebook.net/en_US/fbevents.js');fbq('init','{{ $trk['meta_pixel_id'] }}');fbq('track','PageView');
    // In-app page changes: count each one after the first load.
    (function(){var first=true;document.addEventListener('inertia:navigate',function(){if(first){first=false;return;}fbq('track','PageView');});})();</script>
    @endif

    @vite(['resources/js/app.js'])
    @inertiaHead
</head>
<body>
    @if (!empty($trk['gtm_id']))<noscript><iframe src="https://www.googletagmanager.com/ns.html?id={{ $trk['gtm_id'] }}" height="0" width="0" style="display:none;visibility:hidden"></iframe></noscript>@endif
    @inertia
</body>
</html>
