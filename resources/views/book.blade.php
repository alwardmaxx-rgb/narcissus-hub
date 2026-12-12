@extends('layouts.base')
@section('title', 'الحجز - '.config('hotel.name'))
@section('body')
<main style="max-width:640px">
  <h1 style="font-size:22px">احجز في {{ config('hotel.name') }}</h1>

  <div class="card" id="step-choose">
    <label>ماذا تريد أن تحجز؟</label>
    <select id="facility"></select>
    <p class="muted" id="facility-desc"></p>
    <div class="grid">
      <div><label id="start-label">تاريخ الوصول</label><input type="date" id="start"></div>
      <div id="end-wrap"><label>تاريخ المغادرة</label><input type="date" id="end"></div>
      <div><label>العدد</label><input type="number" id="quantity" min="1" value="1"></div>
      <div><label>عدد الأشخاص</label><input type="number" id="guests" min="1" value="1"></div>
    </div>
    <p id="quote" class="muted"></p>
    <div class="grid">
      <div><label>الاسم</label><input id="name" autocomplete="name"></div>
      <div><label>رقم الجوال</label><input id="phone" inputmode="tel" placeholder="7XXXXXXXX"></div>
    </div>
    <label>ملاحظات (اختياري)</label><textarea id="notes" rows="2"></textarea>
    <div id="err1" class="errors" hidden></div>
    <p><button id="reserve" disabled>احجز مؤقتاً وانتقل للدفع</button></p>
  </div>

  <div class="card" id="step-pay" hidden>
    <h2>حجزك رقم <span id="code"></span></h2>
    <p>المبلغ المطلوب الآن: <strong id="due"></strong> ريال. المكان محجوز لك حتى <strong id="deadline"></strong>.</p>
    <p class="muted">حوّل المبلغ إلى رقم التاجر في إحدى المحافظ، ثم أدخل رقم العملية هنا. وصلتك هذه البيانات أيضاً برسالة SMS.</p>
    <table id="wallets"></table>
    <div class="grid" style="margin-top:12px">
      <div><label>المحفظة التي دفعت منها</label><select id="wallet"></select></div>
      <div><label>رقم العملية</label><input id="txn"></div>
      <div><label>المبلغ المحوّل</label><input type="number" id="amount"></div>
      <div><label>رقم المحفظة المرسِلة</label><input id="payer" inputmode="tel"></div>
    </div>
    <div id="err2" class="errors" hidden></div>
    <p><button id="paybtn">أرسلت المبلغ</button></p>
  </div>

  <div class="card" id="step-status" hidden>
    <h2 id="status-title"></h2>
    <p id="status-text"></p>
  </div>
</main>
<script>
const api = p => '{{ request()->getBaseUrl() }}/api' + p;
const fmt = n => Number(n).toLocaleString('ar-YE');
const $ = id => document.getElementById(id);
let facilities = [], wallets = [], booking = null;

async function call(path, opts = {}) {
  const r = await fetch(api(path), {headers: {'Accept': 'application/json', 'Content-Type': 'application/json'}, ...opts});
  const body = await r.json().catch(() => ({}));
  if (!r.ok) throw new Error(body.errors ? Object.values(body.errors).flat().join(' ') : (body.message || 'حدث خطأ، حاول مرة أخرى.'));
  return body;
}
function showErr(el, msg) { el.textContent = msg; el.hidden = !msg; }
function current() { return facilities.find(f => f.id == $('facility').value); }

async function init() {
  const data = await call('/facilities');
  facilities = data.facilities; wallets = data.wallets;
  $('facility').innerHTML = facilities.map(f => `<option value="${f.id}">${f.kind_label} · ${f.name}</option>`).join('');
  $('wallet').innerHTML = wallets.map(w => `<option value="${w.id}">${w.name}</option>`).join('');
  $('wallets').innerHTML = '<tr><th>المحفظة</th><th>رقم التاجر</th><th>الاسم</th></tr>' +
    wallets.map(w => `<tr><td>${w.name}</td><td><strong>${w.merchant_number}</strong></td><td>${w.merchant_name ?? ''}</td></tr>`).join('');
  const today = new Date().toISOString().slice(0, 10);
  $('start').min = $('end').min = today; $('start').value = today;
  onFacility();
  const saved = new URLSearchParams(location.search).get('code');
  if (saved) { booking = await call('/bookings/' + saved); render(); }
}
function onFacility() {
  const f = current(); if (!f) return;
  $('facility-desc').textContent = (f.description ?? '') + ` السعر: ${fmt(f.price)} ريال ${({night:'لليلة',day:'لليوم',person:'للشخص'})[f.price_unit]}` + (f.deposit_percent < 100 ? `، والمطلوب الآن عربون ${f.deposit_percent}%.` : '.');
  $('end-wrap').hidden = f.price_unit !== 'night';
  $('start-label').textContent = f.price_unit === 'night' ? 'تاريخ الوصول' : 'التاريخ';
  if (f.price_unit === 'night' && (!$('end').value || $('end').value <= $('start').value)) {
    const d = new Date($('start').value); d.setDate(d.getDate() + 1); $('end').value = d.toISOString().slice(0, 10);
  }
  quote();
}
let qTimer;
function quote() {
  clearTimeout(qTimer);
  qTimer = setTimeout(async () => {
    const f = current(); if (!f || !$('start').value) return;
    const q = new URLSearchParams({facility_id: f.id, start_date: $('start').value, quantity: $('quantity').value, guests: $('guests').value});
    if (f.price_unit === 'night') q.set('end_date', $('end').value);
    try {
      const r = await call('/quote?' + q);
      $('quote').innerHTML = r.available
        ? `الإجمالي: <strong>${fmt(r.total)}</strong> ريال · المطلوب الآن: <strong>${fmt(r.due_now)}</strong> ريال`
        : '<span style="color:var(--bad)">لا يوجد توفر في هذه التواريخ.</span>';
      $('reserve').disabled = !r.available;
    } catch (e) { $('quote').textContent = e.message; $('reserve').disabled = true; }
  }, 250);
}
['facility'].forEach(id => $(id).addEventListener('change', onFacility));
['start', 'end', 'quantity', 'guests'].forEach(id => $(id).addEventListener('input', quote));

$('reserve').onclick = async () => {
  showErr($('err1'), ''); $('reserve').disabled = true;
  const f = current();
  try {
    booking = await call('/bookings', {method: 'POST', body: JSON.stringify({
      facility_id: f.id, start_date: $('start').value, end_date: f.price_unit === 'night' ? $('end').value : $('start').value,
      quantity: +$('quantity').value, guests: +$('guests').value, guest_name: $('name').value, guest_phone: $('phone').value, notes: $('notes').value,
    })});
    history.replaceState(null, '', '?code=' + booking.code);
    render();
  } catch (e) { showErr($('err1'), e.message); $('reserve').disabled = false; }
};
$('paybtn').onclick = async () => {
  showErr($('err2'), ''); $('paybtn').disabled = true;
  try {
    booking = await call(`/bookings/${booking.code}/payments`, {method: 'POST', body: JSON.stringify({
      wallet_id: +$('wallet').value, transaction_ref: $('txn').value, amount: +$('amount').value, payer_phone: $('payer').value,
    })});
    render();
  } catch (e) { showErr($('err2'), e.message); }
  $('paybtn').disabled = false;
};
function render() {
  $('step-choose').hidden = true;
  const s = booking.status;
  $('step-pay').hidden = s !== 'pending_payment';
  $('step-status').hidden = s === 'pending_payment';
  $('code').textContent = booking.code;
  const due = Math.max(0, booking.amount_due_now - booking.amount_paid);
  $('due').textContent = fmt(due); $('amount').value = due;
  $('deadline').textContent = booking.hold_expires_at ? new Date(booking.hold_expires_at).toLocaleTimeString('ar-YE', {hour: '2-digit', minute: '2-digit'}) : '';
  const texts = {
    under_review: ['نراجع الدفع الآن', 'استلمنا رقم العملية وسنؤكد حجزك خلال دقائق برسالة SMS. يمكنك إغلاق الصفحة.'],
    confirmed: ['تم تأكيد حجزك ✔', `حجز رقم ${booking.code} · ${booking.facility} · ${booking.start_date}. أهلاً بك.`],
    expired: ['انتهت مهلة الدفع', 'يمكنك الحجز من جديد.'],
    cancelled: ['تم إلغاء الحجز', 'للاستفسار تواصل مع الفندق.'],
  };
  if (texts[s]) { $('status-title').textContent = texts[s][0]; $('status-text').textContent = texts[s][1]; }
  if (s === 'under_review') setTimeout(async () => { booking = await call('/bookings/' + booking.code); render(); }, 20000);
}
init().catch(e => showErr($('err1'), e.message));
</script>
@endsection
