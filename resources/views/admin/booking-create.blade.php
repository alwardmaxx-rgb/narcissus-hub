@extends('layouts.admin')
@section('title', 'حجز جديد')
@section('content')
<form method="post" action="{{ route('admin.bookings.store') }}" class="cols wide-first">@csrf
<div class="stackv">
  <div class="card">
    <h3>@icon('calendar')الحجز</h3>
    <div class="grid" style="grid-template-columns:repeat(auto-fit,minmax(min(100%,250px),1fr))">
      <div><label>المرفق</label><select name="facility_id" id="facility" required>
        @foreach($facilities as $f)<option value="{{ $f->id }}" data-unit="{{ $f->price_unit }}" @selected(old('facility_id', $prefill['facility_id'] ?? null) == $f->id)>{{ \App\Models\Facility::KINDS[$f->kind] ?? $f->kind }} · {{ $f->name }} ({{ number_format($f->price) }})</option>@endforeach
      </select></div>
      <div><label>طريقة الحجز</label><select name="source"><option value="phone" @selected(old('source')==='phone')>هاتف / واتساب</option><option value="walkin" @selected(old('source')==='walkin')>حضور مباشر</option></select></div>
      <div><label>من تاريخ</label><input type="date" name="start_date" id="start" min="{{ today()->toDateString() }}" value="{{ old('start_date', $prefill['start_date'] ?? today()->toDateString()) }}" required></div>
      <div id="end-wrap"><label>إلى تاريخ (المغادرة)</label><input type="date" name="end_date" id="end" value="{{ old('end_date') }}"></div>
      <div><label>العدد (غرف/وحدات)</label><input type="number" name="quantity" min="1" value="{{ old('quantity', 1) }}" required></div>
      <div><label>عدد الأشخاص</label><input type="number" name="guests" min="1" value="{{ old('guests', 1) }}" required></div>
    </div>
  </div>
  <div class="card">
    <h3>@icon('guests')الزائر</h3>
    <div class="grid">
      <div><label>اسم الزائر</label><input name="guest_name" value="{{ old('guest_name') }}" required></div>
      <div><label>جوال الزائر</label><input name="guest_phone" value="{{ old('guest_phone') }}" inputmode="tel" dir="ltr" placeholder="7XXXXXXXX" required></div>
    </div>
    <div class="grid" style="margin-top:12px">
      <div><label>تاريخ الزواج (اختياري)</label><input type="date" name="wedding_date" value="{{ old('wedding_date') }}"></div>
      <div><label>تاريخ الميلاد (اختياري)</label><input type="date" name="birthday" value="{{ old('birthday') }}"></div>
    </div>
    <p class="muted small" style="margin-top:6px">يصل الضيف في هاتين المناسبتين كل عام تهنئة مع كود خصم.</p>
    <label>ملاحظات</label><textarea name="notes" rows="2">{{ old('notes') }}</textarea>
  </div>
</div>
<div class="card">
  <h3>@icon('money')الدفع</h3>
  <label class="check option"><input type="radio" name="payment_mode" value="hold" @checked(old('payment_mode','hold')==='hold')><span><b>بالمحفظة</b><br><span class="muted small">حجز مؤقت {{ config('hotel.hold_minutes') }} دقيقة وتصله رسالة بأرقام المحافظ</span></span></label>
  <label class="check option"><input type="radio" name="payment_mode" value="cash" @checked(old('payment_mode')==='cash')><span><b>نقداً الآن</b><br><span class="muted small">يدفع في الاستقبال</span></span></label>
  <div id="cash-wrap" style="margin-bottom:10px"><label>المبلغ المستلم (ريال)</label><input type="number" name="cash_amount" min="1" value="{{ old('cash_amount') }}"></div>
  <label class="check option"><input type="radio" name="payment_mode" value="arrival" @checked(old('payment_mode')==='arrival')><span><b>عند الوصول</b><br><span class="muted small">يُؤكد الحجز الآن ويدفع لاحقاً</span></span></label>
  <div style="margin-top:12px"><label>كود خصم (إن وُجد)</label><input name="coupon_code" dir="ltr" value="{{ old('coupon_code') }}" style="text-transform:uppercase"></div>
  <hr class="sep">
  <p id="quote" aria-live="polite"></p>
  <div class="acts"><button>حفظ الحجز</button><a class="btn secondary" href="{{ route('admin.bookings') }}">إلغاء</a></div>
</div>
</form>
<script>
const $ = id => document.getElementById(id);
function sync() {
  const nightly = $('facility').selectedOptions[0]?.dataset.unit === 'night';
  $('end-wrap').hidden = !nightly;
  if (nightly && (!$('end').value || $('end').value <= $('start').value)) { const [y, m, dd] = $('start').value.split('-').map(Number); const d = new Date(y, m - 1, dd + 1); $('end').value = `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`; }
  $('cash-wrap').hidden = document.querySelector('[name=payment_mode]:checked')?.value !== 'cash';
  const q = new URLSearchParams({facility_id: $('facility').value, start_date: $('start').value, quantity: document.querySelector('[name=quantity]').value, guests: document.querySelector('[name=guests]').value});
  if (nightly) q.set('end_date', $('end').value);
  fetch('{{ url('/api/quote') }}?' + q, {headers: {Accept: 'application/json'}}).then(r => r.json()).then(r => {
    $('quote').innerHTML = r.total === undefined ? '' : (r.available ? `الإجمالي: <strong>${Number(r.total).toLocaleString('en')}</strong> ريال · العربون المطلوب: ${Number(r.due_now).toLocaleString('en')}` : '<span style="color:var(--bad)">لا يوجد توفر في هذه التواريخ.</span>');
  }).catch(() => {});
}
document.querySelectorAll('select,input').forEach(el => el.addEventListener('change', sync));
sync();
</script>
@endsection
