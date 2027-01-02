@extends('layouts.site')
@section('title', 'احجز الآن | فندق ومنتجع نارسس صنعاء – حجز مباشر ودفع بالمحفظة')
@section('description', 'احجز غرفتك أو جناحك أو الشاليه أو القاعة في فندق نارسس صنعاء مباشرة من الموقع، وادفع العربون عبر محفظتك (جيب، الكريمي، جوالي، ون كاش وغيرها) ويصلك التأكيد برسالة SMS.')
@section('path', '/booking')

@push('head')
<script type="application/ld+json">{"@@context": "https://schema.org", "@@type": "BreadcrumbList", "itemListElement": [{"@@type": "ListItem", "position": 1, "name": "الرئيسية", "item": "https://narcissussanaa.net/"}, {"@@type": "ListItem", "position": 2, "name": "الحجز", "item": "https://narcissussanaa.net/booking"}]}</script>
<style>
.steps{display:flex;gap:8px;margin-bottom:22px;flex-wrap:wrap}
.steps span{flex:1;min-width:110px;text-align:center;padding:8px 10px;border-radius:999px;border:1.5px solid var(--line);font-size:14px;color:var(--muted)}
.steps span.on{border-color:var(--gold);background:var(--cream);color:var(--ink);font-weight:700}
.quote{margin:16px 0 0;padding:14px 16px;border-radius:12px;background:var(--cream);border:1px solid var(--gold-3);min-height:52px}
.quote b{font-size:18px}
.berr{background:#fdecea;border:1px solid #e3a49c;color:#8a2a1f;padding:12px 14px;border-radius:12px;margin-top:14px}
.wtable{width:100%;border-collapse:collapse;margin:14px 0}
.wtable th,.wtable td{padding:10px 8px;border-bottom:1px solid var(--line);text-align:right}
.wtable td b{direction:ltr;display:inline-block;font-size:17px}
.bstatus{text-align:center;padding:10px 0}
.bstatus .ico{width:64px;height:64px;border-radius:50%;margin:0 auto 14px;display:flex;align-items:center;justify-content:center;background:var(--gold);color:#fff;font-size:30px}
.bform button[disabled]{opacity:.55;cursor:not-allowed}
#notice[hidden]{display:none}
</style>
@endpush

@section('main')
<section class="phero"><div class="hero-bg" style="background-image:url(/assets/img/reception_desk.webp)"></div>
<div class="wrap"><nav class="crumbs" aria-label="مسار التنقل"><a href="/">الرئيسية</a> / <span>الحجز</span></nav><div class="kicker">حجز مباشر</div>
<h1 class="display">احجز إقامتك في نارسس صنعاء</h1><p class="lead">اختر ما تريد حجزه وشاهد السعر والتوفر فوراً، ثم ادفع عبر محفظتك ويصلك التأكيد برسالة SMS.</p></div></section>

<section class="sec"><div class="wrap split" style="align-items:start">
 <div class="bform">
  <div class="steps" aria-hidden="true"><span id="st1" class="on">١ · الحجز</span><span id="st2">٢ · الدفع</span><span id="st3">٣ · التأكيد</span></div>

  <div id="notice" class="paybox" hidden style="margin-top:0"></div>
  {{-- Step 1: choose and hold --}}
  <div id="step-choose">
   <h2 class="display" style="font-size:30px;margin-bottom:18px">ماذا تريد أن تحجز؟</h2>
   <div class="grid2">
    <label class="fld full"><span>المرفق</span><select id="facility"></select></label>
    <p class="note full" id="facility-desc" style="grid-column:1/-1;margin-top:-6px"></p>
    <div class="finfo full" id="facility-info" style="grid-column:1/-1" hidden></div>
    <label class="fld"><span id="start-label">تاريخ الوصول</span><input type="date" id="start" required></label>
    <label class="fld" id="end-wrap"><span>تاريخ المغادرة</span><input type="date" id="end"></label>
    <label class="fld"><span>العدد (غرف/وحدات)</span><input type="number" id="quantity" min="1" value="1"></label>
    <label class="fld"><span>عدد الضيوف</span><input type="number" id="guests" min="1" value="2"></label>
   </div>
   <div class="quote" id="quote" aria-live="polite">اختر التاريخ لعرض السعر.</div>
   <div class="grid2" style="margin-top:18px">
    <label class="fld"><span>الاسم الكامل</span><input id="name" autocomplete="name" placeholder="اكتب اسمك"></label>
    <label class="fld"><span>رقم الجوال (تصلك عليه الرسائل)</span><input id="phone" type="tel" inputmode="tel" autocomplete="tel" placeholder="7xxxxxxxx" dir="ltr"></label>
    <label class="fld"><span>كود خصم (إن وُجد)</span><input id="coupon" dir="ltr" autocomplete="off" placeholder="NRXXXXXX" style="text-transform:uppercase"></label>
    <div class="fld" id="wedding-box" hidden style="align-self:end">
     <label style="display:flex;gap:8px;align-items:center;cursor:pointer;font-weight:700;font-size:14.5px"><input type="checkbox" id="is-groom" style="width:auto"> 💍 عريس أو عروس؟</label>
     <input type="date" id="wedding-date" hidden style="margin-top:6px">
     <small class="note" id="wedding-note" style="display:block;margin-top:4px"></small>
    </div>
    <label class="fld" id="birthday-box" hidden><span>🎂 تاريخ ميلادك (اختياري، لتصلك هدية في عيد ميلادك)</span><input type="date" id="birthday"></label>
    <label class="fld full"><span>ملاحظات أو طلبات خاصة</span><textarea id="notes" rows="3" placeholder="مثال: تزيين غرفة عرسان، سرير إضافي، وقت الوصول..."></textarea></label>
   </div>
   <div id="err1" class="berr" hidden></div>
   <button class="btn btn-gold" id="reserve" type="button" style="width:100%;margin-top:18px" disabled>احجز مؤقتاً وانتقل للدفع</button>
   <p class="note">نحجز لك المكان مؤقتاً لمدة {{ config('hotel.hold_minutes') }} دقيقة حتى تكمل الدفع.</p>
  </div>

  {{-- Step 2: pay by wallet --}}
  <div id="step-pay" hidden>
   <h2 class="display" style="font-size:28px;margin-bottom:10px">حجزك رقم <span id="code" dir="ltr"></span></h2>
   <div class="paybox"><i><svg viewBox="0 0 24 24" width="22" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="2" y="6" width="20" height="12" rx="2"/><circle cx="12" cy="12" r="3"/><path d="M6 10v4M18 10v4"/></svg></i>
    <div>المطلوب الآن: <b id="due"></b> ريال يمني<br><span style="color:var(--muted)">المكان محجوز لك حتى الساعة <b id="deadline"></b></span></div></div>
   <p>حوّل المبلغ إلى رقم التاجر في أي محفظة، ثم أدخل رقم العملية. أرسلنا لك هذه البيانات برسالة SMS أيضاً.</p>
   <table class="wtable" id="wallets"></table>
   <div class="grid2">
    <label class="fld"><span>المحفظة التي دفعت منها</span><select id="wallet"></select></label>
    <label class="fld"><span>رقم العملية</span><input id="txn" dir="ltr" autocomplete="off"></label>
    <label class="fld"><span>المبلغ المحوّل (ريال)</span><input type="number" id="amount" min="1" dir="ltr"></label>
    <label class="fld"><span>رقم المحفظة المرسِلة</span><input id="payer" type="tel" inputmode="tel" dir="ltr" placeholder="7xxxxxxxx"></label>
   </div>
   <div id="err2" class="berr" hidden></div>
   <button class="btn btn-gold" id="paybtn" type="button" style="width:100%;margin-top:18px">أرسلت المبلغ، أكّد حجزي</button>
  </div>

  {{-- Step 3: status --}}
  <div id="step-status" class="bstatus" hidden>
   <div class="ico" id="status-ico">✓</div>
   <h2 class="display" style="font-size:28px" id="status-title"></h2>
   <p id="status-text" style="color:var(--muted)"></p>
   <div class="finfo" id="status-info" style="text-align:right;margin:16px 0" hidden></div>
   <p class="note">رقم حجزك: <b id="code2" dir="ltr"></b> · احتفظ به للمراجعة.</p>
  </div>
 </div>

 <aside class="side-card"><h3>تفضّل الاتصال؟</h3><p style="color:#bdb6a8">للحجز والاستفسار أو إذا واجهتك مشكلة في الدفع:</p>
  <a class="tel" href="tel:+967778880838"><span>اتصال وواتساب</span><b>778 880 838</b></a>
  <a class="tel" href="tel:+967733600888"><span>جوال</span><b>733 600 888</b></a>
  <a class="tel" href="tel:+9671600888"><span>هاتف</span><b>01 600 888</b></a>
  <p style="margin-top:20px;color:#bdb6a8">تفضّل الحجز عبر واتساب والدفع عند الوصول؟
   <a href="https://wa.me/967778880838?text=مرحبًا، أرغب في الحجز في فندق نارسس صنعاء" target="_blank" rel="noopener" style="color:var(--gold-2);text-decoration:underline">راسلنا هنا</a>.</p>
  <p style="margin-top:12px;color:#bdb6a8">الاستقبال يعمل على مدار 24 ساعة</p></aside>
</div></section>
@endsection

@push('scripts')
<script>
(function () {
const api = p => '{{ request()->getBaseUrl() }}/api' + p;
const fmt = n => Number(n).toLocaleString('ar-YE');
const $ = id => document.getElementById(id);
const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
const qs = new URLSearchParams(location.search);
const units = {night: 'لليلة', day: 'لليوم', person: 'للشخص'};
const infoTitles = @json(\App\Models\Facility::CONTENT);
// Lists the hotel writes in /admin/facilities. Empty ones are left out.
function showInfo(el, content) {
  const parts = Object.entries(infoTitles).filter(([k]) => content[k]?.length);
  el.innerHTML = parts.map(([k, t]) => `<div class="${k}"><b>${esc(t)}</b><ul>${content[k].map(i => `<li>${esc(i)}</li>`).join('')}</ul></div>`).join('');
  el.hidden = !parts.length;
}
let facilities = [], wallets = [], booking = null;

async function call(path, opts = {}) {
  const r = await fetch(api(path), {headers: {'Accept': 'application/json', 'Content-Type': 'application/json'}, ...opts});
  const body = await r.json().catch(() => ({}));
  if (!r.ok) throw new Error(body.errors ? Object.values(body.errors).flat().join(' ') : (body.message || 'حدث خطأ، حاول مرة أخرى.'));
  return body;
}
function showErr(el, msg) { el.textContent = msg; el.hidden = !msg; }
function current() { return facilities.find(f => f.id == $('facility').value); }
// Dates as the hotel's calendar sees them (Sana'a time), never the UTC date of toISOString().
const iso = d => `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
const parseDay = s => { const [y, m, d] = s.split('-').map(Number); return new Date(y, m - 1, d); };
const hotelToday = '{{ today()->toDateString() }}';

// Links from the rest of the site pass ?type=<room type text> and the quick-booking bar adds checkin/checkout/guests.
function pickFromType(type) {
  if (!type) return null;
  const kind = /شاليه/.test(type) ? 'chalet' : /قاعة|مؤتمر|مناسب/.test(type) ? 'hall' : /مسبح/.test(type) ? 'pool' : /باق/.test(type) ? 'package' : 'room';
  const words = type.replace(/^ال/, '').split(/\s+/).filter(w => w.length > 2).map(w => w.replace(/^ال/, ''));
  const ofKind = facilities.filter(f => f.kind === kind);
  return ofKind.find(f => words.some(w => f.name.includes(w))) || ofKind[0] || null;
}

// Nothing bookable online (no active facility, or online booking switched off): say so at the top
// instead of leaving an empty dropdown, and lock the form so nobody fills it in for nothing.
function closeBooking(msg) {
  $('facility').innerHTML = '<option value="">لا توجد مرافق متاحة للحجز من الموقع حالياً</option>';
  document.querySelectorAll('#step-choose input, #step-choose select, #step-choose textarea').forEach(el => el.disabled = true);
  $('quote').textContent = 'للحجز الآن تواصل معنا عبر واتساب أو الهاتف، والاستقبال يعمل 24 ساعة.';
  $('notice').innerHTML = esc(msg || 'الحجز من الموقع غير متاح حالياً.') +
    ' <a href="https://wa.me/967778880838?text=' + encodeURIComponent('مرحبًا، أرغب في الحجز في فندق نارسس صنعاء') +
    '" target="_blank" rel="noopener" style="color:var(--gold);text-decoration:underline;font-weight:700">احجز عبر واتساب</a>';
  $('notice').hidden = false;
}

async function init() {
  const data = await call('/facilities');
  facilities = data.facilities; wallets = data.wallets;
  if (data.occasions) {
    $('wedding-box').hidden = false;
    $('wedding-note').textContent = `سجّل تاريخ زواجك ونذكّرك بذكراه كل عام، مع هدية خصم ${data.occasions.percent}% من إدارة نارسس.`;
    $('birthday-box').hidden = false;
  }
  if (qs.get('coupon')) $('coupon').value = qs.get('coupon').toUpperCase();
  if (data.booking_notice) { $('notice').textContent = data.booking_notice; $('notice').hidden = false; }
  if (!data.online_booking && !qs.get('code')) facilities = [];
  if (!facilities.length) { closeBooking(data.booking_notice); return; }
  $('facility').innerHTML = facilities.map(f => `<option value="${f.id}">${esc(f.kind_label)} · ${esc(f.name)}</option>`).join('');
  $('wallet').innerHTML = wallets.map(w => `<option value="${w.id}">${esc(w.name)}</option>`).join('');
  $('wallets').innerHTML = '<tr><th>المحفظة</th><th>رقم التاجر</th><th>باسم</th></tr>' +
    wallets.map(w => `<tr><td>${esc(w.name)}</td><td><b>${esc(w.merchant_number)}</b></td><td>${esc(w.merchant_name)}</td></tr>`).join('');

  const today = hotelToday;
  $('start').min = $('end').min = today;
  $('start').value = qs.get('checkin') >= today ? qs.get('checkin') : today;
  if (qs.get('checkout') > $('start').value) $('end').value = qs.get('checkout');
  if (parseInt(qs.get('guests'))) $('guests').value = parseInt(qs.get('guests'));
  const pre = facilities.find(f => f.id == qs.get('facility')) || pickFromType(qs.get('type'));
  if (pre) $('facility').value = pre.id;
  onFacility();

  const saved = qs.get('code');
  if (saved) { booking = await call('/bookings/' + encodeURIComponent(saved)); render(); }
}
function onFacility() {
  const f = current(); if (!f) return;
  $('facility-desc').textContent = (f.description ? f.description + ' ' : '') + `السعر: ${fmt(f.price)} ريال ${units[f.price_unit] ?? ''}` + (f.deposit_percent < 100 ? `، والمطلوب الآن عربون ${f.deposit_percent}% فقط.` : '.');
  showInfo($('facility-info'), f.content);
  $('end-wrap').hidden = f.price_unit !== 'night';
  $('start-label').textContent = f.price_unit === 'night' ? 'تاريخ الوصول' : 'التاريخ';
  if (f.price_unit === 'night' && (!$('end').value || $('end').value <= $('start').value)) {
    const d = parseDay($('start').value); d.setDate(d.getDate() + 1); $('end').value = iso(d);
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
    if ($('coupon').value.trim()) { q.set('coupon_code', $('coupon').value.trim()); q.set('guest_phone', $('phone').value); }
    try {
      const r = await call('/quote?' + q);
      const disc = r.discount > 0 ? `<span style="text-decoration:line-through;color:var(--muted)">${fmt(r.subtotal)}</span> ` : '';
      const cmsg = r.coupon ? (r.coupon.valid ? ` <span style="color:#1a7f37">✓ ${esc(r.coupon.label)}</span>` : ` <span style="color:#8a2a1f">${esc(r.coupon.message)}</span>`) : '';
      $('quote').innerHTML = r.available
        ? `الإجمالي: ${disc}<b>${fmt(r.total)}</b> ريال · المطلوب الآن: <b>${fmt(r.due_now)}</b> ريال${cmsg}`
        : '<span style="color:#8a2a1f">لا يوجد توفر في هذه التواريخ. جرّب تاريخاً آخر أو تواصل معنا.</span>';
      $('reserve').disabled = !r.available;
    } catch (e) { $('quote').textContent = e.message; $('reserve').disabled = true; }
  }, 250);
}
$('facility').addEventListener('change', onFacility);
$('start').addEventListener('input', () => { const f = current(); if (f && f.price_unit === 'night' && $('end').value <= $('start').value) onFacility(); else quote(); });
['end', 'quantity', 'guests', 'coupon', 'phone'].forEach(id => $(id).addEventListener('input', quote));
$('is-groom').addEventListener('change', () => { $('wedding-date').hidden = !$('is-groom').checked; });

$('reserve').onclick = async () => {
  showErr($('err1'), ''); $('reserve').disabled = true;
  const f = current();
  try {
    booking = await call('/bookings', {method: 'POST', body: JSON.stringify({
      facility_id: f.id, start_date: $('start').value, end_date: f.price_unit === 'night' ? $('end').value : $('start').value,
      quantity: +$('quantity').value, guests: +$('guests').value, guest_name: $('name').value, guest_phone: $('phone').value, notes: $('notes').value,
      coupon_code: $('coupon').value.trim() || null,
      wedding_date: $('is-groom').checked && $('wedding-date').value ? $('wedding-date').value : null,
      birthday: $('birthday').value || null,
    })});
    history.replaceState(null, '', '?code=' + encodeURIComponent(booking.code));
    if (typeof gtag === 'function') gtag('event', 'booking_hold', {facility: f.name});
    render();
  } catch (e) { showErr($('err1'), e.message); $('reserve').disabled = false; }
};
$('paybtn').onclick = async () => {
  showErr($('err2'), ''); $('paybtn').disabled = true;
  try {
    booking = await call(`/bookings/${encodeURIComponent(booking.code)}/payments`, {method: 'POST', body: JSON.stringify({
      wallet_id: +$('wallet').value, transaction_ref: $('txn').value, amount: +$('amount').value, payer_phone: $('payer').value,
    })});
    render();
  } catch (e) { showErr($('err2'), e.message); }
  $('paybtn').disabled = false;
};
function render() {
  const s = booking.status;
  const top = document.querySelector('.bform').getBoundingClientRect().top;
  if (top < 0 || top > innerHeight) document.querySelector('.bform').scrollIntoView({behavior: 'smooth', block: 'start'});
  $('step-choose').hidden = true;
  $('step-pay').hidden = s !== 'pending_payment';
  $('step-status').hidden = s === 'pending_payment';
  $('st1').classList.remove('on'); $('st2').classList.toggle('on', s === 'pending_payment'); $('st3').classList.toggle('on', s !== 'pending_payment');
  $('code').textContent = $('code2').textContent = booking.code;
  const due = Math.max(0, booking.amount_due_now - booking.amount_paid);
  $('due').textContent = fmt(due); if (!$('amount').value) $('amount').value = due;
  $('deadline').textContent = booking.hold_expires_at ? new Date(booking.hold_expires_at).toLocaleTimeString('ar-YE', {hour: '2-digit', minute: '2-digit'}) : '';
  const texts = {
    under_review: ['⏳', 'نراجع الدفع الآن', 'استلمنا رقم العملية، وسنؤكد حجزك بعد المراجعة وتصلك رسالة SMS. يمكنك إغلاق الصفحة.'],
    awaiting_confirmation: ['⏳', 'استلمنا الدفع، وحجزك بانتظار التأكيد', 'سيؤكد الفندق حجزك وتصلك رسالة SMS. يمكنك إغلاق الصفحة.'],
    confirmed: ['✓', 'تم تأكيد حجزك', `${booking.facility} · ${booking.start_date}. أهلاً بك في نارسس صنعاء.`],
    expired: ['!', 'انتهت مهلة الدفع', 'تم إلغاء الحجز المؤقت. يمكنك الحجز من جديد.'],
    cancelled: ['!', 'تم إلغاء الحجز', 'للاستفسار تواصل مع الفندق على 778 880 838.'],
  };
  if (texts[s]) { [$('status-ico').textContent, $('status-title').textContent, $('status-text').textContent] = texts[s]; }
  showInfo($('status-info'), {instructions: s === 'expired' || s === 'cancelled' ? [] : booking.instructions});
  if (s === 'under_review' || s === 'awaiting_confirmation') setTimeout(async () => { booking = await call('/bookings/' + encodeURIComponent(booking.code)); render(); }, 20000);
}
init().catch(e => { if (!facilities.length) closeBooking('تعذّر تحميل المرافق، حاول بعد قليل.'); else showErr($('err1'), e.message); });
})();
</script>
@endpush
