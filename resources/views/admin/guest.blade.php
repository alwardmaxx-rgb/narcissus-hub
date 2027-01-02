@extends('layouts.admin')
@section('title', $guest->name)
@section('content')
@php($d = (int) \App\Models\Setting::get('points_for_discount'))
@php($f = (int) \App\Models\Setting::get('points_for_free_night'))
<div class="card">
  <div class="card-head" style="margin:0">
    <div style="display:flex;align-items:center;gap:14px"><span class="avatar">{{ mb_substr($guest->name, 0, 1) }}</span><div><h2>{{ $guest->name }}</h2><a href="tel:{{ $guest->phone }}" dir="ltr">{{ $guest->phone }}</a></div></div>
    <form method="post" action="{{ route('admin.guests.optout', $guest) }}" class="acts">@csrf<span class="muted">الرسائل التسويقية: {{ $guest->marketing_opt_out ? 'لا يستقبل' : 'يستقبل' }}</span><button class="secondary sm">{{ $guest->marketing_opt_out ? 'إعادة' : 'إيقاف' }}</button></form>
  </div>
</div>
<div class="kpis">
  <div class="kpi"><span>رصيد النقاط</span><b>{{ number_format($guest->points) }}</b></div>
  <div class="kpi"><span>الإقامات</span><b>{{ $guest->stays }}</b></div>
  <div class="kpi"><span>آخر زيارة</span><b>{{ $guest->last_stay_on?->format('Y-m-d') ?? '—' }}</b></div>
</div>
<div class="cols">
<div class="stackv">
  <div class="card">
    <h3>@icon('occasion')استبدال النقاط</h3>
    <div class="acts">
      <form method="post" action="{{ route('admin.guests.redeem', $guest) }}">@csrf<input type="hidden" name="reward" value="discount">
        <button @disabled($guest->points < $d)>خصم {{ \App\Models\Setting::get('points_discount_percent') }}% مقابل {{ $d }} نقطة</button></form>
      <form method="post" action="{{ route('admin.guests.redeem', $guest) }}">@csrf<input type="hidden" name="reward" value="free_night">
        <button @disabled($guest->points < $f)>ليلة مجانية مقابل {{ $f }} نقطة</button></form>
    </div>
    <p class="muted small" style="margin-top:10px">يُنشأ كود خاص برقم الضيف ويصله برسالة، صالح 6 أشهر.</p>
    <hr class="sep">
    <form method="post" action="{{ route('admin.guests.points', $guest) }}" class="row">@csrf
      <div><label>إضافة أو خصم نقاط يدوياً</label><input type="number" name="points" placeholder="مثال: 20 أو ‎-10" required></div>
      <div><label>السبب</label><input name="reason" required maxlength="100"></div>
      <div class="fit"><button class="secondary">حفظ</button></div>
    </form>
  </div>
  <div class="card"><h3>@icon('trend')حركة النقاط</h3>
    @if($transactions->isEmpty())<p class="muted">لا توجد حركة.</p>@else
    <div class="table"><table><tr><th>التاريخ</th><th>النقاط</th><th>السبب</th><th>بواسطة</th></tr>
      @foreach($transactions as $t)<tr><td><bdi dir="ltr">{{ $t->created_at->format('Y-m-d') }}</bdi></td><td><bdi dir="ltr" class="strong {{ $t->points > 0 ? 'ok-text' : 'bad' }}">{{ $t->points > 0 ? '+' : '' }}{{ $t->points }}</bdi></td><td>{{ $t->reason }}@if($t->booking) · <a href="{{ route('admin.bookings.show', $t->booking) }}">{{ $t->booking->code }}</a>@endif</td><td>{{ $t->user?->name ?? 'تلقائي' }}</td></tr>@endforeach
    </table></div>@endif</div>
</div>
<div class="stackv">
  <div class="card"><h3>@icon('bookings')الحجوزات</h3>
    <div class="table"><table><tr><th>الحجز</th><th>الفترة</th><th>الحالة</th></tr>
      @foreach($bookings as $b)<tr><td><div><a class="who" href="{{ route('admin.bookings.show', $b) }}">{{ $b->code }}</a><span class="sub">{{ $b->facility->name }}</span></div></td><td><div><bdi dir="ltr">{{ $b->start_date->format('Y-m-d') }}</bdi><span class="sub">إلى <bdi dir="ltr">{{ $b->end_date->format('Y-m-d') }}</bdi></span></div></td><td><span class="badge dot {{ $b->status->value }}">{{ $b->status->label() }}</span></td></tr>@endforeach
    </table></div></div>
  <div class="card"><h3>@icon('ticket')أكواد الخصم</h3>
    @if($coupons->isEmpty())<p class="muted">لا توجد أكواد.</p>@else
    <div class="table"><table><tr><th>الكود</th><th>الهدية</th><th>السبب</th><th>الحالة</th></tr>
      @foreach($coupons as $c)<tr><td><b dir="ltr">{{ $c->code }}</b></td><td>{{ $c->label() }}</td><td>{{ $c->reason ?? '—' }}</td><td>@if($c->used_at)استُخدم@elseif($c->expires_on->isPast())منتهي@else حتى <bdi dir="ltr">{{ $c->expires_on->format('Y-m-d') }}</bdi>@endif</td></tr>@endforeach
    </table></div>@endif</div>
</div>
</div>
@endsection
