@extends('layouts.admin')
@section('title', 'نصوص الرسائل')
@section('content')
<div class="card">
  <h2 style="margin-top:0">✉️ نصوص رسائل الضيوف</h2>
  <p class="muted">عدّل النص كما تريد. الكلمات بين الأقواس { } تُستبدل تلقائياً ببيانات الضيف. امسح النص بالكامل للرجوع إلى النص الأصلي.
    تُرسل الرسائل عبر القناة المختارة في <a href="{{ route('admin.integrations') }}">«الربط»</a>.</p>
  <p class="muted">المتاح: @foreach(\App\Services\Sms\Templates::PLACEHOLDERS as $p)<code style="background:#f3efe6;padding:1px 5px;border-radius:5px;margin:2px;display:inline-block">{{ $p }}</code>@endforeach</p>
</div>
<form method="post" action="{{ route('admin.templates.update') }}">@csrf
@foreach($templates as $key => [$label, $default])
  @php($text = \App\Services\Sms\Templates::text($key))
  <div class="card">
    <div style="display:flex;justify-content:space-between;align-items:center;gap:10px">
      <h3 style="margin:0">{{ $label }} @if($text !== $default)<span class="badge pending_payment">معدّل</span>@endif</h3>
      <label style="font-weight:normal;white-space:nowrap"><input type="checkbox" name="on[{{ $key }}]" value="1" style="width:auto" @checked(\App\Services\Sms\Templates::enabled($key))> تُرسل</label>
    </div>
    <textarea name="tpl[{{ $key }}]" rows="3" style="width:100%;margin-top:8px" maxlength="800" oninput="this.nextElementSibling.textContent = this.value.length + ' حرف · ' + Math.ceil(this.value.length / 70) + ' رسالة SMS'">{{ $text }}</textarea>
    <div class="muted">{{ mb_strlen($text) }} حرف · {{ (int) ceil(mb_strlen($text) / 70) }} رسالة SMS</div>
    @if(in_array($key, ['payment_request', 'confirmed']))<div class="muted" style="color:var(--bad)">رسالة أساسية لعملية الحجز، لا ننصح بإيقافها.</div>@endif
    @if($key === 'marketing')<div class="muted">نص افتراضي لصفحة <a href="{{ route('admin.campaigns') }}">الحملات</a>، ولا يُرسل تلقائياً.</div>@endif
  </div>
@endforeach
<button>حفظ النصوص</button>
</form>
@endsection
