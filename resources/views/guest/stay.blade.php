@extends('layouts.guest')
@section('title', 'إقامتك')
@section('subtitle', 'أهلاً '.$booking->guest_name.' · حجز '.$booking->code)
@section('content')
@php($staying = $booking->isStaying())
@php($icons = ['food' => '🍽️', 'housekeeping' => '🧺', 'maintenance' => '🔧'])
<div class="card">
  <h2>{{ $booking->facility->name }} @if($booking->rooms->isNotEmpty())· غرفة {{ $booking->rooms->pluck('number')->implode('، ') }}@endif</h2>
  <div class="muted">الوصول {{ $booking->start_date->format('Y-m-d') }} · المغادرة {{ $booking->end_date->format('Y-m-d') }} الساعة {{ config('hotel.checkout_time') }}</div>
  @if($staying && \App\Models\Setting::get('wifi_password'))<p style="margin:8px 0 0">📶 كلمة سر الواي فاي: <b dir="ltr">{{ \App\Models\Setting::get('wifi_password') }}</b></p>@endif
</div>

@php($content = array_filter($booking->facility->content()))
@if($content && in_array($booking->status->value, ['confirmed', 'awaiting_confirmation', 'under_review']) && !$booking->checked_out_at)
<div class="card" id="facility-info">
  @foreach($content as $section => $lines)
    <h2 @style(['margin-top:14px' => !$loop->first])>{{ \App\Models\Facility::CONTENT[$section] }}</h2>
    <ul style="margin:0;padding-inline-start:20px">@foreach($lines as $line)<li>{{ $line }}</li>@endforeach</ul>
  @endforeach
</div>
@endif

@if($booking->status->value === 'confirmed' && !$booking->checked_in_at && !$booking->checked_out_at && $booking->start_date->gte(today()))
<div class="card">
  <h2>⏱️ سجّل دخولك مسبقاً</h2>
  <p class="muted">@if($booking->precheckin_at)✓ تم تسجيل دخولك المسبق. يمكنك تعديل البيانات.@else ارفع صورة هويتك الآن، وعند وصولك فقط استلم المفتاح.@endif</p>
  <a class="btn wide {{ $booking->precheckin_at ? 'ghost' : '' }}" href="{{ $booking->guestUrl('precheckin') }}">{{ $booking->precheckin_at ? 'تعديل بيانات الدخول المسبق' : 'الدخول المسبق' }}</a>
</div>
@endif

@if($staying)
<div class="card">
  <h2>اطلب خدمة</h2>
  <div class="tiles">
    @foreach(\App\Models\ServiceItem::CATEGORIES as $cat => $label)
      <a class="tile" href="#order-{{ $cat }}" onclick="document.getElementById('order-{{ $cat }}').open=true"><b>{{ $icons[$cat] }}</b>{{ $label }}</a>
    @endforeach
  </div>
</div>
@foreach(\App\Models\ServiceItem::CATEGORIES as $cat => $label)
<details class="card" id="order-{{ $cat }}">
  <summary style="font-weight:bold;cursor:pointer">{{ $icons[$cat] }} {{ $label }}</summary>
  <form method="post" action="{{ route('guest.order', [$booking, $token]) }}">@csrf
    <input type="hidden" name="type" value="{{ $cat }}">
    @foreach($items[$cat] ?? [] as $item)
      <div class="item"><span class="n">{{ $item->name }}<br><span class="muted">{{ $item->price ? number_format($item->price).' ريال' : 'مجاناً' }}</span></span>
        <input type="number" name="qty[{{ $item->id }}]" min="0" max="20" value="0" inputmode="numeric" aria-label="الكمية"></div>
    @endforeach
    <label>{{ $cat === 'maintenance' ? 'ما المشكلة؟' : 'ملاحظة أو طلب آخر' }}</label>
    <textarea name="notes" rows="2" maxlength="300" placeholder="{{ $cat === 'maintenance' ? 'مثال: المكيف لا يبرد' : 'اختياري' }}"></textarea>
    <button class="wide" style="margin-top:10px">إرسال الطلب</button>
    @if($cat === 'food')<p class="muted" style="margin:6px 0 0">يُضاف المبلغ إلى فاتورة غرفتك عند التوصيل.</p>@endif
  </form>
</details>
@endforeach

@if($booking->facility->isNightly())
<div class="card">
  <h2>🕑 تمديد أو مغادرة متأخرة</h2>
  <form method="post" action="{{ route('guest.extend', [$booking, $token]) }}" style="display:flex;gap:8px;align-items:end">@csrf
    <input type="hidden" name="kind" value="extend">
    <div style="flex:1"><label>تمديد الإقامة</label><select name="nights">@for($n = 1; $n <= 7; $n++)<option value="{{ $n }}">{{ $n }} {{ $n === 1 ? 'ليلة' : ($n === 2 ? 'ليلتان' : 'ليالٍ') }} ({{ number_format($booking->facility->price * $booking->quantity * $n) }} ريال)</option>@endfor</select></div>
    <button>اطلب</button>
  </form>
  <form method="post" action="{{ route('guest.extend', [$booking, $token]) }}" style="display:flex;gap:8px;align-items:end;margin-top:8px">@csrf
    <input type="hidden" name="kind" value="late">
    <div style="flex:1"><label>مغادرة متأخرة ({{ number_format((int) \App\Models\Setting::get('late_checkout_fee')) }} ريال)</label><select name="until">@foreach(\App\Http\Controllers\GuestController::LATE_TIMES as $k => $v)<option value="{{ $k }}">حتى {{ $v }}</option>@endforeach</select></div>
    <button>اطلب</button>
  </form>
  <p class="muted" style="margin:6px 0 0">يوافق الاستقبال على الطلب حسب التوفر، وتصلك رسالة بالرد.</p>
</div>
@endif
@endif

@if($requests->isNotEmpty())
<div class="card" id="requests">
  <h2>طلباتك</h2>
  @foreach($requests as $r)
    <div class="req"><div>{{ $r->summary() }}<br><span class="muted">{{ $r->created_at->format('H:i') }}@if($r->total) · {{ number_format($r->total) }} ريال @endif<span data-note="{{ $r->id }}">{{ $r->staff_note ? ' · '.$r->staff_note : '' }}</span></span></div>
      <span class="st {{ $r->status }}" data-req="{{ $r->id }}">{{ $r->statusLabel() }}</span></div>
  @endforeach
</div>
@endif

@if($booking->status->value === 'confirmed')
<div class="card">
  <h2>🧾 فاتورتك</h2>
  <div class="req"><span>الإقامة</span><b>{{ number_format($booking->total) }}</b></div>
  @foreach($booking->charges as $c)<div class="req"><span>{{ $c->description }}</span><b>{{ number_format($c->amount) }}</b></div>@endforeach
  <div class="req"><span>المدفوع</span><b>{{ number_format($booking->amount_paid) }}</b></div>
  <div class="req"><span>المتبقي</span><b>{{ number_format($booking->remaining()) }} ريال</b></div>
</div>
@endif

@if($guest)
<div class="card">
  <h2>⭐ نقاط الولاء: {{ number_format($guest->points) }}</h2>
  <p class="muted" style="margin:0">تكسب {{ \App\Models\Setting::get('points_per_night') }} نقاط عن كل ليلة.
    {{ \App\Models\Setting::get('points_for_discount') }} نقطة = خصم {{ \App\Models\Setting::get('points_discount_percent') }}% ·
    {{ \App\Models\Setting::get('points_for_free_night') }} نقطة = ليلة مجانية. اطلب الاستبدال من الاستقبال.</p>
</div>
@endif

@if($booking->checked_out_at)
<div class="card" style="text-align:center">
  <h2>شكراً لإقامتك معنا 🌸</h2>
  <a class="btn wide" href="{{ $booking->guestUrl('review') }}">قيّم إقامتك</a>
</div>
@endif

@if($requests->whereIn('status', ['new', 'in_progress'])->isNotEmpty())
<script>
// Live status: checks every 15 s and updates the badges.
setInterval(function () {
  fetch('{{ route('guest.status', [$booking, $token]) }}', {headers: {Accept: 'application/json'}}).then(function (r) { return r.ok ? r.json() : []; }).then(function (list) {
    list.forEach(function (r) {
      var el = document.querySelector('[data-req="' + r.id + '"]');
      if (el && el.textContent !== r.label) { el.textContent = r.label; el.className = 'st ' + r.status; }
      var n = document.querySelector('[data-note="' + r.id + '"]');
      if (n) n.textContent = r.note ? ' · ' + r.note : '';
    });
  }).catch(function () {});
}, 15000);
</script>
@endif
@endsection
