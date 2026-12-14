@extends('layouts.admin')
@section('title', 'تقويم التوفر')
@section('content')
<div class="row" style="align-items:center">
  <h2 style="margin:0;flex:1">تقويم التوفر</h2>
  <a class="btn secondary-link" style="flex:0;white-space:nowrap" href="{{ route('admin.calendar', ['from' => $from->subDays(14)->toDateString()]) }}">→ السابق</a>
  <a class="btn secondary-link" style="flex:0;white-space:nowrap" href="{{ route('admin.calendar') }}">اليوم</a>
  <a class="btn secondary-link" style="flex:0;white-space:nowrap" href="{{ route('admin.calendar', ['from' => $from->addDays(14)->toDateString()]) }}">التالي ←</a>
</div>
<p class="muted">الرقم = الوحدات المتاحة من أصل الإجمالي. اضغط على يوم لعرض حجوزاته أو لإضافة حجز.</p>
<div style="overflow-x:auto">
<table class="cal">
  <tr><th>المرفق</th>@foreach($days as $d)<th @class(['today' => $d->isToday(), 'wkend' => $d->isFriday()])>{{ $d->locale('ar')->translatedFormat('D') }}<br>{{ $d->format('m/d') }}</th>@endforeach</tr>
  @foreach($rows as $r)
  <tr><td><b>{{ $r['facility']->name }}</b><br><span class="muted">{{ $r['facility']->units }} وحدة</span></td>
    @foreach($r['free'] as $i => $free)
      @php($d = $days[$i])
      <td @class(['full' => $free === 0, 'some' => $free > 0 && $free < $r['facility']->units, 'free' => $free === $r['facility']->units])>
        <a href="{{ route('admin.bookings', ['date' => $d->toDateString(), 'facility' => $r['facility']->id]) }}" title="حجوزات هذا اليوم">{{ $free }}</a>
        @if($free > 0 && ! $d->lt(today()) && auth()->user()->hasPermission('bookings.manage'))
          <a class="add" href="{{ route('admin.bookings.create', ['facility_id' => $r['facility']->id, 'start_date' => $d->toDateString()]) }}" title="حجز جديد">+</a>
        @endif
      </td>
    @endforeach
  </tr>
  @endforeach
</table>
</div>
@endsection
