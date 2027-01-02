@extends('layouts.admin')
@section('title', 'الرئيسية')
@section('content')
@php($may = fn ($ability) => auth()->user()->hasPermission($ability))
<div class="page-head">
  <div><h2>{{ now()->hour < 12 ? 'صباح الخير' : 'مساء الخير' }}، {{ auth()->user()->name }}</h2>
  <p class="muted">{{ now()->locale('ar')->translatedFormat('l j F Y') }}</p></div>
</div>

<h3 class="section-title">بانتظار إجراء</h3>
<div class="todo">
  @if($may('payments.review'))
  <a @class(['warn' => $stats['pending_reviews']]) href="{{ route('admin.payments') }}"><span class="mark">@icon('payments')</span><span><b>{{ $stats['pending_reviews'] }}</b><span class="t">دفعات للمراجعة</span></span></a>
  @endif
  <a @class(['warn' => $stats['awaiting_confirmation']]) href="{{ route('admin.bookings', ['status' => 'awaiting_confirmation']) }}"><span class="mark">@icon('bookings')</span><span><b>{{ $stats['awaiting_confirmation'] }}</b><span class="t">حجوزات بانتظار تأكيدكم</span></span></a>
  <a @class(['warn' => $stats['awaiting_ezee']]) href="{{ route('admin.bookings', ['ezee' => 'missing']) }}"><span class="mark">@icon('hotel')</span><span><b>{{ $stats['awaiting_ezee'] }}</b><span class="t">بانتظار الإدخال في eZee</span></span></a>
  <a @class(['warn' => $stats['staff_tasks']]) href="{{ route('staff.tasks') }}"><span class="mark">@icon('broom')</span><span><b>{{ $stats['staff_tasks'] }}</b><span class="t">مهام الطاقم المفتوحة</span></span></a>
  <a href="{{ route('admin.bookings', ['status' => 'pending_payment']) }}"><span class="mark">@icon('clock')</span><span><b>{{ $stats['awaiting_payment'] }}</b><span class="t">بانتظار دفع الزائر</span></span></a>
</div>

<h3 class="section-title">أرقام اليوم</h3>
<div class="kpis">
  <a class="kpi" href="{{ route('admin.bookings', ['date' => now()->toDateString(), 'status' => 'confirmed']) }}"><span>وصول</span><b>{{ $arrivals->count() }}</b></a>
  <div class="kpi"><span>مغادرة</span><b>{{ $departures->count() }}</b></div>
  <div class="kpi"><span>حجوزات جديدة</span><b>{{ $stats['bookings_today'] }}</b></div>
  @if($may('payments.review'))
  <div class="kpi"><span>المحصّل اليوم</span><b>{{ number_format($stats['revenue_today']) }} <small>ريال</small></b></div>
  <div class="kpi"><span>المحصّل هذا الشهر</span><b>{{ number_format($stats['revenue_month']) }} <small>ريال</small></b></div>
  @endif
</div>

<div @class(['cols even wide-first' => $may('payments.review')])>
  @if($may('payments.review'))
  @php($max = max(1, $daily->max('amount')))
  <div class="card">
    <div class="card-head"><h3>المحصّل خلال 14 يوماً</h3><span class="muted small">{{ number_format($daily->sum('amount')) }} ريال</span></div>
    @if($daily->sum('amount'))
    <div class="chart" role="group" aria-label="المبالغ المحصّلة يومياً بالريال">
      @foreach($daily as $d)
      @php($h = $d['amount'] ? max(1.5, round($d['amount'] * 100 / $max, 1)) : 0)
      <div class="col" tabindex="0" style="--h:{{ $h }}%" role="img" aria-label="{{ $d['day']->locale('ar')->translatedFormat('l j F') }}: {{ number_format($d['amount']) }} ريال">
        <i style="height:{{ $h }}%"></i>
        @if($d['amount'] === $max)<span class="peak">{{ number_format($d['amount']) }}</span>@endif
        <span class="tip">{{ $d['day']->locale('ar')->translatedFormat('l j F') }}<b>{{ number_format($d['amount']) }} ريال</b></span>
      </div>
      @endforeach
    </div>
    <div class="axis" aria-hidden="true">@foreach($daily as $d)<span>{{ $d['day']->format('j/n') }}</span>@endforeach</div>
    @else
    <div class="empty">@icon('trend')لا توجد مبالغ محصّلة في آخر 14 يوماً.</div>
    @endif
  </div>
  @endif
  <div class="card">
    <div class="card-head"><h3>الإشغال الآن</h3><a href="{{ route('admin.calendar') }}">التقويم @icon('next')</a></div>
    <div class="occ">
    @foreach($occupancy as $o)
      @php($pct = $o['units'] ? round($o['used'] * 100 / $o['units']) : 0)
      <div><div class="line"><span>{{ $o['facility']->name }}</span><span>{{ $o['used'] }} من {{ $o['units'] }}</span></div><div class="bar"><i style="width:{{ $pct }}%"></i></div></div>
    @endforeach
    </div>
  </div>
</div>

<div class="cols">
  <div class="card">
    <h3>@icon('arrive')وصول اليوم</h3>
    @if($arrivals->isEmpty())<div class="empty">لا يوجد وصول اليوم.</div>@else
    <div class="table"><table><tr><th>الزائر</th><th>المرفق</th><th>المتبقي</th></tr>
    @foreach($arrivals as $b)
      <tr><td><a class="who" href="{{ route('admin.bookings.show', $b) }}">{{ $b->guest_name }}</a><span class="sub">{{ $b->guest_phone }}</span></td>
        <td>{{ $b->facility->name }}@if($b->quantity>1) ×{{ $b->quantity }}@endif</td><td>{{ number_format($b->remaining()) }}</td></tr>
    @endforeach</table></div>@endif
  </div>
  <div class="card">
    <h3>@icon('depart')مغادرة اليوم</h3>
    @if($departures->isEmpty())<div class="empty">لا توجد مغادرة اليوم.</div>@else
    <div class="table"><table><tr><th>الزائر</th><th>المرفق</th><th>المتبقي</th></tr>
    @foreach($departures as $b)
      <tr><td><a class="who" href="{{ route('admin.bookings.show', $b) }}">{{ $b->guest_name }}</a></td><td>{{ $b->facility->name }}</td><td>{{ number_format($b->remaining()) }}</td></tr>
    @endforeach</table></div>@endif
  </div>
</div>
<div class="card">
  <h3>@icon('calendar')القادمون خلال 7 أيام</h3>
  @if($upcoming->isEmpty())<div class="empty">لا توجد حجوزات قادمة.</div>@else
  <div class="table"><table><tr><th>التاريخ</th><th>الزائر</th><th>المرفق</th></tr>
  @foreach($upcoming as $b)
    <tr><td class="nowrap">{{ $b->start_date->locale('ar')->translatedFormat('l j F') }}</td><td><a class="who" href="{{ route('admin.bookings.show', $b) }}">{{ $b->guest_name }}</a></td><td>{{ $b->facility->name }}</td></tr>
  @endforeach</table></div>@endif
</div>
@endsection
