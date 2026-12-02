<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
@php
    $storeSettings = \App\Models\SiteSetting::current();
    $storeFavicon = $storeSettings['favicon'] ?? null;
    $leather = $storeSettings['leather_catalog_installed'] ?? false;
    $greenbelt = $storeSettings['greenbelt_installed'] ?? false;
@endphp
<meta name="theme-color" content="{{ $greenbelt ? '#123b2b' : ($leather ? '#392720' : '#102447') }}">
<link rel="manifest" href="{{ route('storefront.manifest') }}">
<link rel="apple-touch-icon" href="{{ asset($greenbelt ? 'assets/greenbelt/icon.svg' : ($leather ? 'assets/chowdhury-leather/icon-192.png' : 'assets/pwa/icon-180.png')) }}">
<meta name="storefront-service-worker" content="{{ url('storefront-sw.js') }}">
@if($storeFavicon)
<link rel="icon" href="{{ $storeFavicon }}">
@endif
@php($productSeo = $page['props']['productSeo'] ?? null)
<meta inertia="description" name="description" content="{{ $productSeo['description'] ?? (($page['props']['storeSettings']['company_name'] ?? 'Store').' — Explore our latest collections.') }}">
@if($productSeo)
<title inertia>{{ $productSeo['title'] }}</title>
<link inertia="canonical" rel="canonical" href="{{ $productSeo['url'] }}">
<meta inertia="og:type" property="og:type" content="product">
<meta inertia="og:title" property="og:title" content="{{ $productSeo['title'] }}">
<meta inertia="og:description" property="og:description" content="{{ $productSeo['description'] }}">
<meta inertia="og:url" property="og:url" content="{{ $productSeo['url'] }}">
@if($productSeo['image'])
<meta inertia="og:image" property="og:image" content="{{ $productSeo['image'] }}">
@endif
<meta inertia="twitter:card" name="twitter:card" content="{{ $productSeo['image'] ? 'summary_large_image' : 'summary' }}">
@endif
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="preload" href="{{ asset('assets/fonts/hind-siliguri/bengali-600.woff2') }}" as="font" type="font/woff2" crossorigin>
<link rel="preload" href="{{ asset('assets/fonts/hind-siliguri/bengali-700.woff2') }}" as="font" type="font/woff2" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Figtree:wght@400;500;600;700;800&family=Noto+Sans+Bengali:wght@400;500;600;700;800;900&family=Montserrat:wght@400;500;600;700&family=Cormorant+Garamond:ital,wght@0,500;0,600;1,500&display=swap" rel="stylesheet">
@vite('resources/js/storefront.js')
<link rel="stylesheet" href="{{ asset('assets/css/main.css') }}">
@inertiaHead
</head>
<body>@inertia</body>
</html>
