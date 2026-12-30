@extends('layouts.admin')
@section('title', $guest->name)
@section('content')
<div class="card">
  <h2 style="margin-top:0">{{ $guest->name }} <span class="muted" dir="ltr">{{ $guest->phone }}</span></h2>
  <div class="grid">
    <div><span class="muted">رصيد النقاط</span><br><b style="font-size:24px">{{ number_format($guest->points) }}</b></div>
    <div><span class="muted">الإقامات</span><br>{{ $guest->stays }}</div>
    <div><span class="muted">آخر زيارة</span><br>{{ $guest->last_stay_on?->format('Y-m-d') ?? '—' }}</div>
    <div><span class="muted">الرسائل التسويقية</span><br>{{ $guest->marketing_opt_out ? 'لا يستقبل' : 'يستقبل' }}
      <form method="post" action="{{ route('admin.guests.optout', $guest) }}" style="display:inline">@csrf<button class="secondary">{{ $guest->marketing_opt_out ? 'إعادة' : 'إيقاف' }}</button></form></div>
  </div>
</div>
<div class="card">
  <h3 style="margin-top:0">استبدال النقاط</h3>
  <div class="row">
    @php($d = (int) \App\Models\Setting::get('points_for_discount'))
    @php($f = (int) \App\Models\Setting::get('points_for_free_night'))
    <form method="post" action="{{ route('admin.guests.redeem', $guest) }}">@csrf<input type="hidden" name="reward" value="discount">
      <button @disabled($guest->points < $d)>خصم {{ \App\Models\Setting::get('points_discount_percent') }}% مقابل {{ $d }} نقطة</button></form>
    <form method="post" action="{{ route('admin.guests.redeem', $guest) }}">@csrf<input type="hidden" name="reward" value="free_night">
      <button @disabled($guest->points < $f)>ليلة مجانية مقابل {{ $f }} نقطة</button></form>
  </div>
  <p class="muted">يُنشأ كود خاص برقم الضيف ويصله برسالة، صالح 6 أشهر.</p>
  <form method="post" action="{{ route('admin.guests.points', $guest) }}" class="row">@csrf
    <div><label>إضافة أو خصم نقاط يدوياً</label><input type="number" name="points" placeholder="مثال: 20 أو ‎-10" required></div>
    <div><label>السبب</label><input name="reason" required maxlength="100"></div>
    <div style="flex:0"><button class="secondary">حفظ</button></div>
  </form>
</div>
<div class="card"><h3 style="margin-top:0">حركة النقاط</h3>
<table><tr><th>التاريخ</th><th>النقاط</th><th>السبب</th><th>بواسطة</th></tr>
  @forelse($transactions as $t)<tr><td>{{ $t->created_at->format('Y-m-d') }}</td><td style="color:{{ $t->points > 0 ? 'var(--ok)' : 'var(--bad)' }}">{{ $t->points > 0 ? '+' : '' }}{{ $t->points }}</td><td>{{ $t->reason }}@if($t->booking) · <a href="{{ route('admin.bookings.show', $t->booking) }}">{{ $t->booking->code }}</a>@endif</td><td>{{ $t->user?->name ?? 'تلقائي' }}</td></tr>
  @empty<tr><td colspan="4" class="muted">لا توجد حركة.</td></tr>@endforelse
</table></div>
<div class="card"><h3 style="margin-top:0">أكواد الخصم</h3>
<table><tr><th>الكود</th><th>الهدية</th><th>السبب</th><th>الحالة</th></tr>
  @forelse($coupons as $c)<tr><td dir="ltr"><b>{{ $c->code }}</b></td><td>{{ $c->label() }}</td><td>{{ $c->reason ?? '—' }}</td><td>{{ $c->used_at ? 'استُخدم' : ($c->expires_on->isPast() ? 'منتهي' : 'حتى '.$c->expires_on->format('Y-m-d')) }}</td></tr>
  @empty<tr><td colspan="4" class="muted">لا توجد أكواد.</td></tr>@endforelse
</table></div>
<div class="card"><h3 style="margin-top:0">الحجوزات</h3>
<table><tr><th>الحجز</th><th>المرفق</th><th>الفترة</th><th>الحالة</th></tr>
  @foreach($bookings as $b)<tr><td><a href="{{ route('admin.bookings.show', $b) }}">{{ $b->code }}</a></td><td>{{ $b->facility->name }}</td><td>{{ $b->start_date->format('Y-m-d') }} ← {{ $b->end_date->format('Y-m-d') }}</td><td>{{ $b->status->label() }}</td></tr>@endforeach
</table></div>
@endsection
