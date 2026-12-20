<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="theme-color" content="#141616">
<title>تسجيل الدخول · طاقم نارسس</title>
@include('app.partials.style')
<style>
body{padding:0;min-height:100vh;background:linear-gradient(180deg,var(--ink) 0 44%,var(--bg) 44%)}
.wrap{max-width:420px;margin:0 auto;padding:calc(50px + env(safe-area-inset-top)) 22px 30px;display:flex;flex-direction:column;align-items:center;gap:8px}
.wrap img{width:104px}.wrap h1{color:#fff;font-size:24px;margin:6px 0 0}.wrap .sub{color:var(--gold2);font-size:13px;margin-bottom:26px}
.card{width:100%;padding:20px;display:flex;flex-direction:column;gap:12px}
.chk{display:flex;align-items:center;gap:8px;color:var(--muted);font-size:14px}.chk input{width:20px;height:20px;accent-color:var(--gold)}
</style>
</head>
<body>
<div class="wrap">
  <img src="/assets/img/mark-light.svg" alt="">
  <h1>طاقم نارسس</h1>
  <div class="sub">تطبيق موظفي فندق نارسس</div>
  <form class="card" method="post" action="{{ route('admin.login.submit') }}">@csrf
    <b style="font-size:18px">تسجيل الدخول</b>
    @if($errors->any())<div class="err">{{ $errors->first() }}</div>@endif
    <input name="email" type="email" inputmode="email" autocomplete="username" placeholder="البريد الإلكتروني" value="{{ old('email') }}" required>
    <input name="password" type="password" autocomplete="current-password" placeholder="كلمة المرور" required>
    <label class="chk"><input type="checkbox" name="remember" value="1" checked> ابقَ مسجلاً على هذا الجوال</label>
    <button>دخول</button>
    <div class="muted" style="text-align:center">يفتح التطبيق قسمك فقط حسب صلاحيتك</div>
  </form>
</div>
</body>
</html>
