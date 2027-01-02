@php($v = fn ($file) => '/assets/'.$file.'?v='.@filemtime(public_path('assets/'.$file)))
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<meta name="robots" content="noindex">
<meta name="theme-color" content="#141616">
<title>@yield('title', config('hotel.name')) · {{ config('hotel.name') }}</title>
<link rel="icon" href="/favicon.ico" sizes="any"><link rel="icon" type="image/svg+xml" href="/assets/img/mark.svg">
<link rel="stylesheet" href="{{ $v('css/admin.css') }}">
</head>
<body>
@yield('body')
<script src="{{ $v('js/admin.js') }}" defer></script>
</body>
</html>
