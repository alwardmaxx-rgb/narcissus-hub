@extends('layouts.admin')
@section('title', 'الحجوزات')
@section('content')
@php($keep = request()->except('status', 'page', 'ezee'))
<div class="tabs">
  <a href="{{ route('admin.bookings', $keep) }}" @class(['on' => !request('status') && !request('ezee')])>الكل</a>
  @foreach(\App\Enums\BookingStatus::cases() as $s)<a href="{{ route('admin.bookings', ['status' => $s->value] + $keep) }}" @class(['on' => request('status') === $s->value])>{{ $s->label() }}</a>@endforeach
  <a href="{{ route('admin.bookings', ['ezee' => 'missing'] + $keep) }}" @class(['on' => request('ezee') === 'missing'])>غير مُدخل في eZee</a>
</div>
<form class="card row" method="get">
  @foreach(['status', 'ezee', 'facility'] as $k)@if(request($k))<input type="hidden" name="{{ $k }}" value="{{ request($k) }}">@endif @endforeach
  <div class="w2"><label for="q">بحث</label><input id="q" name="q" value="{{ request('q') }}" placeholder="رقم الحجز أو الاسم أو الجوال"></div>
  <div><label for="source">المصدر</label><select id="source" name="source"><option value="">الكل</option>@foreach(\App\Models\Booking::SOURCES as $k => $v)<option value="{{ $k }}" @selected(request('source')===$k)>{{ $v }}</option>@endforeach</select></div>
  <div><label for="date">موجود في يوم</label><input id="date" type="date" name="date" value="{{ request('date') }}"></div>
  <div class="fit acts"><button>@icon('filter')تصفية</button>
    @if(request()->hasAny(['q', 'source', 'date', 'facility', 'status', 'ezee']))<a class="btn secondary" href="{{ route('admin.bookings') }}">مسح</a>@endif</div>
</form>
@if($bookings->isEmpty())
<div class="card empty">@icon('bookings')لا توجد حجوزات مطابقة.</div>
@else
<div class="table"><table>
  <tr><th>الحجز</th><th>الزائر</th><th>المرفق</th><th>التاريخ</th><th>المدفوع من الإجمالي</th><th>الحالة</th><th>eZee</th><th></th></tr>
  @foreach($bookings as $b)
  <tr>
    <td><a class="who" href="{{ route('admin.bookings.show', $b) }}">{{ $b->code }}</a><span class="sub">{{ \App\Models\Booking::SOURCES[$b->source] ?? $b->source }}</span></td>
    <td><span class="strong">{{ $b->guest_name }}</span><span class="sub">{{ $b->guest_phone }}</span></td>
    <td>{{ $b->facility->name }} @if($b->quantity>1)×{{ $b->quantity }}@endif</td>
    <td class="nowrap"><bdi dir="ltr">{{ $b->start_date->format('Y-m-d') }}</bdi>@if(!$b->start_date->eq($b->end_date))<span class="sub">إلى <bdi dir="ltr">{{ $b->end_date->format('Y-m-d') }}</bdi></span>@endif</td>
    <td class="nowrap">{{ number_format($b->amount_paid) }}<span class="sub">من {{ number_format($b->total) }}</span></td>
    <td><span class="badge dot {{ $b->status->value }}">{{ $b->status->label() }}</span></td>
    <td class="nowrap">@if($b->ezee_reservation_no){{ $b->ezee_reservation_no }}@else<span class="muted">{{ $b->status->value==='confirmed' ? 'بانتظار الإدخال' : '—' }}</span>@endif</td>
    <td>@if($b->status->canConfirm() && auth()->user()->hasPermission('bookings.manage'))
      <form method="post" action="{{ route('admin.bookings.confirm', $b) }}" onsubmit="return confirm('تأكيد الحجز {{ $b->code }} وإرسال رسالة التأكيد للزائر؟')">@csrf<button class="ok sm">@icon('check')تأكيد الحجز</button></form>
      @else<a class="btn secondary sm" href="{{ route('admin.bookings.show', $b) }}">عرض</a>@endif</td>
  </tr>
  @endforeach
</table></div>
{{ $bookings->withQueryString()->links('admin.partials.pager') }}
@endif
@endsection
