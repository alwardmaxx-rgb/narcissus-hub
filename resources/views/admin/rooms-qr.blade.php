<!DOCTYPE html>
<html lang="ar" dir="rtl"><head><meta charset="utf-8"><title>أكواد QR للغرف</title>
<style>
body{font-family:Tahoma,Arial,sans-serif;margin:0;padding:16px;color:#1d1f1f}
.bar{display:flex;gap:10px;align-items:center;margin-bottom:14px}.bar button{padding:10px 18px;border:0;border-radius:10px;background:#b8924f;color:#fff;font:inherit;cursor:pointer}
.grid{display:grid;grid-template-columns:repeat(3,1fr);gap:12px}
.card{border:2px solid #b8924f;border-radius:16px;padding:14px;text-align:center;break-inside:avoid;page-break-inside:avoid}
.card .h{color:#b8924f;font-weight:bold;font-size:18px}.card .n{font-size:30px;font-weight:bold;margin:4px 0}
.card img{width:100%;max-width:200px}.card p{margin:6px 0 0;font-size:14px}
@media print{.bar{display:none}body{padding:0}}
</style></head>
<body>
<div class="bar"><button onclick="print()">🖨️ طباعة</button><a href="{{ route('admin.services') }}">رجوع</a><span style="color:#6b6f70">ضع كل بطاقة في غرفتها. الكود ثابت للغرفة ويفتح صفحة الضيف المقيم فيها اليوم.</span></div>
@foreach($facilities as $facility)
<div class="grid">
  @foreach($facility->rooms as $room)
  <div class="card">
    <div class="h">{{ config('hotel.name') }}</div>
    <div class="n">{{ $room->number }}</div>
    <img src="{{ $codes[$room->id] }}" alt="QR {{ $room->number }}">
    <p><b>امسح الكود لطلب خدمة الغرف</b><br>طعام · مناشف وتنظيف · صيانة · تمديد الإقامة</p>
  </div>
  @endforeach
</div>
@endforeach
@if($facilities->isEmpty())<p>لا توجد غرف. أضف أرقام الغرف من صفحة «الغرف» أولاً.</p>@endif
</body></html>
