<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>المنيو · {{ config('hotel.name') }}</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@400;500;700;800&display=swap" rel="stylesheet">
<style>
:root{color-scheme:light;--bg:#f8f5ee;--card:#fff;--ink:#1a1a1a;--mute:#6b665c;--line:#e7e1d4;--dark:#161514;--gold:#b8923f;--gold2:#d9b25c;--bad:#b42318}
*{box-sizing:border-box;min-width:0}
body{margin:0;background:var(--bg);color:var(--ink);font:16px/1.5 Tajawal,"Segoe UI",Tahoma,sans-serif;padding-bottom:96px}
button{font:inherit;cursor:pointer}
a{color:inherit}
.hero{background:var(--dark);color:#fff;padding:18px 16px 22px;text-align:center}
.hero .top{display:flex;justify-content:space-between;align-items:center;max-width:760px;margin:0 auto}
.hero .top a{color:var(--gold2);text-decoration:none;font-size:14px;min-height:44px;display:inline-flex;align-items:center}
.hero img{width:72px;height:72px;border-radius:18px;background:#fcfcfc}
.hero h1{margin:10px 0 0;font-size:clamp(26px,7vw,36px);line-height:1.1;color:var(--gold2)}
.hero p{margin:4px 0 0;color:#cfc7b6;font-size:14px}
.where{display:inline-block;margin-top:10px;background:#2a261f;color:#fff;border-radius:999px;padding:4px 14px;font-size:14px}
nav.cats{position:sticky;top:0;z-index:5;background:var(--bg);border-bottom:1px solid var(--line);display:flex;gap:8px;overflow-x:auto;padding:10px 16px;scrollbar-width:none}
nav.cats a{flex:none;padding:8px 16px;border-radius:999px;background:var(--card);border:1px solid var(--line);text-decoration:none;font-weight:700;font-size:15px}
nav.cats a.on{background:var(--dark);color:var(--gold2);border-color:var(--dark)}
main{max-width:760px;margin:0 auto;padding:0 16px}
section h2{margin:22px 0 10px;font-size:22px;display:flex;align-items:baseline;gap:10px;scroll-margin-top:64px}
section h2 small{color:var(--gold);font-size:14px;font-weight:500}
.list{display:grid;gap:10px}
@media(min-width:640px){.list{grid-template-columns:1fr 1fr}}
.item{display:flex;gap:12px;align-items:center;background:var(--card);border:1px solid var(--line);border-radius:16px;padding:10px}
.item img{width:72px;height:72px;border-radius:12px;object-fit:cover;flex:none;background:#f3efe6}
.item .t{flex:1}
.item b{display:block;font-size:16px}
.item .en{color:var(--mute);font-size:13px}
.item .p{color:var(--gold);font-weight:800;margin-top:2px}
.item .p span{color:var(--mute);font-weight:400;font-size:13px;margin-right:6px;white-space:nowrap}
.item.na{opacity:.5}
.qty{display:flex;align-items:center;gap:4px;flex:none}
.qty button{width:40px;height:40px;border-radius:50%;border:1px solid var(--line);background:var(--bg);font-size:22px;line-height:1;display:grid;place-items:center}
.qty button.add{background:var(--dark);color:var(--gold2);border-color:var(--dark)}
.qty output{min-width:22px;text-align:center;font-weight:800}
.qty [hidden]{display:none}
.bar{position:fixed;inset:auto 0 0 0;padding:12px 16px calc(12px + env(safe-area-inset-bottom));background:linear-gradient(transparent,var(--bg) 30%)}
.bar button{width:100%;max-width:728px;margin:0 auto;display:flex;justify-content:space-between;align-items:center;min-height:56px;padding:0 20px;border:0;border-radius:16px;background:var(--gold);color:#fff;font-weight:800;font-size:17px}
.sheet{position:fixed;inset:0;z-index:20;background:rgb(0 0 0/.45);display:flex;align-items:flex-end;justify-content:center}
.sheet[hidden]{display:none}
.panel{background:var(--bg);width:100%;max-width:640px;max-height:92vh;overflow:auto;border-radius:22px 22px 0 0;padding:18px 16px calc(18px + env(safe-area-inset-bottom))}
.panel h3{margin:0 0 10px;font-size:20px;display:flex;justify-content:space-between;align-items:center}
.panel h3 button{border:0;background:none;font-size:26px;width:44px;height:44px}
.line{display:flex;justify-content:space-between;gap:10px;padding:8px 0;border-bottom:1px dashed var(--line)}
.total{display:flex;justify-content:space-between;font-weight:800;font-size:18px;margin:12px 0}
label{display:block;font-size:14px;color:var(--mute);margin:10px 0 4px}
input,textarea,select{font:inherit;font-size:16px;width:100%;padding:12px;border:1px solid var(--line);border-radius:12px;background:#fff}
input:focus,textarea:focus,button:focus-visible,a:focus-visible{outline:3px solid var(--gold2);outline-offset:2px}
.seg{display:grid;grid-template-columns:repeat(3,1fr);gap:6px}
.seg button{min-height:46px;border-radius:12px;border:1px solid var(--line);background:#fff;font-weight:700}
.seg button.on{background:var(--dark);color:var(--gold2);border-color:var(--dark)}
.go{width:100%;min-height:54px;border:0;border-radius:14px;background:var(--dark);color:var(--gold2);font-weight:800;font-size:17px;margin-top:14px}
.go:disabled{opacity:.6}
.err{background:#ffebe9;color:var(--bad);padding:10px;border-radius:10px;margin-top:10px}
.track{background:var(--card);border:2px solid var(--gold);border-radius:18px;padding:16px;margin:16px 0}
.track h3{margin:0;font-size:18px}
.steps{display:flex;gap:6px;margin:12px 0}
.steps div{flex:1;text-align:center;font-size:12px;color:var(--mute)}
.steps div::before{content:"";display:block;height:6px;border-radius:3px;background:var(--line);margin-bottom:6px}
.steps div.done{color:var(--ink);font-weight:700}.steps div.done::before{background:var(--gold)}
.note{color:var(--mute);font-size:13px;text-align:center;margin:20px 0}
@media(prefers-reduced-motion:reduce){*{scroll-behavior:auto!important}}
</style>
</head>
<body>
<header class="hero">
  <div class="top"><a href="{{ route('links') }}" id="back">‹ الرجوع</a><span></span></div>
  <img src="{{ asset('images/logo.png') }}" alt="شعار {{ config('hotel.name') }}">
  <h1>مطعم وكافيتريا نارسس</h1>
  <p>اختر ما تحب، ونوصله لغرفتك أو طاولتك</p>
  <span class="where" id="where" hidden></span>
</header>
<nav class="cats" id="cats" aria-label="أقسام المنيو"></nav>
<main>
  <div id="track"></div>
  <div id="menu"></div>
  <p class="note">الأسعار بالريال اليمني · السعرات الحرارية تقريبية</p>
</main>

<div class="bar" id="bar" hidden><button id="open"><span id="count"></span><span>عرض السلة والطلب</span><span id="sum"></span></button></div>

<div class="sheet" id="sheet" hidden role="dialog" aria-modal="true" aria-labelledby="sheet-title">
  <form class="panel" id="form" novalidate>
    <h3><span id="sheet-title">طلبك</span><button type="button" id="close" aria-label="إغلاق">×</button></h3>
    <div id="lines"></div>
    <div class="total"><span>الإجمالي</span><span id="total"></span></div>
    <label>أين نوصل طلبك؟</label>
    <div class="seg" id="seg">
      <button type="button" data-v="room">غرفة</button>
      <button type="button" data-v="table">طاولة</button>
      <button type="button" data-v="pickup">استلام</button>
    </div>
    <div id="loc-wrap"><label for="loc" id="loc-label">رقم الغرفة</label><input id="loc" inputmode="numeric" maxlength="20" autocomplete="off"></div>
    <label for="name">الاسم</label><input id="name" autocomplete="name" maxlength="80" required>
    <label for="phone">رقم الجوال (اختياري)</label><input id="phone" inputmode="tel" placeholder="7XXXXXXXX" autocomplete="tel" dir="ltr" style="text-align:right">
    <label for="notes">ملاحظات (اختياري)</label><textarea id="notes" rows="2" maxlength="500" placeholder="مثلاً: بدون بصل، صوص إضافي"></textarea>
    <div class="err" id="err" hidden></div>
    <button class="go" id="send">إرسال الطلب</button>
    <p class="note" style="margin:10px 0 0">الدفع عند الاستلام.</p>
  </form>
</div>

<script>
{
const MENU = {!! json_encode($menu, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!};
const API = @json(url('/api/menu'));
const fmt = n => Number(n).toLocaleString('en-US');
const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({"&":"&amp;","<":"&lt;",">":"&gt;",'"':"&quot;","'":"&#39;"}[c]));
const $ = id => document.getElementById(id);
const store = {
  get(k, d) { try { return JSON.parse(localStorage.getItem(k)) ?? d; } catch (e) { return d; } },
  set(k, v) { try { localStorage.setItem(k, JSON.stringify(v)); } catch (e) {} },
};
const items = {};
MENU.forEach(c => c.items.forEach(i => items[i.id] = i));
let cart = store.get('menu-cart', {});
for (const id in cart) if (!items[id] || !items[id].available) delete cart[id];

// A room or table QR code adds ?room=204 or ?table=5 to the address.
const qs = new URLSearchParams(location.search);
let where = qs.get('room') ? 'room' : qs.get('table') ? 'table' : store.get('menu-where', 'room');
let loc = qs.get('room') || qs.get('table') || store.get('menu-loc', '');
if (qs.get('room') || qs.get('table')) { $('where').hidden = false; $('where').textContent = (where === 'room' ? 'غرفة ' : 'طاولة ') + loc; }
$('back').href += location.search;

$('cats').innerHTML = MENU.map((c, i) => `<a href="#c${c.id}" data-i="${i}">${esc(c.name)}</a>`).join('');
$('menu').innerHTML = MENU.map(c => `<section id="c${c.id}"><h2>${esc(c.name)} <small>${esc(c.name_en)}</small></h2><div class="list">${
  c.items.map(i => `<div class="item${i.available || i.price === null ? '' : ' na'}" data-id="${i.id}">
    ${i.image ? `<img src="${esc(i.image)}" alt="" loading="lazy">` : ''}
    <div class="t"><b>${esc(i.name)}</b><div class="en">${esc(i.name_en)}</div>
      <div class="p">${i.price === null ? '<span style="margin:0">السعر يُحدد قريباً</span>' : fmt(i.price) + ' ريال'}${i.kcal ? `<span>${fmt(i.kcal)} kcal</span>` : ''}</div></div>
    ${i.available ? `<div class="qty"><button type="button" class="minus" aria-label="إنقاص" hidden>−</button><output hidden></output><button type="button" class="add" aria-label="إضافة ${esc(i.name)}">+</button></div>` : (i.price === null ? '' : '<span class="en">غير متوفر الآن</span>')}
  </div>`).join('')}</div></section>`).join('');

function render() {
  let n = 0, sum = 0;
  for (const id in cart) { n += cart[id]; sum += cart[id] * items[id].price; }
  document.querySelectorAll('.item[data-id]').forEach(el => {
    const q = cart[el.dataset.id] || 0, m = el.querySelector('.minus'), o = el.querySelector('output');
    if (!m) return;
    m.hidden = o.hidden = !q; o.textContent = q;
  });
  $('bar').hidden = !n;
  $('count').textContent = n + (n === 1 ? ' صنف' : ' أصناف');
  $('sum').textContent = fmt(sum) + ' ريال';
  $('lines').innerHTML = Object.keys(cart).map(id => `<div class="line"><span>${cart[id]}× ${esc(items[id].name)}</span><span>${fmt(cart[id] * items[id].price)}</span></div>`).join('');
  $('total').textContent = fmt(sum) + ' ريال';
  store.set('menu-cart', cart);
  if (!n) $('sheet').hidden = true;
}
$('menu').addEventListener('click', e => {
  const b = e.target.closest('button'); if (!b) return;
  const id = b.closest('.item').dataset.id;
  cart[id] = (cart[id] || 0) + (b.classList.contains('add') ? 1 : -1);
  if (cart[id] <= 0) delete cart[id];
  render();
});

function setWhere(v) {
  where = v;
  document.querySelectorAll('#seg button').forEach(b => b.classList.toggle('on', b.dataset.v === v));
  $('loc-wrap').hidden = v === 'pickup';
  $('loc-label').textContent = v === 'table' ? 'رقم الطاولة' : 'رقم الغرفة';
}
$('seg').addEventListener('click', e => { const b = e.target.closest('button'); if (b) setWhere(b.dataset.v); });
setWhere(where);
$('loc').value = loc;
$('name').value = store.get('menu-name', '');
$('phone').value = store.get('menu-phone', '');

let lastFocus = null;
$('open').addEventListener('click', () => { lastFocus = document.activeElement; $('sheet').hidden = false; $('close').focus(); });
const close = () => { $('sheet').hidden = true; lastFocus?.focus(); };
$('close').addEventListener('click', close);
$('sheet').addEventListener('click', e => { if (e.target === $('sheet')) close(); });
document.addEventListener('keydown', e => { if (e.key === 'Escape' && !$('sheet').hidden) close(); });

$('form').addEventListener('submit', async e => {
  e.preventDefault();
  const err = $('err'); err.hidden = true;
  const body = {
    guest_name: $('name').value.trim(), guest_phone: $('phone').value.trim(),
    location_type: where, location: $('loc').value.trim(), notes: $('notes').value.trim(),
    items: Object.keys(cart).map(id => ({id: Number(id), quantity: cart[id]})),
  };
  if (!body.guest_name) { err.textContent = 'اكتب اسمك.'; err.hidden = false; return; }
  if (where !== 'pickup' && !body.location) { err.textContent = where === 'table' ? 'اكتب رقم الطاولة.' : 'اكتب رقم الغرفة.'; err.hidden = false; return; }
  $('send').disabled = true; $('send').textContent = 'جارٍ الإرسال…';
  try {
    const r = await fetch(API + '/orders', {method: 'POST', headers: {'Content-Type': 'application/json', Accept: 'application/json'}, body: JSON.stringify(body)});
    const d = await r.json().catch(() => ({}));
    if (!r.ok) {
      err.textContent = d.errors ? Object.values(d.errors).flat().join(' ') : (r.status === 429 ? 'محاولات كثيرة. انتظر دقيقة ثم أعد المحاولة.' : 'تعذّر إرسال الطلب. حاول مرة أخرى.');
      err.hidden = false; return;
    }
    store.set('menu-name', body.guest_name); store.set('menu-phone', body.guest_phone);
    store.set('menu-where', where); store.set('menu-loc', body.location);
    const mine = store.get('menu-orders', []); mine.unshift(d.code); store.set('menu-orders', mine.slice(0, 5));
    cart = {}; $('notes').value = ''; render(); close();
    showTrack(d); window.scrollTo({top: 0, behavior: 'smooth'});
  } catch (x) {
    err.textContent = 'لا يوجد اتصال بالإنترنت. حاول مرة أخرى.'; err.hidden = false;
  } finally {
    $('send').disabled = false; $('send').textContent = 'إرسال الطلب';
  }
});

// Order tracking: the guest's latest order, refreshed until it is delivered or cancelled.
const STEPS = [['new', 'استلمنا طلبك'], ['preparing', 'قيد التحضير'], ['on_the_way', 'في الطريق'], ['delivered', 'تم التسليم']];
let timer = null;
function showTrack(d) {
  const idx = STEPS.findIndex(s => s[0] === d.status);
  const done = d.status === 'delivered' || d.status === 'cancelled';
  $('track').innerHTML = `<div class="track" role="status">
    <h3>طلبك ${esc(d.code)} · ${esc(d.status_label)}</h3>
    <div class="en">${esc(d.where)} · ${fmt(d.total)} ريال</div>
    ${d.status === 'cancelled'
      ? `<p style="color:var(--bad)">تم إلغاء الطلب${d.cancel_reason ? ': ' + esc(d.cancel_reason) : ''}. للاستفسار اتصل بالاستقبال.</p>`
      : `<div class="steps">${STEPS.map((s, i) => `<div class="${i <= idx ? 'done' : ''}">${s[1]}</div>`).join('')}</div>`}
    <div class="en">${d.items.map(i => `${i.quantity}× ${esc(i.name)}`).join('، ')}</div>
  </div>`;
  clearTimeout(timer);
  if (!done) timer = setTimeout(() => refresh(d.code), 15000);
}
async function refresh(code) {
  try {
    const r = await fetch(API + '/orders/' + encodeURIComponent(code), {headers: {Accept: 'application/json'}});
    if (r.ok) { showTrack(await r.json()); return; }
  } catch (e) {}
  timer = setTimeout(() => refresh(code), 30000);
}
const recent = store.get('menu-orders', [])[0];
if (recent) refresh(recent);

// Highlight the category in view.
const tabs = [...document.querySelectorAll('#cats a')];
const spy = new IntersectionObserver(es => es.forEach(en => {
  if (!en.isIntersecting) return;
  tabs.forEach(t => t.classList.toggle('on', t.getAttribute('href') === '#' + en.target.id));
  tabs.find(t => t.classList.contains('on'))?.scrollIntoView({block: 'nearest', inline: 'center'});
}), {rootMargin: '-70px 0px -70% 0px'});
document.querySelectorAll('section').forEach(s => spy.observe(s));
render();
}
</script>
</body>
</html>
