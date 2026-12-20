<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>انتظر قليلاً</title>
<style>
body{margin:0;min-height:100vh;display:flex;align-items:center;justify-content:center;background:#f7f5f0;color:#1d1f1f;font-family:Tahoma,"Segoe UI",sans-serif;text-align:center;padding:24px}
.box{max-width:360px}b{display:block;font-size:44px;margin-bottom:8px}h1{font-size:20px;margin:0 0 8px}p{color:#6b6f70;line-height:1.7}
a{display:inline-block;margin-top:14px;background:#b8924f;color:#fff;text-decoration:none;border-radius:12px;padding:12px 22px;font-weight:bold}
</style>
</head>
<body>
<div class="box">
  <b>⏳</b>
  <h1>طلبات كثيرة في وقت قصير</h1>
  <p>انتظر دقيقة واحدة ثم أعد المحاولة.</p>
  <a href="{{ url()->previous() !== url()->current() ? url()->previous() : url('/') }}" id="again">إعادة المحاولة</a>
</div>
<script>setTimeout(function () { var a = document.getElementById('again'); a.textContent = 'إعادة المحاولة الآن'; }, 60000);</script>
</body>
</html>
