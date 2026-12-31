@extends('layouts.admin')
@section('title', 'الرئيسية')
@section('content')
<div class="row" style="justify-content:space-between;align-items:center">
  <h2 style="margin:0;flex:1">اليوم {{ now()->locale('ar')->translatedFormat('l j F Y') }}</h2>
  @if(auth()->user()->hasPermission('bookings.manage'))<a class="btn" style="flex:0;white-space:nowrap" href="{{ route('admin.bookings.create') }}">+ حجز جديد (هاتف/حضور)</a>@endif
</div>

<div class="stats">
  <a class="stat" href="{{ route('admin.bookings', ['date' => now()->toDateString(), 'status' => 'confirmed']) }}"><b>{{ $arrivals->count() }}</b><span>وصول اليوم</span></a>
  <div class="stat"><b>{{ $departures->count() }}</b><span>مغادرة اليوم</span></div>
  @if(auth()->user()->hasPermission('payments.review'))
  <a class="stat {{ $stats['pending_reviews'] ? 'warn' : '' }}" href="{{ route('admin.payments') }}"><b>{{ $stats['pending_reviews'] }}</b><span>دفعات بانتظار المراجعة</span></a>
  @endif
  <a class="stat" href="{{ route('admin.bookings', ['status' => 'pending_payment']) }}"><b>{{ $stats['awaiting_payment'] }}</b><span>بانتظار دفع الزائر</span></a>
  <a class="stat {{ $stats['awaiting_confirmation'] ? 'warn' : '' }}" href="{{ route('admin.bookings', ['status' => 'awaiting_confirmation']) }}"><b>{{ $stats['awaiting_confirmation'] }}</b><span>حجوزات بانتظار تأكيدكم</span></a>
  <a class="stat {{ $stats['awaiting_ezee'] ? 'warn' : '' }}" href="{{ route('admin.bookings', ['ezee' => 'missing']) }}"><b>{{ $stats['awaiting_ezee'] }}</b><span>بانتظار الإدخال في eZee</span></a>
  <a class="stat {{ $stats['staff_tasks'] ? 'warn' : '' }}" href="{{ route('staff.tasks') }}"><b>{{ $stats['staff_tasks'] }}</b><span>مهام الطاقم المفتوحة اليوم</span></a>
  <div class="stat"><b>{{ $stats['bookings_today'] }}</b><span>حجوزات جديدة اليوم</span></div>
  @if(auth()->user()->hasPermission('payments.review'))
  <div class="stat"><b>{{ number_format($stats['revenue_today']) }}</b><span>المحصّل اليوم (ريال)</span></div>
  <div class="stat"><b>{{ number_format($stats['revenue_month']) }}</b><span>المحصّل هذا الشهر (ريال)</span></div>
  @endif
</div>

<div class="grid" style="grid-template-columns:repeat(auto-fit,minmax(340px,1fr))">
  <div class="card">
    <h3>وصول اليوم</h3>
    <table><tr><th>الزائر</th><th>المرفق</th><th>المتبقي</th></tr>
    @forelse($arrivals as $b)
      <tr><td><a href="{{ route('admin.bookings.show', $b) }}">{{ $b->guest_name }}</a><br><span class="muted">{{ $b->guest_phone }}</span></td>
        <td>{{ $b->facility->name }}@if($b->quantity>1) ×{{ $b->quantity }}@endif</td><td>{{ number_format($b->remaining()) }}</td></tr>
    @empty <tr><td colspan="3" class="muted">لا يوجد وصول اليوم.</td></tr>
    @endforelse</table>
  </div>
  <div class="card">
    <h3>مغادرة اليوم</h3>
    <table><tr><th>الزائر</th><th>المرفق</th><th>المتبقي</th></tr>
    @forelse($departures as $b)
      <tr><td><a href="{{ route('admin.bookings.show', $b) }}">{{ $b->guest_name }}</a></td><td>{{ $b->facility->name }}</td><td>{{ number_format($b->remaining()) }}</td></tr>
    @empty <tr><td colspan="3" class="muted">لا توجد مغادرة اليوم.</td></tr>
    @endforelse</table>
  </div>
  <div class="card">
    <h3>الإشغال الآن <a class="muted" style="font-size:14px;font-weight:normal" href="{{ route('admin.calendar') }}">التقويم ←</a></h3>
    <table>
    @foreach($occupancy as $o)
      @php($pct = $o['units'] ? round($o['used'] * 100 / $o['units']) : 0)
      <tr><td>{{ $o['facility']->name }}</td><td style="width:45%"><div class="bar"><i style="width:{{ $pct }}%"></i></div></td><td>{{ $o['used'] }}/{{ $o['units'] }}</td></tr>
    @endforeach
    </table>
  </div>
  <div class="card">
    <h3>القادمون خلال 7 أيام</h3>
    <table><tr><th>التاريخ</th><th>الزائر</th><th>المرفق</th></tr>
    @forelse($upcoming as $b)
      <tr><td>{{ $b->start_date->format('m-d') }}</td><td><a href="{{ route('admin.bookings.show', $b) }}">{{ $b->guest_name }}</a></td><td>{{ $b->facility->name }}</td></tr>
    @empty <tr><td colspan="3" class="muted">لا توجد حجوزات قادمة.</td></tr>
    @endforelse</table>
  </div>
</div>
@endsection
