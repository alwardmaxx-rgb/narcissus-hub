<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<title>@yield('title')</title>
<meta name="description" content="@yield('description')">
<link rel="canonical" href="https://narcissussanaa.net@yield('path', '/')">
<meta name="robots" content="index,follow,max-image-preview:large">
<meta name="theme-color" content="#141616">
<meta property="og:type" content="website"><meta property="og:site_name" content="فندق ومنتجع نارسس صنعاء">
<meta property="og:locale" content="ar_YE">
<meta property="og:title" content="@yield('title')"><meta property="og:description" content="@yield('description')">
<meta property="og:url" content="https://narcissussanaa.net@yield('path', '/')"><meta property="og:image" content="https://narcissussanaa.net/assets/img/og.jpg">
<meta property="og:image:width" content="1200"><meta property="og:image:height" content="630">
<link rel="icon" href="/favicon.ico" sizes="any"><link rel="icon" type="image/svg+xml" href="/assets/img/mark.svg"><link rel="apple-touch-icon" href="/apple-touch-icon.png">
<link rel="manifest" href="/site.webmanifest">
<link rel="preload" href="/assets/fonts/tajawal-arabic-400-normal.woff2" as="font" type="font/woff2" crossorigin>
<link rel="preload" href="/assets/fonts/amiri-arabic-700-normal.woff2" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="/assets/css/site.css?v=1">
@stack('head')
</head>
<body>
@include('site.header')
<main id="main">
@yield('main')
</main>
@include('site.footer')
<script src="/assets/js/site.js?v=2" defer></script>
@stack('scripts')
</body>
</html>
