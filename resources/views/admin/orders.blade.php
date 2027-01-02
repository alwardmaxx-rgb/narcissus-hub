@extends('layouts.admin')
@section('title', 'طلبات المطعم')
@section('content')
<div class="page-head">
  <div class="tabs" style="margin:0">
    <a href="?show=open" @class(['on' => $show==='open'])>المفتوحة</a>
    <a href="?show=today" @class(['on' => $show==='today'])>كل طلبات اليوم</a>
    <a href="?show=all" @class(['on' => $show==='all'])>الكل</a>
  </div>
  <button type="button" class="secondary" id="sound">تفعيل التنبيه الصوتي</button>
</div>
<p class="muted">المُسلّم اليوم: <b>{{ number_format($todayTotal) }} ريال</b> · تتحدث الصفحة تلقائياً عند وصول طلب جديد.</p>
<div class="orders">
@forelse($orders as $o)
  <div @class(['order', 'new' => $o->status==='new'])>
    <div class="top"><span>{{ $o->code }} · {{ $o->created_at->format('H:i') }}</span><span class="badge dot {{ $o->status }}">{{ $o->statusLabel() }}</span></div>
    <div><div class="where">{{ $o->whereLabel() }}</div>
    <div>{{ $o->guest_name }} @if($o->guest_phone)· <a href="tel:{{ $o->guest_phone }}" dir="ltr">{{ $o->guest_phone }}</a>@endif</div>
    <div class="muted small">منذ {{ $o->created_at->diffForHumans(null, true) }}@if($o->handler) · {{ $o->handler->name }}@endif</div></div>
    <ul>@foreach($o->items as $i)<li><strong>{{ $i->quantity }}×</strong> {{ $i->name }}</li>@endforeach</ul>
    @if($o->notes)<div class="note warn">@icon('info')<span>{{ $o->notes }}</span></div>@endif
    @if($o->cancel_reason)<div class="muted">سبب الإلغاء: {{ $o->cancel_reason }}</div>@endif
    <div class="total">{{ number_format($o->total) }} ريال</div>
    @if(\App\Models\MenuOrder::NEXT[$o->status])
    <div class="do">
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
          <input name="reason" placeholder="سبب الإلغاء" aria-label="سبب الإلغاء">
          <button class="danger">إلغاء</button>
        </form>
      @endif
    </div>
    @endif
  </div>
@empty
  <div class="card empty" style="grid-column:1/-1">@icon('orders')لا توجد طلبات {{ $show==='open' ? 'مفتوحة' : '' }} الآن.</div>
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
