@extends('layouts.admin')
@section('title', 'الحجوزات')
@section('content')
@if(auth()->user()->hasPermission('bookings.manage'))<p><a class="btn" href="{{ route('admin.bookings.create') }}">+ حجز جديد (هاتف/حضور)</a></p>@endif
<form class="card row" method="get">
  <div><label>الحالة</label><select name="status"><option value="">الكل</option>
    @foreach(\App\Enums\BookingStatus::cases() as $s)<option value="{{ $s->value }}" @selected(request('status')===$s->value)>{{ $s->label() }}</option>@endforeach
  </select></div>
  <div><label>بحث (رقم الحجز، الاسم، الجوال)</label><input name="q" value="{{ request('q') }}"></div>
  <div><label>غير مُدخل في eZee</label><select name="ezee"><option value="">—</option><option value="missing" @selected(request('ezee')==='missing')>المؤكدة فقط التي تنتظر الإدخال</option></select></div>
  <div><label>المصدر</label><select name="source"><option value="">الكل</option>@foreach(\App\Models\Booking::SOURCES as $k => $v)<option value="{{ $k }}" @selected(request('source')===$k)>{{ $v }}</option>@endforeach</select></div>
  <div><label>موجود في يوم</label><input type="date" name="date" value="{{ request('date') }}"></div>
  @if(request('facility'))<input type="hidden" name="facility" value="{{ request('facility') }}">@endif
  <div style="flex:0"><button>تصفية</button></div>
</form>
<table>
  <tr><th>الرقم</th><th>المرفق</th><th>الزائر</th><th>التاريخ</th><th>المبلغ</th><th>الحالة</th><th>المصدر</th><th>eZee</th></tr>
  @forelse($bookings as $b)
  <tr>
    <td><a href="{{ route('admin.bookings.show', $b) }}">{{ $b->code }}</a></td>
    <td>{{ $b->facility->name }} @if($b->quantity>1)×{{ $b->quantity }}@endif</td>
    <td>{{ $b->guest_name }}<br><span class="muted">{{ $b->guest_phone }}</span></td>
    <td>{{ $b->start_date->format('Y-m-d') }}@if(!$b->start_date->eq($b->end_date)) ← {{ $b->end_date->format('Y-m-d') }}@endif</td>
    <td>{{ number_format($b->amount_paid) }} / {{ number_format($b->total) }}</td>
    <td><span class="badge {{ $b->status->value }}">{{ $b->status->label() }}</span>
      @if($b->status->canConfirm() && auth()->user()->hasPermission('bookings.manage'))
      <form method="post" action="{{ route('admin.bookings.confirm', $b) }}" style="margin-top:6px" onsubmit="return confirm('تأكيد الحجز {{ $b->code }} وإرسال رسالة التأكيد للزائر؟')">@csrf<button style="padding:4px 12px">✓ تأكيد الحجز</button></form>
      @endif</td>
    <td>{{ \App\Models\Booking::SOURCES[$b->source] ?? $b->source }}</td>
    <td>{{ $b->ezee_reservation_no ?? ($b->status->value==='confirmed' ? 'بانتظار الإدخال' : '—') }}</td>
  </tr>
  @empty <tr><td colspan="8" class="muted">لا توجد حجوزات.</td></tr>
  @endforelse
</table>
{{ $bookings->withQueryString()->links() }}
@endsection
