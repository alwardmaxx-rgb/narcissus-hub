@extends('layouts.base')
@section('body')
<header class="top">
  <strong>{{ config('hotel.name') }} · لوحة الإدارة</strong>
  <nav>
    <a href="{{ route('admin.bookings') }}" @class(['on' => request()->routeIs('admin.bookings*')])>الحجوزات</a>
    @if(auth()->user()->hasPermission('payments.review'))
      <a href="{{ route('admin.payments') }}" @class(['on' => request()->routeIs('admin.payments*')])>مراجعة الدفع
        @php($pending = \App\Models\Payment::where('status','submitted')->count())
        @if($pending)<span class="badge pending_payment">{{ $pending }}</span>@endif
      </a>
    @endif
    @if(auth()->user()->hasPermission('settings.manage'))
      <a href="{{ route('admin.facilities') }}" @class(['on' => request()->routeIs('admin.facilities*')])>المرافق والأسعار</a>
      <a href="{{ route('admin.wallets') }}" @class(['on' => request()->routeIs('admin.wallets*')])>المحافظ</a>
      <a href="{{ route('admin.users') }}" @class(['on' => request()->routeIs('admin.users*')])>المستخدمون</a>
      <a href="{{ route('admin.sms') }}" @class(['on' => request()->routeIs('admin.sms*')])>سجل الرسائل</a>
    @endif
  </nav>
  <form method="post" action="{{ route('admin.logout') }}" style="margin-right:auto">@csrf
    <span class="muted">{{ auth()->user()->name }} ({{ \App\Models\User::ROLES[auth()->user()->role] ?? auth()->user()->role }})</span>
    <button class="secondary">خروج</button>
  </form>
</header>
<main>
  @if(session('ok'))<div class="flash">{{ session('ok') }}</div>@endif
  @if($errors->any())<div class="errors">@foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>@endif
  @yield('content')
</main>
@endsection
