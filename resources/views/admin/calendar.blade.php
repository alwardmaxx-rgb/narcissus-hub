@extends('layouts.admin')
@section('title', 'تقويم التوفر')
@section('content')
<div class="page-head">
  <p class="muted">الرقم هو الوحدات المتاحة. اضغط عليه لعرض حجوزات اليوم، أو على + لإضافة حجز.</p>
  <div class="acts">
  <a class="btn secondary" href="{{ route('admin.calendar', ['from' => $from->subDays(14)->toDateString()]) }}">@icon('prev')السابق</a>
  <a class="btn secondary" href="{{ route('admin.calendar') }}">اليوم</a>
  <a class="btn secondary" href="{{ route('admin.calendar', ['from' => $from->addDays(14)->toDateString()]) }}">التالي@icon('next')</a>
  </div>
</div>
<div class="table plain">
<table class="cal">
  <tr><th>المرفق</th>@foreach($days as $d)<th @class(['today' => $d->isToday(), 'wkend' => $d->isFriday()])>{{ $d->locale('ar')->translatedFormat('D') }}<br>{{ $d->format('m/d') }}</th>@endforeach</tr>
  @foreach($rows as $r)
  <tr><td><b>{{ $r['facility']->name }}</b><span class="sub">{{ $r['facility']->units }} وحدة</span></td>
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
<div class="legend"><span><i style="background:#f0f8f3"></i>متاح بالكامل</span><span><i style="background:var(--warn-soft)"></i>محجوز جزئياً</span><span><i style="background:var(--bad-soft)"></i>مكتمل</span></div>
@endsection
