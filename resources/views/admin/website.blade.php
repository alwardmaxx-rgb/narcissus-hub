@extends('layouts.admin')
@section('title', 'إدارة الموقع')
@section('content')
<form method="post" action="{{ route('admin.website.update') }}">@csrf
<div class="card">
  <h3>@icon('bookings')الحجز من الموقع</h3>
  <label class="check switch"><input type="hidden" name="online_booking" value="0"><input type="checkbox" name="online_booking" value="1" @checked($s['online_booking']==='1')> الحجز والدفع من الموقع مفعّل</label>
  <p class="muted">عند الإيقاف تعرض صفحة الحجز رسالة بالتواصل عبر واتساب والهاتف، ولا تُقبل حجوزات جديدة من الموقع.</p>
  <label>ملاحظة تظهر أعلى صفحة الحجز (اختياري)</label>
  <textarea name="booking_notice" rows="2" placeholder="مثال: الشاليهات محجوزة بالكامل أيام العيد.">{{ old('booking_notice', $s['booking_notice']) }}</textarea>
</div>

<div class="card">
  <h3>@icon('campaign')شريط الإعلان أعلى كل صفحات الموقع</h3>
  <label class="check switch"><input type="hidden" name="announcement_enabled" value="0"><input type="checkbox" name="announcement_enabled" value="1" @checked($s['announcement_enabled']==='1')> إظهار الشريط</label>
  <div class="grid" style="margin-top:12px">
    <div><label>نص الإعلان</label><input name="announcement_text" maxlength="200" value="{{ old('announcement_text', $s['announcement_text']) }}" placeholder="مثال: خصم 20% على الشاليهات طوال ديسمبر"></div>
    <div><label>رابط عند الضغط (اختياري)</label><input name="announcement_link" dir="ltr" value="{{ old('announcement_link', $s['announcement_link']) }}" placeholder="/offers/"></div>
  </div>
</div>

<div class="card" id="occasions">
  <h3>@icon('occasion')ذكرى الزواج وعيد الميلاد</h3>
  <label class="check switch"><input type="hidden" name="occasions_enabled" value="0"><input type="checkbox" name="occasions_enabled" value="1" @checked($s['occasions_enabled']==='1')> اسأل في صفحة الحجز «عريس أو عروس؟» وعن تاريخ الميلاد، وأرسل تذكيراً قبل المناسبة بيوم وتهنئة يومها مع كود خصم</label>
  <div class="grid" style="margin:12px 0">
    <div><label>نسبة الخصم %</label><input type="number" name="anniversary_percent" min="1" max="90" value="{{ old('anniversary_percent', $s['anniversary_percent']) }}" required></div>
    <div><label>صلاحية الكود (أيام)</label><input type="number" name="coupon_days" min="1" max="365" value="{{ old('coupon_days', $s['coupon_days']) }}" required></div>
  </div>
  <p class="muted">القائمة في <a href="{{ route('admin.occasions') }}">المناسبات</a>. الكود لرقم جوال الضيف فقط ويُستخدم مرة واحدة.</p>
</div>

<div class="card" id="guests">
  <h3>@icon('guests')إقامة الضيف والولاء</h3>
  <div class="grid" style="margin-bottom:12px">
    <div><label>كلمة سر الواي فاي (تصل في رسالة الترحيب)</label><input name="wifi_password" dir="ltr" value="{{ old('wifi_password', $s['wifi_password']) }}"></div>
    <div><label>رابط موقع الفندق على الخريطة</label><input name="map_link" dir="ltr" value="{{ old('map_link', $s['map_link']) }}"></div>
    <div><label>رابط كتابة تقييم Google</label><input name="google_review_url" dir="ltr" placeholder="https://g.page/r/.../review" value="{{ old('google_review_url', $s['google_review_url']) }}"></div>
    <div><label>رسوم المغادرة المتأخرة (ريال)</label><input type="number" name="late_checkout_fee" min="0" value="{{ old('late_checkout_fee', $s['late_checkout_fee']) }}"></div>
    <div><label>خصم الزيارة القادمة بعد المغادرة %</label><input type="number" name="next_visit_percent" min="0" max="90" value="{{ old('next_visit_percent', $s['next_visit_percent']) }}"></div>
    <div><label>خصم «اشتقنا لك» %</label><input type="number" name="winback_percent" min="0" max="90" value="{{ old('winback_percent', $s['winback_percent']) }}"></div>
    <div><label>يُرسل «اشتقنا لك» بعد غياب (أيام)</label><input type="number" name="winback_days" min="30" max="730" value="{{ old('winback_days', $s['winback_days']) }}"></div>
    <div><label>نقاط لكل ليلة</label><input type="number" name="points_per_night" min="0" value="{{ old('points_per_night', $s['points_per_night']) }}"></div>
    <div><label>نقاط الخصم</label><input type="number" name="points_for_discount" min="1" value="{{ old('points_for_discount', $s['points_for_discount']) }}"></div>
    <div><label>نسبة خصم النقاط %</label><input type="number" name="points_discount_percent" min="1" max="90" value="{{ old('points_discount_percent', $s['points_discount_percent']) }}"></div>
    <div><label>نقاط الليلة المجانية</label><input type="number" name="points_for_free_night" min="1" value="{{ old('points_for_free_night', $s['points_for_free_night']) }}"></div>
    <div><label>حذف صور الهوية بعد المغادرة بـ (أيام)</label><input type="number" name="id_keep_days" min="1" max="365" value="{{ old('id_keep_days', $s['id_keep_days']) }}"></div>
  </div>
  <p class="muted">ضع 0 في أي خصم لإيقافه. نصوص الرسائل نفسها في <a href="{{ route('admin.templates') }}">نصوص الرسائل</a>.</p>
</div>

<div class="card">
  <h3>@icon('bell')تنبيهات الطاقم</h3>
  <p class="muted">مهام التجهيز والتنظيف تظهر فوراً في <a href="{{ route('staff.tasks') }}">تطبيق الطاقم</a> مع تنبيه على الجوال وهو مفتوح.</p>
  <label class="check switch"><input type="hidden" name="staff_sms" value="0"><input type="checkbox" name="staff_sms" value="1" @checked($s['staff_sms']==='1')> أرسل أيضاً SMS للمشرفين وعمال النظافة (لمهام اليوم والغد، لمن لديه رقم جوال في المستخدمين، وكل رسالة تُحسب من الرصيد)</label>
</div>

<div class="card">
  <h3>@icon('phone')أرقام التواصل</h3>
  <div class="grid">
    <div><label>رقم التواصل (يظهر في رسائل SMS)</label><input name="contact_phone" dir="ltr" value="{{ old('contact_phone', $s['contact_phone']) }}" required></div>
    <div><label>رقم واتساب (دولي)</label><input name="whatsapp" dir="ltr" value="{{ old('whatsapp', $s['whatsapp']) }}" required></div>
  </div>
</div>
<p class="savebar"><button>حفظ الإعدادات</button><span class="muted small">يحفظ كل الأقسام أعلاه</span></p>
</form>

<div class="card">
  <h3>@icon('website')صفحات الموقع</h3>
  <p class="muted">اضغط «تعديل» لتغيير نصوص الصفحة وصورها وعنوانها في جوجل. يظهر التعديل على الموقع فور الحفظ، ويمكنك التراجع عن آخر حفظ.</p>
  <div class="table"><table><tr><th>الصفحة</th><th>العنوان</th><th></th></tr>
  @foreach($pages as $p)<tr><td><a href="{{ $p['path'] }}" target="_blank" dir="ltr">{{ $p['path'] }}</a></td><td>{{ $p['title'] }}</td><td><a class="btn secondary sm" href="{{ route('admin.website.page', ['path' => $p['path']]) }}">تعديل</a></td></tr>@endforeach
  <tr><td><a href="/booking" target="_blank" dir="ltr">/booking</a></td><td>صفحة الحجز والدفع</td><td class="muted">جزء من النظام</td></tr>
  </table></div>
</div>
@endsection
