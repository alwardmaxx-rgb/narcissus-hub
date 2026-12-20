@extends('layouts.app')
@section('title', 'لوحة الغرف')
@section('content')
@forelse($facilities as $f)
<h3 class="sec">{{ $f->name }}</h3>
<div class="grid2">
@foreach($f->rooms as $r)
  @php($now = $r->bookings->first(fn ($b) => $b->start_date->lte(today())))
  @php($next = $r->bookings->first(fn ($b) => $b->start_date->gt(today())))
  <div class="rm {{ $r->status }}">
    <div class="row"><b class="grow">{{ $r->number }}</b><span class="st">{{ \App\Models\Room::STATUSES[$r->status] }}</span></div>
    <div class="muted" style="margin:6px 0">
      @if($now)🛏 مشغولة حتى {{ $now->end_date->format('m-d') }}<br>@endif
      @if($next)📅 محجوزة {{ $next->start_date->isToday() ? 'اليوم' : ($next->start_date->isTomorrow() ? 'غداً' : $next->start_date->format('m-d')) }}@endif
      @if(! $now && ! $next)متاحة@endif
    </div>
    <form method="post" action="{{ route('staff.rooms.status', $r) }}">@csrf
      <select name="status" onchange="this.form.submit()">@foreach(\App\Models\Room::STATUSES as $k => $v)<option value="{{ $k }}" @selected($r->status === $k)>{{ $v }}</option>@endforeach</select>
    </form>
  </div>
@endforeach
</div>
@empty
<div class="empty">لم تُضف أرقام الغرف بعد. يضيفها المدير من لوحة الإدارة ← الغرف.</div>
@endforelse
@endsection
