@extends('layouts.admin')
@section('title', 'الحجوزات')
@section('content')
<form class="card row" method="get">
  <div><label>الحالة</label><select name="status"><option value="">الكل</option>
    @foreach(\App\Enums\BookingStatus::cases() as $s)<option value="{{ $s->value }}" @selected(request('status')===$s->value)>{{ $s->label() }}</option>@endforeach
  </select></div>
  <div><label>بحث (رقم الحجز، الاسم، الجوال)</label><input name="q" value="{{ request('q') }}"></div>
  <div><label>غير مُدخل في eZee</label><select name="ezee"><option value="">—</option><option value="missing" @selected(request('ezee')==='missing')>المؤكدة فقط التي تنتظر الإدخال</option></select></div>
  <div style="flex:0"><button>تصفية</button></div>
</form>
<table>
  <tr><th>الرقم</th><th>المرفق</th><th>الزائر</th><th>التاريخ</th><th>المبلغ</th><th>الحالة</th><th>eZee</th></tr>
  @forelse($bookings as $b)
  <tr>
    <td><a href="{{ route('admin.bookings.show', $b) }}">{{ $b->code }}</a></td>
    <td>{{ $b->facility->name }} @if($b->quantity>1)×{{ $b->quantity }}@endif</td>
    <td>{{ $b->guest_name }}<br><span class="muted">{{ $b->guest_phone }}</span></td>
    <td>{{ $b->start_date->format('Y-m-d') }}@if(!$b->start_date->eq($b->end_date)) ← {{ $b->end_date->format('Y-m-d') }}@endif</td>
    <td>{{ number_format($b->amount_paid) }} / {{ number_format($b->total) }}</td>
    <td><span class="badge {{ $b->status->value }}">{{ $b->status->label() }}</span></td>
    <td>{{ $b->ezee_reservation_no ?? ($b->status->value==='confirmed' ? 'بانتظار الإدخال' : '—') }}</td>
  </tr>
  @empty <tr><td colspan="7" class="muted">لا توجد حجوزات.</td></tr>
  @endforelse
</table>
{{ $bookings->withQueryString()->links() }}
@endsection
