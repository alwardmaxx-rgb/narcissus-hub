@php
  $u = auth()->user();
  $sections = \App\Support\StaffApp::sections($u);
  $badges = [
    'admin.payments' => $u->hasPermission('payments.review') ? \App\Models\Payment::where('status', 'submitted')->count() : 0,
    'admin.orders' => $u->hasPermission('orders.manage') ? \App\Models\MenuOrder::where('status', 'new')->count() : 0,
    'staff.requests' => $u->hasPermission('requests.handle') ? \App\Models\ServiceRequest::where('status', 'new')->when(! $u->hasPermission('bookings.manage'), fn ($q) => $q->whereNotIn('type', ['extend', 'late_checkout']))->count() : 0,
  ];
  $waiting = array_sum($badges);
  $nav = array_slice($sections, 0, 4);
@endphp
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="csrf-token" content="{{ csrf_token() }}">
<meta name="theme-color" content="#141616">
<title>@yield('title') · طاقم نارسس</title>
@include('app.partials.style')
</head>
<body>
<header class="hd">
  <img src="/assets/img/mark-light.svg" alt="">
  <div class="t"><b>@yield('title')</b><small>{{ $u->name }} · {{ \App\Models\User::ROLES[$u->role] ?? $u->role }}</small></div>
  <a class="bell" href="{{ route('app.home') }}" aria-label="بانتظارك">🔔@if($waiting)<i>{{ $waiting }}</i>@endif</a>
</header>
<main class="body">
  @if(session('ok'))<div class="flash">✓ {{ session('ok') }}</div>@endif
  @if($errors->any())<div class="err">@foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>@endif
  @yield('content')
</main>
<nav class="nav">
  @foreach($nav as $s)
    <a href="{{ route($s['route']) }}" @class(['on' => request()->routeIs($s['match'])])><b>{{ $s['icon'] }}@if(($badges[$s['route']] ?? 0) > 0)<span class="n">{{ $badges[$s['route']] }}</span>@endif</b>{{ $s['label'] }}</a>
  @endforeach
  <a href="{{ route('app.account') }}" @class(['on' => request()->routeIs('app.account')])><b>⚙︎</b>حسابي</a>
</nav>
<script>
(function () {
  var csrf = document.querySelector('meta[name=csrf-token]').content;
  // Give the phone its key for notifications (once, right after signing in).
  if (window.NarcissusApp && !NarcissusApp.hasToken()) {
    fetch('{{ route('app.token') }}', {method: 'POST', credentials: 'same-origin',
      headers: {'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf},
      body: JSON.stringify({device: NarcissusApp.deviceName()})})
      .then(function (r) { return r.ok ? r.json() : null; })
      .then(function (d) { if (d && d.token) NarcissusApp.setToken(d.token, d.name, d.role); })
      .catch(function () {});
  }
  // Signing out also switches the phone's notifications off.
  document.querySelectorAll('form.logout').forEach(function (f) {
    f.addEventListener('submit', function () { if (window.NarcissusApp) NarcissusApp.signedOut(); });
  });
  // Keep the list fresh while the screen is open (not while typing).
  setInterval(function () {
    var a = document.activeElement;
    if (document.visibilityState === 'visible' && !(a && /INPUT|SELECT|TEXTAREA/.test(a.tagName)) && !document.querySelector('details[open]')) location.reload();
  }, 60000);
  // Prevent a double tap from sending a form twice.
  document.querySelectorAll('form').forEach(function (f) {
    f.addEventListener('submit', function () { setTimeout(function () { f.querySelectorAll('button').forEach(function (b) { b.disabled = true; }); }, 0); });
  });
})();
window.appRefresh = function () { location.reload(); };
</script>
</body>
</html>
