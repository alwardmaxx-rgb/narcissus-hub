@extends('layouts.app')
@section('title', 'الحجوزات')
@section('content')
@php($tab = request('arrive') === 'today' ? 'arrive' : (request('leave') === 'today' ? 'leave' : (request('ezee') === 'missing' ? 'ezee' : 'all')))
<form method="get" class="row">
  <input name="q" value="{{ request('q') }}" placeholder="🔍 رقم الحجز، الاسم، الجوال" type="search">
</form>
<div class="tabs">
  <a href="?arrive=today" @class(['on' => $tab === 'arrive'])>وصول اليوم</a>
  <a href="?leave=today" @class(['on' => $tab === 'leave'])>مغادرة اليوم</a>
  <a href="?ezee=missing" @class(['on' => $tab === 'ezee'])>بانتظار eZee</a>
  <a href="?" @class(['on' => $tab === 'all'])>الكل</a>
</div>
@php($chip = ['confirmed' => 'c-ok', 'pending_payment' => 'c-new', 'under_review' => 'c-new', 'awaiting_confirmation' => 'c-new', 'cancelled' => 'c-bad', 'expired' => 'c-gray'])
@forelse($bookings as $b)
  <a class="card" href="{{ route('admin.bookings.show', $b) }}" style="display:block">
    <div class="row"><b class="grow">{{ $b->code }} · {{ $b->guest_name }}</b><span class="chip {{ $chip[$b->status->value] ?? 'c-gray' }}">{{ $b->status->label() }}</span></div>
    <div class="muted">{{ $b->facility->name }}@if($b->quantity > 1) ×{{ $b->quantity }}@endif · {{ $b->start_date->format('m-d') }}@if(! $b->start_date->eq($b->end_date)) ← {{ $b->end_date->format('m-d') }}@endif · {{ $b->guests }} شخص</div>
    <div class="row" style="margin-top:6px"><span class="grow">{{ number_format($b->amount_paid) }} / {{ number_format($b->total) }} ريال</span>
      @if($b->status->value === 'confirmed' && ! $b->ezee_reservation_no)<span class="chip c-new">بانتظار eZee</span>@endif
      @if($b->checked_out_at)<span class="chip c-gray">غادر</span>@elseif($b->checked_in_at)<span class="chip c-prog">مقيم</span>@endif
    </div>
  </a>
@empty
  <div class="empty"><b>📅</b>لا توجد حجوزات هنا.</div>
@endforelse
@if($bookings->hasPages())
<div class="pager">
  @if($bookings->previousPageUrl())<a class="b b-gh" href="{{ $bookings->withQueryString()->previousPageUrl() }}">السابق</a>@endif
  @if($bookings->nextPageUrl())<a class="b b-gh" href="{{ $bookings->withQueryString()->nextPageUrl() }}">التالي</a>@endif
</div>
@endif
@endsection
