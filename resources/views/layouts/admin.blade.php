@extends('layouts.base')
@php
  $me = auth()->user();
  $may = fn (string $ability) => $me->hasPermission($ability);
  // [permission, route, active pattern, icon, label, count, count is an alert]
  $menu = [
    '' => [
      ['admin.panel', 'admin.dashboard', 'admin.dashboard', 'home', 'الرئيسية'],
    ],
    'الحجوزات' => [
      ['admin.panel', 'admin.bookings', 'admin.bookings*', 'bookings', 'الحجوزات', fn () => $may('bookings.manage') ? \App\Models\Booking::where('status', \App\Enums\BookingStatus::AwaitingConfirmation)->count() : 0],
      ['admin.panel', 'admin.calendar', 'admin.calendar', 'calendar', 'التقويم'],
      ['payments.review', 'admin.payments', 'admin.payments*', 'payments', 'مراجعة الدفع', fn () => \App\Models\Payment::where('status', 'submitted')->count()],
    ],
    'الضيوف' => [
      ['bookings.manage', 'admin.guests', 'admin.guests*', 'guests', 'الضيوف والنقاط'],
      ['bookings.manage', 'admin.occasions', 'admin.occasions*', 'occasion', 'المناسبات'],
      ['bookings.manage', 'admin.reviews', 'admin.reviews', 'star', 'التقييمات', fn () => \App\Models\Review::whereNull('seen_at')->where('rating', '<=', 3)->count(), true],
    ],
    'التشغيل' => [
      ['requests.handle', 'staff.requests', 'staff.requests', 'bell', 'طلبات الغرف', fn () => \App\Models\ServiceRequest::where('status', 'new')->count()],
      ['staff.app', 'staff.tasks', 'staff.tasks', 'staff', 'تطبيق الطاقم'],
      ['orders.manage', 'admin.orders', 'admin.orders*', 'orders', 'طلبات المطعم', fn () => \App\Models\MenuOrder::where('status', 'new')->count()],
      ['menu.manage', 'admin.menu', 'admin.menu*', 'menu', 'المنيو'],
    ],
    'الفندق والأسعار' => [
      ['settings.manage', 'admin.facilities', 'admin.facilities*', 'facility', 'المرافق والأسعار'],
      ['settings.manage', 'admin.rooms', 'admin.rooms', 'rooms', 'الغرف'],
      ['settings.manage', 'admin.services', 'admin.services*', 'services', 'قائمة خدمة الغرف'],
      ['settings.manage', 'admin.wallets', 'admin.wallets*', 'wallet', 'المحافظ'],
    ],
    'الرسائل والتسويق' => [
      ['settings.manage', 'admin.campaigns', 'admin.campaigns*', 'campaign', 'الحملات'],
      ['settings.manage', 'admin.templates', 'admin.templates*', 'templates', 'نصوص الرسائل'],
      ['settings.manage', 'admin.sms', 'admin.sms*', 'sms', 'سجل الرسائل'],
    ],
    'الإعدادات' => [
      ['settings.manage', 'admin.website', 'admin.website*', 'website', 'إدارة الموقع'],
      ['settings.manage', 'admin.users', 'admin.users*', 'user', 'المستخدمون'],
      ['settings.manage', 'admin.integrations', 'admin.integrations*', 'plug', 'الربط'],
    ],
  ];
@endphp
@section('body')
<div class="shell">
  <aside class="side" id="side">
    <a class="brand" href="{{ route($me->homeRoute()) }}"><img src="/assets/img/mark-light.svg" alt=""><span><b>{{ config('hotel.name') }}</b><small>لوحة الإدارة</small></span></a>
    <nav aria-label="القائمة الرئيسية">
      @foreach($menu as $group => $links)
        @php($links = array_filter($links, fn ($l) => $may($l[0])))
        @if($group && $links)<div class="group">{{ $group }}</div>@endif
        @foreach($links as $l)
          @php($count = isset($l[5]) ? $l[5]() : 0)
          <a href="{{ route($l[1]) }}" @class(['on' => request()->routeIs($l[2])]) @if(request()->routeIs($l[2])) aria-current="page" @endif>@icon($l[3]){{ $l[4] }}@if($count)<span @class(['count', 'alert' => $l[6] ?? false])>{{ $count }}</span>@endif</a>
        @endforeach
      @endforeach
    </nav>
    <form class="me" method="post" action="{{ route('admin.logout') }}">@csrf
      <span class="avatar">{{ mb_substr($me->name, 0, 1) }}</span>
      <div><b>{{ $me->name }}</b><small>{{ \App\Models\User::ROLES[$me->role] ?? $me->role }}</small></div>
      <button title="خروج" aria-label="تسجيل الخروج">@icon('logout')</button>
    </form>
  </aside>
  <div class="scrim" id="scrim"></div>
  <div class="page">
    <header class="topbar">
      <button type="button" class="icon-btn" id="menu-open" aria-label="فتح القائمة" aria-expanded="false" aria-controls="side">@icon('menubar')</button>
      <h1>@yield('title')</h1>
      @if($may('admin.panel'))
      <form class="find" method="get" action="{{ route('admin.bookings') }}" role="search">@icon('search')<input name="q" type="search" placeholder="ابحث عن حجز أو اسم أو جوال" aria-label="بحث في الحجوزات"></form>
      @endif
      <a class="icon-btn site" href="/" target="_blank" title="عرض الموقع" aria-label="عرض الموقع">@icon('external')</a>
      @if($may('bookings.manage') && !request()->routeIs('admin.bookings.create'))
      <a class="btn new" href="{{ route('admin.bookings.create') }}" aria-label="حجز جديد">@icon('plus')<span>حجز جديد</span></a>
      @endif
    </header>
    <main>
      @if(session('ok'))<div class="flash" role="status">@icon('check')<div>{{ session('ok') }}</div></div>@endif
      @if($errors->any())<div class="errors" role="alert">@icon('alert')<div>@foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div></div>@endif
      @yield('content')
    </main>
  </div>
</div>
@endsection
