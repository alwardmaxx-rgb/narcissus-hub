<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>@yield('title', config('hotel.name'))</title>
<style>
:root{--ink:#1f2328;--muted:#656d76;--line:#d8dee4;--bg:#f6f8fa;--accent:#0f6b5c;--accent-soft:#e3f1ee;--warn:#9a6700;--bad:#b42318;--ok:#1a7f37}
*{box-sizing:border-box}body{margin:0;font-family:Tahoma,"Segoe UI",Arial,sans-serif;color:var(--ink);background:var(--bg);font-size:15px;line-height:1.6}
a{color:var(--accent)}header.top{background:#fff;border-bottom:1px solid var(--line);padding:10px 20px;display:flex;gap:18px;align-items:center;flex-wrap:wrap}
header.top strong{font-size:17px}header.top nav a{margin-left:14px;text-decoration:none}header.top nav a.on{font-weight:bold;text-decoration:underline}
main{max-width:1100px;margin:20px auto;padding:0 16px}.card{background:#fff;border:1px solid var(--line);border-radius:10px;padding:18px;margin-bottom:16px}
table{width:100%;border-collapse:collapse;background:#fff}th,td{border-bottom:1px solid var(--line);padding:8px;text-align:right;vertical-align:top}th{background:#f0f3f6;font-weight:600}
input,select,textarea{font:inherit;padding:8px;border:1px solid var(--line);border-radius:6px;width:100%}label{display:block;margin:8px 0 4px;color:var(--muted);font-size:14px}
button,.btn{font:inherit;background:var(--accent);color:#fff;border:0;border-radius:6px;padding:8px 16px;cursor:pointer;text-decoration:none;display:inline-block}
button.secondary{background:#fff;color:var(--ink);border:1px solid var(--line)}button.danger{background:var(--bad)}
.grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:12px}.muted{color:var(--muted)}
.badge{display:inline-block;padding:1px 8px;border-radius:10px;font-size:13px;background:#eef1f4}.badge.confirmed{background:#dafbe1;color:var(--ok)}
.badge.under_review,.badge.awaiting_confirmation,.badge.pending_payment{background:#fff8c5;color:var(--warn)}.badge.cancelled,.badge.expired,.badge.rejected{background:#ffebe9;color:var(--bad)}
.flash{background:var(--accent-soft);border:1px solid var(--accent);padding:10px;border-radius:8px;margin-bottom:12px}.errors{background:#ffebe9;border:1px solid var(--bad);padding:10px;border-radius:8px;margin-bottom:12px}
.row{display:flex;gap:8px;align-items:end;flex-wrap:wrap}.row>*{flex:1}
.stats{display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:12px;margin:16px 0}
.stat{background:#fff;border:1px solid var(--line);border-radius:10px;padding:14px;text-decoration:none;color:var(--ink)}.stat b{display:block;font-size:26px}.stat span{color:var(--muted);font-size:14px}
.stat.warn{border-color:var(--warn);background:#fff8c5}
.bar{height:10px;background:#eef1f4;border-radius:6px;overflow:hidden}.bar i{display:block;height:100%;background:var(--accent)}
table.cal{min-width:900px}table.cal td,table.cal th{text-align:center;padding:6px 4px;font-size:14px}table.cal td:first-child,table.cal th:first-child{text-align:right;min-width:150px}
table.cal td.free{background:#dafbe1}table.cal td.some{background:#fff8c5}table.cal td.full{background:#ffebe9}table.cal th.today{background:var(--accent-soft)}table.cal th.wkend{color:var(--bad)}
table.cal a{text-decoration:none;font-weight:bold;color:var(--ink)}table.cal a.add{display:block;font-weight:normal;color:var(--accent);font-size:12px}
a.btn.secondary-link{background:#fff;color:var(--ink);border:1px solid var(--line)}
@media (max-width:700px){header.top nav a{display:inline-block;margin:4px 0 4px 12px}}
</style>
</head>
<body>
@yield('body')
</body>
</html>
