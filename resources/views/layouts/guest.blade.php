<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="theme-color" content="#141616">
<meta name="robots" content="noindex">
<link rel="icon" href="/favicon.ico">
<title>@yield('title') · {{ config('hotel.name') }}</title>
<style>
:root{--ink:#1d1f1f;--muted:#6b6f70;--line:#e7e2d6;--bg:#f7f5f0;--gold:#b8924f;--ok:#1a7f37;--warn:#9a6700;--bad:#b42318}
*{box-sizing:border-box}body{margin:0;font-family:Tahoma,"Segoe UI",Arial,sans-serif;background:var(--bg);color:var(--ink);font-size:16px;line-height:1.6}
header{background:#141616;color:#fff;padding:18px 16px;text-align:center}header .brand{color:var(--gold);font-size:22px;font-weight:bold;letter-spacing:.5px}header .sub{color:#cfc8b8;font-size:14px}
main{padding:14px;max-width:620px;margin:0 auto}
.card{background:#fff;border:1px solid var(--line);border-radius:16px;padding:16px;margin-bottom:14px}
.card h2{margin:0 0 8px;font-size:18px}
.muted{color:var(--muted);font-size:14px}
button,.btn{font:inherit;border:0;border-radius:12px;padding:12px 18px;background:var(--gold);color:#fff;cursor:pointer;font-weight:bold;text-decoration:none;display:inline-block;text-align:center}
.btn.wide,button.wide{width:100%}.btn.ghost,button.ghost{background:#fff;color:var(--ink);border:1px solid var(--line);font-weight:normal}
input,select,textarea{font:inherit;padding:11px;border:1px solid var(--line);border-radius:12px;background:#fff;width:100%}
label{display:block;margin:10px 0 4px;font-weight:bold;font-size:15px}
.flash{background:#e3f1ee;border:1px solid var(--ok);padding:12px;border-radius:12px;margin-bottom:14px}
.err{background:#ffebe9;border:1px solid var(--bad);padding:12px;border-radius:12px;margin-bottom:14px}
.tiles{display:grid;grid-template-columns:repeat(3,1fr);gap:10px}
.tile{background:#fff;border:1px solid var(--line);border-radius:16px;padding:14px 6px;text-align:center;cursor:pointer;font-weight:bold;color:var(--ink);text-decoration:none}
.tile b{display:block;font-size:28px;margin-bottom:4px}
.item{display:flex;align-items:center;gap:10px;padding:10px 0;border-bottom:1px dashed var(--line)}.item:last-child{border:0}
.item .n{flex:1}.item input{width:70px;text-align:center}
.req{display:flex;justify-content:space-between;gap:10px;padding:10px 0;border-bottom:1px dashed var(--line)}.req:last-child{border:0}
.st{font-size:13px;font-weight:bold;padding:3px 10px;border-radius:999px;white-space:nowrap;background:#eee;align-self:start}
.st.new{background:#fff4d6;color:var(--warn)}.st.in_progress{background:#e3edff;color:#1d4ed8}.st.delivered{background:#e3f1ee;color:var(--ok)}.st.rejected{background:#ffebe9;color:var(--bad)}
.stars{display:flex;flex-direction:row-reverse;justify-content:center;gap:6px}.stars input{display:none}.stars label{font-size:42px;color:#ddd;cursor:pointer;margin:0}
.stars input:checked~label,.stars label:hover,.stars label:hover~label{color:var(--gold)}
footer{text-align:center;color:var(--muted);font-size:13px;padding:20px}
</style>
</head>
<body>
<header><div class="brand">{{ config('hotel.name') }}</div><div class="sub">@yield('subtitle')</div></header>
<main>
  @if(session('ok'))<div class="flash">{{ session('ok') }}</div>@endif
  @if($errors->any())<div class="err">@foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>@endif
  @yield('content')
</main>
<footer>للتواصل مع الاستقبال: <a href="tel:{{ \App\Models\Setting::get('contact_phone') }}" dir="ltr">{{ \App\Models\Setting::get('contact_phone') }}</a></footer>
</body>
</html>
