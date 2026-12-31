@extends('layouts.admin')
@section('title', 'الربط')
@section('content')
@php($secret = fn ($key) => $masked[$key] ? 'محفوظ: '.$masked[$key].' (اتركه فارغاً للإبقاء عليه)' : 'غير محفوظ')
<form method="post" action="{{ route('admin.integrations.update') }}">@csrf
<div class="card" id="confirmation">
  <h2 style="margin-top:0">✅ طريقة تأكيد الحجز</h2>
  <div class="row"><div><label>من يؤكد الحجز بعد الدفع؟</label>
    <select name="booking_confirmation">
      <option value="manual" @selected($s['booking_confirmation'] !== 'auto')>يدوي: الموظف يضغط «تأكيد الحجز»</option>
      <option value="auto" @selected($s['booking_confirmation'] === 'auto')>آلي: النظام يؤكد فور تأكيد الدفعة</option>
    </select></div></div>
  <p class="muted">اتركه يدوياً الآن. عند ربط المحافظ أو eZee لاحقاً غيّره إلى «آلي». الحجز الذي يسجله الموظف بنفسه نقداً أو بالدفع عند الوصول يُؤكد مباشرة في الحالتين.</p>
</div>

<div class="card">
  <h2 style="margin-top:0">🔌 ربط مزوّد الرسائل</h2>
  <p class="muted">من هنا تربط موقع الرسائل بدون تعديل ملفات. المفاتيح تُحفظ مشفّرة ولا تظهر كاملة بعد الحفظ.</p>
  <div class="row">
    <div><label>قناة رسائل الضيوف</label>
      <select name="msg_channel">
        <option value="sms" @selected($s['msg_channel'] === 'sms')>رسائل SMS</option>
        <option value="whatsapp" @selected($s['msg_channel'] === 'whatsapp')>واتساب (WhatsApp Cloud API)</option>
      </select></div>
    <div><label>رقم جوال الطاقم للتنبيهات (طلبات الغرف والتقييمات المنخفضة)</label><input name="staff_alert_phone" dir="ltr" placeholder="7XXXXXXXX" value="{{ old('staff_alert_phone', $s['staff_alert_phone']) }}"></div>
  </div>
</div>

<div class="card">
  <h3 style="margin-top:0">📩 رسائل SMS</h3>
  <div class="row">
    <div><label>مزوّد SMS</label>
      <select name="sms_driver">
        <option value="" @selected($s['sms_driver'] === '')>حسب ملف ‎.env (حالياً: {{ $envDriver }})</option>
        <option value="log" @selected($s['sms_driver'] === 'log')>وضع التجربة (لا يرسل، يحفظ في السجل)</option>
        <option value="smsto" @selected($s['sms_driver'] === 'smsto')>SMS.to</option>
        <option value="http" @selected($s['sms_driver'] === 'http')>مزوّد آخر برابط HTTP (مزوّد يمني مثلاً)</option>
      </select></div>
    <div><label>اسم المرسل (حتى 11 حرفاً إنجليزياً)</label><input name="sms_sender" dir="ltr" maxlength="11" placeholder="NARCISS" value="{{ old('sms_sender', $s['sms_sender']) }}"></div>
  </div>
  <details style="margin-top:10px" @if($s['sms_driver'] === 'smsto') open @endif><summary><b>SMS.to</b></summary>
    <div class="row"><div><label>API Key</label><input name="smsto_api_key" dir="ltr" autocomplete="off" placeholder="{{ $secret('smsto_api_key') }}">
      @if($masked['smsto_api_key'])<label class="muted" style="font-weight:normal"><input type="checkbox" name="clear_smsto_api_key" value="1" style="width:auto"> حذف المفتاح المحفوظ</label>@endif</div></div>
    <p class="muted">من لوحة SMS.to: Settings ← API Keys. اسم المرسل يجب أن يكون معتمداً لليمن.</p>
  </details>
  <details style="margin-top:10px" @if($s['sms_driver'] === 'http') open @endif><summary><b>مزوّد برابط HTTP</b></summary>
    <div class="row">
      <div style="flex:3"><label>رابط الإرسال</label><input name="sms_url" dir="ltr" placeholder="https://provider.example/api/send" value="{{ old('sms_url', $s['sms_url']) }}"></div>
      <div><label>الطريقة</label><select name="sms_method"><option @selected($s['sms_method'] === 'POST')>POST</option><option @selected($s['sms_method'] === 'GET')>GET</option></select></div>
    </div>
    <div class="row">
      <div><label>اسم المستخدم</label><input name="sms_username" dir="ltr" value="{{ old('sms_username', $s['sms_username']) }}"></div>
      <div><label>كلمة المرور</label><input name="sms_password" type="password" dir="ltr" autocomplete="new-password" placeholder="{{ $secret('sms_password') }}"></div>
      <div><label>نص يدل على النجاح في الرد (اختياري)</label><input name="sms_success_contains" dir="ltr" value="{{ old('sms_success_contains', $s['sms_success_contains']) }}"></div>
    </div>
    <p class="muted">أسماء الحقول كما يطلبها المزوّد:</p>
    <div class="row">
      @foreach(['username' => 'المستخدم', 'password' => 'كلمة المرور', 'sender' => 'المرسل', 'to' => 'الرقم', 'message' => 'النص'] as $f => $l)
        <div><label>{{ $l }}</label><input name="sms_field_{{ $f }}" dir="ltr" value="{{ old('sms_field_'.$f, $s['sms_field_'.$f]) }}"></div>
      @endforeach
    </div>
  </details>
</div>

<div class="card">
  <h3 style="margin-top:0">🟢 واتساب (WhatsApp Cloud API من Meta)</h3>
  <div class="row">
    <div><label>Phone number ID</label><input name="wa_phone_id" dir="ltr" value="{{ old('wa_phone_id', $s['wa_phone_id']) }}"></div>
    <div><label>Access token (دائم)</label><input name="wa_token" dir="ltr" autocomplete="off" placeholder="{{ $secret('wa_token') }}">
      @if($masked['wa_token'])<label class="muted" style="font-weight:normal"><input type="checkbox" name="clear_wa_token" value="1" style="width:auto"> حذف المفتاح المحفوظ</label>@endif</div>
    <div style="flex:0 0 110px"><label>إصدار API</label><input name="wa_api_version" dir="ltr" value="{{ old('wa_api_version', $s['wa_api_version']) }}"></div>
  </div>
  <p class="muted">⚠️ قاعدة واتساب: الرسالة النصية الحرة تصل فقط إذا راسلك الضيف خلال آخر 24 ساعة. لإرسال رسالة تبدأ أنت بها (تأكيد حجز، تذكير، عروض) يشترط Meta «قالب رسالة» معتمداً مسبقاً. لذلك ننصح بإبقاء SMS للرسائل الأساسية، واستخدام واتساب لتنبيهات الطاقم أو بعد اعتماد القوالب.</p>
</div>

<div class="card" id="ezee">
  <h3 style="margin-top:0">🏨 الربط مع نظام الفندق eZee <span class="badge">للتطوير لاحقاً</span></h3>
  <p class="muted">احفظ هنا بيانات واجهة eZee (تحصل عليها من دعم eZee). حالياً يُستخدم زر «اختبار الاتصال» فقط، وإدخال الحجز في eZee يبقى يدوياً برقم الحجز. عند تفعيل الربط لاحقاً تُرسل الحجوزات المؤكدة تلقائياً.</p>
  <div class="row">
    <div style="flex:3"><label>رابط واجهة eZee (API URL)</label><input name="ezee_api_url" dir="ltr" placeholder="https://live.ipms247.com/..." value="{{ old('ezee_api_url', $s['ezee_api_url']) }}"></div>
    <div><label>Hotel Code</label><input name="ezee_hotel_code" dir="ltr" value="{{ old('ezee_hotel_code', $s['ezee_hotel_code']) }}"></div>
    <div><label>API / Auth Key</label><input name="ezee_auth_key" dir="ltr" autocomplete="off" placeholder="{{ $secret('ezee_auth_key') }}"></div>
  </div>
  <label style="font-weight:normal"><input type="checkbox" name="ezee_enabled" value="1" style="width:auto" @checked($s['ezee_enabled'] === '1')> تفعيل الربط</label>
  <label style="font-weight:normal"><input type="checkbox" name="ezee_push_bookings" value="1" style="width:auto" @checked($s['ezee_push_bookings'] === '1')> إرسال الحجوزات المؤكدة إلى eZee تلقائياً (عند اكتمال التطوير)</label>
  @if($s['ezee_last_test'])<p class="muted">آخر اختبار: {{ $s['ezee_last_test'] }}</p>@endif
</div>
<button>حفظ إعدادات الربط</button>
</form>

<div class="card" style="margin-top:14px">
  <h3 style="margin-top:0">🧪 اختبار</h3>
  <form method="post" action="{{ route('admin.integrations.test') }}" class="row">@csrf
    <div><label>رقم جوال للتجربة</label><input name="phone" dir="ltr" placeholder="7XXXXXXXX" required></div>
    <div><label>القناة</label><select name="channel"><option value="sms">SMS</option><option value="whatsapp">واتساب</option></select></div>
    <div style="flex:0"><button class="secondary">إرسال رسالة تجريبية</button></div>
  </form>
  <form method="post" action="{{ route('admin.integrations.ezee') }}" style="margin-top:10px">@csrf<button class="secondary">اختبار الاتصال بـ eZee</button></form>
  <p class="muted">احفظ الإعدادات أولاً ثم اختبر.</p>
</div>
@endsection
