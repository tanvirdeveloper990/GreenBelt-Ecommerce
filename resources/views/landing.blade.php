<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
@php
    $seo = $landingSeo ?? [];
    $fonts = collect($landingFonts ?? [])->filter(fn ($font) => preg_match('/^[A-Za-z0-9 ]{2,60}$/', $font))->unique()->take(8);
    $tracking = $landingTracking ?? [];
    $scripts = $landingScripts ?? [];
@endphp
<title inertia>{{ $seo['title'] ?? 'Landing page' }}</title>
@if(!empty($seo['favicon']))<link rel="icon" href="{{ $seo['favicon'] }}">@endif
@if(!empty($seo['description']))<meta name="description" content="{{ $seo['description'] }}">@endif
@if(!empty($seo['keywords']))<meta name="keywords" content="{{ $seo['keywords'] }}">@endif
<meta name="robots" content="{{ $seo['robots'] ?? 'index,follow' }}">
@if(!empty($seo['canonical']))<link rel="canonical" href="{{ $seo['canonical'] }}">@endif
<meta property="og:type" content="website">
<meta property="og:title" content="{{ $seo['ogTitle'] ?? '' }}">
@if(!empty($seo['ogDescription']))<meta property="og:description" content="{{ $seo['ogDescription'] }}">@endif
@if(!empty($seo['canonical']))<meta property="og:url" content="{{ $seo['canonical'] }}">@endif
@if(!empty($seo['siteName']))<meta property="og:site_name" content="{{ $seo['siteName'] }}">@endif
@if(!empty($seo['ogImage']))
<meta property="og:image" content="{{ $seo['ogImage'] }}">
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:image" content="{{ $seo['ogImage'] }}">
@endif
<meta name="twitter:title" content="{{ $seo['ogTitle'] ?? '' }}">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
@if($fonts->isNotEmpty())
<link href="https://fonts.googleapis.com/css2?{{ $fonts->map(fn ($font) => 'family='.str_replace(' ', '+', $font).':ital,wght@0,300;0,400;0,500;0,600;0,700;0,800;1,400')->implode('&') }}&display=swap" rel="stylesheet">
@endif
@if(!empty($landingCustomFonts))
<style>
@foreach($landingCustomFonts as $font)
@font-face{font-family:"{{ $font['family'] }}";src:url("{{ $font['url'] }}");font-display:swap}
@endforeach
</style>
@endif
@if(!empty($tracking['gtmId']))
<script>(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src='https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);})(window,document,'script','dataLayer',@json($tracking['gtmId']));</script>
@endif
@if(!empty($tracking['gaId']))
<script async src="https://www.googletagmanager.com/gtag/js?id={{ $tracking['gaId'] }}"></script>
<script>window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments);}gtag('js',new Date());gtag('config',@json($tracking['gaId']));</script>
@endif
@if(!empty($tracking['fbPixelId']))
<script>!function(f,b,e,v,n,t,s){if(f.fbq)return;n=f.fbq=function(){n.callMethod?n.callMethod.apply(n,arguments):n.queue.push(arguments)};if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';n.queue=[];t=b.createElement(e);t.async=!0;t.src=v;s=b.getElementsByTagName(e)[0];s.parentNode.insertBefore(t,s)}(window,document,'script','https://connect.facebook.net/en_US/fbevents.js');fbq('init',@json($tracking['fbPixelId']));fbq('track','PageView');</script>
@endif
{{-- Admin-authorised scripts (only users with the landing_pages.scripts permission can save these). --}}
{!! $scripts['headScripts'] ?? '' !!}
@vite('resources/js/landing.js')
@inertiaHead
</head>
<body>
@if(!empty($tracking['gtmId']))<noscript><iframe src="https://www.googletagmanager.com/ns.html?id={{ $tracking['gtmId'] }}" height="0" width="0" style="display:none;visibility:hidden"></iframe></noscript>@endif
@inertia
{!! $scripts['bodyScripts'] ?? '' !!}
@if(!empty($scripts['customJs']))
<script>
{!! str_ireplace('</script', '<\/script', $scripts['customJs']) !!}
</script>
@endif
</body>
</html>
