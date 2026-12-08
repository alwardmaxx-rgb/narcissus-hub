@extends('layouts.admin')
@section('title', 'إدارة الموقع')
@section('content')
<form method="post" action="{{ route('admin.website.update') }}">@csrf
<div class="card">
  <h3 style="margin-top:0">الحجز من الموقع</h3>
  <label style="color:inherit"><input type="hidden" name="online_booking" value="0"><input type="checkbox" name="online_booking" value="1" style="width:auto" @checked($s['online_booking']==='1')> الحجز والدفع من الموقع مفعّل</label>
  <p class="muted">عند الإيقاف تعرض صفحة الحجز رسالة بالتواصل عبر واتساب والهاتف، ولا تُقبل حجوزات جديدة من الموقع.</p>
  <label>ملاحظة تظهر أعلى صفحة الحجز (اختياري)</label>
  <textarea name="booking_notice" rows="2" placeholder="مثال: الشاليهات محجوزة بالكامل أيام العيد.">{{ old('booking_notice', $s['booking_notice']) }}</textarea>
</div>

<div class="card">
  <h3 style="margin-top:0">شريط الإعلان أعلى كل صفحات الموقع</h3>
  <label style="color:inherit"><input type="hidden" name="announcement_enabled" value="0"><input type="checkbox" name="announcement_enabled" value="1" style="width:auto" @checked($s['announcement_enabled']==='1')> إظهار الشريط</label>
  <div class="grid">
    <div><label>نص الإعلان</label><input name="announcement_text" maxlength="200" value="{{ old('announcement_text', $s['announcement_text']) }}" placeholder="مثال: خصم 20% على الشاليهات طوال ديسمبر"></div>
    <div><label>رابط عند الضغط (اختياري)</label><input name="announcement_link" dir="ltr" value="{{ old('announcement_link', $s['announcement_link']) }}" placeholder="/offers/"></div>
  </div>
</div>

<div class="card" id="occasions">
  <h3 style="margin-top:0">💍 ذكرى الزواج للعرسان</h3>
  <label style="color:inherit"><input type="hidden" name="occasions_enabled" value="0"><input type="checkbox" name="occasions_enabled" value="1" style="width:auto" @checked($s['occasions_enabled']==='1')> اسأل في صفحة الحجز «عريس أو عروس؟»، وأرسل تذكيراً قبل الذكرى بيوم وتهنئة يوم الذكرى مع كود خصم</label>
  <div class="grid">
    <div><label>نسبة الخصم %</label><input type="number" name="anniversary_percent" min="1" max="90" value="{{ old('anniversary_percent', $s['anniversary_percent']) }}" required></div>
    <div><label>صلاحية الكود (أيام)</label><input type="number" name="coupon_days" min="1" max="365" value="{{ old('coupon_days', $s['coupon_days']) }}" required></div>
  </div>
  <p class="muted">القائمة في <a href="{{ route('admin.occasions') }}">المناسبات</a>. الكود لرقم جوال الضيف فقط ويُستخدم مرة واحدة.</p>
</div>

<div class="card">
  <h3 style="margin-top:0">تنبيهات الطاقم</h3>
  <p class="muted">مهام التجهيز والتنظيف تظهر فوراً في <a href="{{ route('staff.tasks') }}">تطبيق الطاقم</a> مع تنبيه على الجوال وهو مفتوح.</p>
  <label style="color:inherit"><input type="hidden" name="staff_sms" value="0"><input type="checkbox" name="staff_sms" value="1" style="width:auto" @checked($s['staff_sms']==='1')> أرسل أيضاً SMS للمشرفين وعمال النظافة (لمهام اليوم والغد، لمن لديه رقم جوال في المستخدمين، وكل رسالة تُحسب من الرصيد)</label>
</div>

<div class="card">
  <h3 style="margin-top:0">أرقام التواصل</h3>
  <div class="grid">
    <div><label>رقم التواصل (يظهر في رسائل SMS)</label><input name="contact_phone" dir="ltr" value="{{ old('contact_phone', $s['contact_phone']) }}" required></div>
    <div><label>رقم واتساب (دولي)</label><input name="whatsapp" dir="ltr" value="{{ old('whatsapp', $s['whatsapp']) }}" required></div>
  </div>
</div>
<p><button>حفظ</button></p>
</form>

<div class="card">
  <h3 style="margin-top:0">صفحات الموقع</h3>
  <p class="muted">اضغط «تعديل» لتغيير نصوص الصفحة وصورها وعنوانها في جوجل. يظهر التعديل على الموقع فور الحفظ، ويمكنك التراجع عن آخر حفظ.</p>
  <table><tr><th>الصفحة</th><th>العنوان</th><th></th></tr>
  @foreach($pages as $p)<tr><td><a href="{{ $p['path'] }}" target="_blank" dir="ltr">{{ $p['path'] }}</a></td><td>{{ $p['title'] }}</td><td><a class="btn" href="{{ route('admin.website.page', ['path' => $p['path']]) }}">تعديل</a></td></tr>@endforeach
  <tr><td><a href="/booking" target="_blank" dir="ltr">/booking</a></td><td>صفحة الحجز والدفع</td><td class="muted">جزء من النظام</td></tr>
  </table>
</div>
@endsection
