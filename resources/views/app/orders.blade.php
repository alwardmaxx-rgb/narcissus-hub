@extends('layouts.app')
@section('title', 'طلبات المطعم')
@section('content')
<div class="tabs">
  <a href="?show=open" @class(['on' => $show === 'open'])>المفتوحة</a>
  <a href="?show=today" @class(['on' => $show === 'today'])>كل طلبات اليوم</a>
  <a href="?show=all" @class(['on' => $show === 'all'])>الكل</a>
</div>
<div class="muted">المُسلّم اليوم: <b>{{ number_format($todayTotal) }}</b> ريال</div>
@php($stepOf = ['new' => 1, 'preparing' => 2, 'on_the_way' => 3, 'delivered' => 4, 'cancelled' => 0])
@php($chip = ['new' => 'c-new', 'preparing' => 'c-prog', 'on_the_way' => 'c-way', 'delivered' => 'c-ok', 'cancelled' => 'c-bad'])
@forelse($orders as $o)
  <div @class(['card', 'new' => $o->status === 'new', 'dim' => ! $o->isOpen()])>
    <div class="row">
      <div @class(['room', 'sm' => mb_strlen((string) $o->location) > 4 || ! $o->location])>{{ $o->location ?: '🛍' }}<small>{{ \App\Models\MenuOrder::LOCATIONS[$o->location_type] ?? '' }}</small></div>
      <div class="grow"><b style="font-size:17px">{{ $o->code }}</b>
        <div class="muted">{{ $o->guest_name }} · {{ $o->created_at->format('H:i') }} (منذ {{ $o->created_at->diffForHumans(null, true) }})@if($o->handler) · {{ $o->handler->name }}@endif</div></div>
      <span class="chip {{ $chip[$o->status] ?? 'c-gray' }}">{{ $o->statusLabel() }}</span>
    </div>
    @if($stepOf[$o->status] ?? 0)<div class="steps">@for($i = 1; $i <= 4; $i++)<i @class(['on' => $i <= $stepOf[$o->status]])></i>@endfor</div>@endif
    <ul class="items">@foreach($o->items as $i)<li><b>{{ $i->quantity }}×</b> {{ $i->name }}</li>@endforeach</ul>
    @if($o->notes)<div class="note">ملاحظة: {{ $o->notes }}</div>@endif
    @if($o->cancel_reason)<div class="muted">سبب الإلغاء: {{ $o->cancel_reason }}</div>@endif
    <div class="row" style="margin-top:8px"><b class="grow">{{ number_format($o->total) }} ريال</b>
      @if($o->guest_phone)<a class="chip c-gray" href="tel:{{ $o->guest_phone }}">📞 <span class="ltr">{{ $o->guest_phone }}</span></a>@endif</div>
    @if(\App\Models\MenuOrder::NEXT[$o->status])
    <div class="btns">
      @foreach(\App\Models\MenuOrder::NEXT[$o->status] as $next)
        @if($next !== 'cancelled')
        <form method="post" action="{{ route('admin.orders.update', $o) }}">@csrf<input type="hidden" name="status" value="{{ $next }}">
          <button @class(['b-ok' => $next === 'delivered'])>{{ ['preparing' => 'استلام وبدء التحضير', 'on_the_way' => 'خرج للتوصيل', 'delivered' => 'تم التسليم'][$next] }}</button></form>
        @endif
      @endforeach
    </div>
    @if(in_array('cancelled', \App\Models\MenuOrder::NEXT[$o->status]))
      <details class="more"><summary>✕ إلغاء الطلب</summary>
        <form method="post" action="{{ route('admin.orders.update', $o) }}">@csrf<input type="hidden" name="status" value="cancelled">
          <input name="reason" placeholder="سبب الإلغاء" required maxlength="200"><button class="b-bad">إلغاء الطلب</button></form>
      </details>
    @endif
    @endif
  </div>
@empty
  <div class="empty"><b>🍽</b>لا توجد طلبات {{ $show === 'open' ? 'مفتوحة' : '' }} الآن.</div>
@endforelse
@endsection
