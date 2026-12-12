@extends('layouts.admin')
@section('title', 'طلبات المطعم')
@section('content')
<style>
.orders{display:grid;grid-template-columns:repeat(auto-fill,minmax(280px,1fr));gap:12px}
.order{background:#fff;border:1px solid var(--line);border-radius:10px;padding:14px;display:flex;flex-direction:column;gap:6px}
.order.new{border:2px solid #d4a72c;background:#fffdf3}
.order h3{margin:0;font-size:17px;display:flex;justify-content:space-between;gap:8px}
.order .where{font-size:18px;font-weight:bold}
.order ul{margin:4px 0;padding-inline-start:18px}
.order .acts{display:flex;gap:6px;flex-wrap:wrap;margin-top:auto}
.order .acts form{display:flex;gap:6px;flex-wrap:wrap}
.badge.new{background:#fff8c5;color:var(--warn)}.badge.preparing{background:#ddf4ff;color:#0969da}.badge.on_the_way{background:#fbefff;color:#8250df}
.badge.delivered{background:#dafbe1;color:var(--ok)}
.tabs{display:flex;gap:8px;align-items:center;flex-wrap:wrap;margin-bottom:12px}
.tabs a{padding:6px 12px;border:1px solid var(--line);border-radius:20px;background:#fff;text-decoration:none}.tabs a.on{background:var(--accent);color:#fff;border-color:var(--accent)}
</style>
<div class="tabs">
  <a href="?show=open" @class(['on' => $show==='open'])>المفتوحة</a>
  <a href="?show=today" @class(['on' => $show==='today'])>كل طلبات اليوم</a>
  <a href="?show=all" @class(['on' => $show==='all'])>الكل</a>
  <span class="muted">المُسلّم اليوم: {{ number_format($todayTotal) }} ريال</span>
  <button type="button" class="secondary" id="sound" style="margin-right:auto">تفعيل التنبيه الصوتي</button>
</div>
<p class="muted" style="margin-top:0">تتحدث الصفحة تلقائياً عند وصول طلب جديد.</p>
<div class="orders">
@forelse($orders as $o)
  <div @class(['order', 'new' => $o->status==='new'])>
    <h3><span>{{ $o->code }}</span><span class="badge {{ $o->status }}">{{ $o->statusLabel() }}</span></h3>
    <div class="where">{{ $o->whereLabel() }}</div>
    <div>{{ $o->guest_name }} @if($o->guest_phone)· <a href="tel:{{ $o->guest_phone }}" dir="ltr">{{ $o->guest_phone }}</a>@endif</div>
    <div class="muted">{{ $o->created_at->format('H:i') }} · منذ {{ $o->created_at->diffForHumans(null, true) }}@if($o->handler) · {{ $o->handler->name }}@endif</div>
    <ul>@foreach($o->items as $i)<li><strong>{{ $i->quantity }}×</strong> {{ $i->name }}</li>@endforeach</ul>
    @if($o->notes)<div style="background:#fff8c5;padding:6px 8px;border-radius:6px">ملاحظة: {{ $o->notes }}</div>@endif
    @if($o->cancel_reason)<div class="muted">سبب الإلغاء: {{ $o->cancel_reason }}</div>@endif
    <div><strong>{{ number_format($o->total) }} ريال</strong></div>
    @if(\App\Models\MenuOrder::NEXT[$o->status])
    <div class="acts">
      @foreach(\App\Models\MenuOrder::NEXT[$o->status] as $next)
        @if($next !== 'cancelled')
        <form method="post" action="{{ route('admin.orders.update', $o) }}">@csrf
          <input type="hidden" name="status" value="{{ $next }}">
          <button>{{ ['preparing'=>'استلام وبدء التحضير','on_the_way'=>'خرج للتوصيل','delivered'=>'تم التسليم'][$next] }}</button>
        </form>
        @endif
      @endforeach
      @if(in_array('cancelled', \App\Models\MenuOrder::NEXT[$o->status]))
        <form method="post" action="{{ route('admin.orders.update', $o) }}" onsubmit="return this.reason.value.trim()!=='' || (this.reason.focus(), false)">@csrf
          <input type="hidden" name="status" value="cancelled">
          <input name="reason" placeholder="سبب الإلغاء" style="width:140px">
          <button class="danger">إلغاء</button>
        </form>
      @endif
    </div>
    @endif
  </div>
@empty
  <p class="muted">لا توجد طلبات {{ $show==='open' ? 'مفتوحة' : '' }} الآن.</p>
@endforelse
</div>
<script>
{
  const latest = {{ $latestId }};
  let ring = false, ctx = null;
  const btn = document.getElementById('sound');
  try { ring = localStorage.getItem('orders-sound') === '1'; } catch (e) {}
  const label = () => btn.textContent = ring ? 'التنبيه الصوتي مفعّل' : 'تفعيل التنبيه الصوتي';
  label();
  btn.addEventListener('click', () => {
    ring = !ring; label();
    try { localStorage.setItem('orders-sound', ring ? '1' : '0'); } catch (e) {}
    if (ring) beep();
  });
  function beep() {
    try {
      ctx = ctx || new (window.AudioContext || window.webkitAudioContext)();
      [0, 0.25, 0.5].forEach(t => {
        const o = ctx.createOscillator(), g = ctx.createGain();
        o.frequency.value = 880; o.connect(g); g.connect(ctx.destination);
        g.gain.setValueAtTime(0.3, ctx.currentTime + t); g.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + t + 0.2);
        o.start(ctx.currentTime + t); o.stop(ctx.currentTime + t + 0.22);
      });
    } catch (e) {}
  }
  async function poll() {
    try {
      const r = await fetch('{{ route('admin.orders.feed') }}', {headers: {Accept: 'application/json'}});
      if (!r.ok) return;
      const d = await r.json();
      if (d.latest_id > latest) {
        if (ring) beep();
        document.title = '(' + d.new_count + ') طلب جديد';
        setTimeout(() => location.reload(), ring ? 1200 : 0);
      }
    } catch (e) {}
  }
  setInterval(poll, 10000);
  setInterval(() => { if (!document.querySelector('input[name=reason]:focus')) location.reload(); }, 120000);
}
</script>
@endsection
