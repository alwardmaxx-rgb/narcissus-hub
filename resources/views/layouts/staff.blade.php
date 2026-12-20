<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="theme-color" content="#141616">
<meta name="apple-mobile-web-app-capable" content="yes">
<link rel="manifest" href="/staff.webmanifest">
<link rel="apple-touch-icon" href="/apple-touch-icon.png">
<title>@yield('title') · طاقم نارسس</title>
<style>
:root{--ink:#1d1f1f;--muted:#6b6f70;--line:#e3e0d8;--bg:#f7f5f0;--gold:#b8924f;--ok:#1a7f37;--warn:#9a6700;--bad:#b42318}
*{box-sizing:border-box}body{margin:0;font-family:Tahoma,"Segoe UI",Arial,sans-serif;background:var(--bg);color:var(--ink);font-size:16px;line-height:1.5;padding-bottom:84px}
header{background:#141616;color:#fff;padding:14px 16px calc(14px) ;position:sticky;top:0;z-index:5;display:flex;align-items:center;gap:10px}
header b{flex:1;font-size:18px}header .who{font-size:13px;color:#cfc8b8}
main{padding:12px;max-width:720px;margin:0 auto}
.tabs{display:flex;gap:6px;margin-bottom:12px;overflow-x:auto}.tabs a{flex:1;text-align:center;padding:9px 10px;border-radius:999px;background:#fff;border:1px solid var(--line);color:var(--ink);text-decoration:none;white-space:nowrap;font-size:15px}.tabs a.on{background:var(--gold);border-color:var(--gold);color:#fff;font-weight:bold}
.task{background:#fff;border:1px solid var(--line);border-radius:14px;padding:14px;margin-bottom:10px;border-right:6px solid var(--gold)}
.task.clean{border-right-color:var(--bad)}.task.other{border-right-color:#5b6b7a}.task.in_progress{background:#fffbea}
.task h3{margin:0 0 4px;font-size:17px}.task .meta{color:var(--muted);font-size:14px}
.task .acts{display:flex;gap:8px;margin-top:10px;flex-wrap:wrap}
button,.btn{font:inherit;border:0;border-radius:10px;padding:11px 16px;background:var(--gold);color:#fff;cursor:pointer;font-weight:bold}
button.ok{background:var(--ok)}button.ghost{background:#fff;color:var(--ink);border:1px solid var(--line);font-weight:normal}
select,input{font:inherit;padding:10px;border:1px solid var(--line);border-radius:10px;background:#fff;width:100%}
.flash{background:#e3f1ee;border:1px solid var(--ok);padding:10px 12px;border-radius:10px;margin-bottom:12px}
.err{background:#ffebe9;border:1px solid var(--bad);padding:10px 12px;border-radius:10px;margin-bottom:12px}
.empty{text-align:center;color:var(--muted);padding:40px 10px}
.rooms{display:grid;grid-template-columns:repeat(auto-fill,minmax(150px,1fr));gap:10px}
.room{background:#fff;border:1px solid var(--line);border-radius:14px;padding:12px;border-top:6px solid #ccc}
.room.ready{border-top-color:var(--ok)}.room.dirty{border-top-color:var(--bad)}.room.cleaning{border-top-color:var(--warn)}.room.maintenance{border-top-color:#555}
.room b{font-size:22px}.room .st{font-size:14px;font-weight:bold}.room.ready .st{color:var(--ok)}.room.dirty .st{color:var(--bad)}.room.cleaning .st{color:var(--warn)}
.room .g{font-size:13px;color:var(--muted);margin:6px 0}
nav.bottom{position:fixed;bottom:0;left:0;right:0;background:#fff;border-top:1px solid var(--line);display:flex;padding-bottom:env(safe-area-inset-bottom);z-index:5}
nav.bottom a{flex:1;text-align:center;padding:10px 4px;color:var(--muted);text-decoration:none;font-size:13px}nav.bottom a b{display:block;font-size:20px}nav.bottom a.on{color:var(--gold);font-weight:bold}
details{background:#fff;border:1px solid var(--line);border-radius:14px;padding:12px;margin-bottom:12px}details summary{font-weight:bold;cursor:pointer}
#notify{display:none;margin-bottom:12px;width:100%}
</style>
</head>
<body>
<header><b>طاقم نارسس</b><span class="who">{{ auth()->user()->name }} · {{ \App\Models\User::ROLES[auth()->user()->role] ?? '' }}</span></header>
<main>
  <button id="notify" class="ghost">🔔 فعّل التنبيهات على هذا الجوال</button>
  @if(session('ok'))<div class="flash">{{ session('ok') }}</div>@endif
  @if($errors->any())<div class="err">@foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>@endif
  @yield('content')
</main>
<nav class="bottom">
  @if(auth()->user()->hasPermission('staff.app'))<a href="{{ route('staff.tasks') }}" @class(['on' => request()->routeIs('staff.tasks')])><b>✓</b>المهام</a>@endif
  <a href="{{ route('staff.requests') }}" @class(['on' => request()->routeIs('staff.requests')])><b>🛎️</b>الطلبات @php($openReq = \App\Models\ServiceRequest::where('status', 'new')->count())@if($openReq)<span style="background:var(--bad);color:#fff;border-radius:999px;padding:0 7px;font-size:12px">{{ $openReq }}</span>@endif</a>
  @if(auth()->user()->hasPermission('staff.app'))<a href="{{ route('staff.rooms') }}" @class(['on' => request()->routeIs('staff.rooms')])><b>▦</b>الغرف</a>@endif
  @if(auth()->user()->hasPermission('admin.panel'))<a href="{{ route('admin.dashboard') }}"><b>⌂</b>اللوحة</a>@endif
  <form method="post" action="{{ route('admin.logout') }}" style="flex:1;display:flex">@csrf<button style="flex:1;background:none;color:var(--muted);font-weight:normal;font-size:13px;padding:10px 4px"><b style="display:block;font-size:20px">↩</b>خروج</button></form>
</nav>
<script>
// New-task alerts: polls every 30 s while the app is open and shows a phone notification + sound.
(function () {
  if ('serviceWorker' in navigator) navigator.serviceWorker.register('/staff-sw.js', {scope: '/staff'}).catch(function () {});
  var btn = document.getElementById('notify');
  if ('Notification' in window && Notification.permission === 'default') {
    btn.style.display = 'block';
    btn.onclick = function () { Notification.requestPermission().then(function () { btn.style.display = 'none'; }); };
  }
  if (!{{ auth()->user()->hasPermission('staff.app') ? 'true' : 'false' }}) return;
  var last = +(localStorage.getItem('staffLastTask') || 0);
  var lastReq = +(localStorage.getItem('staffLastRequest') || 0);
  function beep() { try { var c = new AudioContext(), o = c.createOscillator(); o.frequency.value = 880; o.connect(c.destination); o.start(); setTimeout(function () { o.stop(); }, 300); } catch (e) {} }
  function check(first) {
    fetch('{{ route('staff.feed') }}', {headers: {Accept: 'application/json'}, credentials: 'same-origin'}).then(function (r) { return r.ok ? r.json() : null; }).then(function (f) {
      if (!f) return;
      document.title = (f.open ? '(' + f.open + ') ' : '') + document.title.replace(/^\(\d+\) /, '');
      if (f.latest_id > last) {
        if (!first || last) {
          beep();
          if ('Notification' in window && Notification.permission === 'granted' && navigator.serviceWorker) {
            navigator.serviceWorker.ready.then(function (sw) { sw.showNotification('مهمة جديدة', {body: f.latest_title || '', icon: '/assets/img/icon-192.png', tag: 'task'}); });
          }
          if (!first && location.pathname === '{{ parse_url(route('staff.tasks'), PHP_URL_PATH) }}') setTimeout(function () { location.reload(); }, 1500);
        }
        last = f.latest_id; localStorage.setItem('staffLastTask', last);
      }
      if (f.latest_request_id > lastReq) {
        if (!first || lastReq) {
          beep();
          if ('Notification' in window && Notification.permission === 'granted' && navigator.serviceWorker) {
            navigator.serviceWorker.ready.then(function (sw) { sw.showNotification('🛎️ طلب من ضيف', {body: f.latest_request || '', icon: '/assets/img/icon-192.png', tag: 'request'}); });
          }
          if (!first && location.pathname === '{{ parse_url(route('staff.requests'), PHP_URL_PATH) }}') setTimeout(function () { location.reload(); }, 1500);
        }
        lastReq = f.latest_request_id; localStorage.setItem('staffLastRequest', lastReq);
      }
    }).catch(function () {});
  }
  check(true); setInterval(check, 30000);
})();
</script>
</body>
</html>
