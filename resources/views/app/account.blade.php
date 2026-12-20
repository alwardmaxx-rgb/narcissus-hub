@extends('layouts.app')
@section('title', 'حسابي')
@section('content')
@php($sections = \App\Support\StaffApp::sections($user))
<div class="card">
  <div class="row"><div class="room sm">{{ mb_substr($user->name, 0, 1) }}<small>&nbsp;</small></div>
    <div class="grow"><b style="font-size:17px">{{ $user->name }}</b><div class="muted">{{ \App\Models\User::ROLES[$user->role] ?? $user->role }} · <span class="ltr">{{ $user->email }}</span></div></div></div>
</div>

<h3 class="sec">أقسامي</h3>
<div class="card" style="padding:4px 14px">
  @foreach($sections as $s)
    <a href="{{ route($s['route']) }}" class="row" style="padding:12px 0;@if(! $loop->last)border-bottom:1px solid var(--line);@endif"><b style="width:28px">{{ $s['icon'] }}</b><span class="grow">{{ $s['label'] }}</span><span class="muted">‹</span></a>
  @endforeach
</div>

<h3 class="sec">الإشعارات</h3>
<div class="card" id="notif">
  <div class="muted" id="notif-state">الإشعارات تعمل داخل تطبيق «طاقم نارسس» على الجوال: يفحص التطبيق كل 30 ثانية ويرن عند وصول جديد يخص قسمك.</div>
  <div class="btns" id="notif-btns" hidden>
    <button type="button" class="b-gh" onclick="NarcissusApp.testNotification()">🔔 تجربة صوت التنبيه</button>
    <button type="button" class="b-gh" onclick="NarcissusApp.openNotificationSettings()">إعدادات الإشعارات</button>
  </div>
  <button type="button" class="b-gh" id="battery" hidden style="margin-top:8px" onclick="NarcissusApp.askBatteryExemption()">⚡ السماح بالعمل في الخلفية (مهم لوصول التنبيهات)</button>
</div>

<form method="post" action="{{ route('admin.logout') }}" class="logout">@csrf
  <button class="b-bad">تسجيل الخروج من هذا الجوال</button>
</form>
<div class="muted" style="text-align:center">بعد الخروج تتوقف تنبيهات هذا الجوال.</div>
<script>
if (window.NarcissusApp) {
  document.getElementById('notif-btns').hidden = false;
  document.getElementById('notif-state').textContent = NarcissusApp.statusText();
  if (!NarcissusApp.batteryExempt()) document.getElementById('battery').hidden = false;
}
</script>
@endsection
