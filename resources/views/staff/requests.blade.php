@extends('layouts.staff')
@section('title', 'طلبات الضيوف')
@section('content')
<div class="tabs">
  <a href="?show=open" @class(['on' => $show === 'open'])>المفتوحة</a>
  <a href="?show=done" @class(['on' => $show === 'done'])>المنتهية (يومان)</a>
</div>
@forelse($requests as $r)
  <div @class(['task', 'clean' => $r->status === 'new', 'in_progress' => $r->status === 'in_progress', 'other' => !in_array($r->status, ['new', 'in_progress'])])>
    <h3>{{ $r->room ? 'غرفة '.$r->room->number : ($r->booking?->facility?->name ?? '') }} · {{ \App\Models\ServiceRequest::TYPES[$r->type] }}</h3>
    <div>{{ $r->summary() }}</div>
    <div class="meta">{{ $r->booking?->guest_name }} · {{ $r->created_at->diffForHumans() }}@if($r->total) · {{ number_format($r->total) }} ريال @endif · <b>{{ $r->statusLabel() }}</b>@if($r->handler) ({{ $r->handler->name }})@endif @if($r->staff_note)· {{ $r->staff_note }}@endif</div>
    @if(in_array($r->status, ['new', 'in_progress']) && (!in_array($r->type, ['extend', 'late_checkout']) || auth()->user()->hasPermission('bookings.manage')))
    <div class="acts">
      @if(in_array($r->type, ['extend', 'late_checkout']))
        <form method="post" action="{{ route('staff.requests.update', $r) }}">@csrf<input type="hidden" name="status" value="delivered"><button class="ok">موافقة</button></form>
        <form method="post" action="{{ route('staff.requests.update', $r) }}" style="display:flex;gap:6px">@csrf<input type="hidden" name="status" value="rejected"><input name="staff_note" placeholder="السبب (يصل للضيف)" style="width:auto"><button class="ghost">غير متاح</button></form>
      @else
        @if($r->status === 'new')<form method="post" action="{{ route('staff.requests.update', $r) }}">@csrf<input type="hidden" name="status" value="in_progress"><button>بدء التنفيذ</button></form>@endif
        <form method="post" action="{{ route('staff.requests.update', $r) }}">@csrf<input type="hidden" name="status" value="delivered"><button class="ok">{{ $r->type === 'maintenance' ? 'تم الإصلاح' : 'تم التوصيل' }}</button></form>
        <form method="post" action="{{ route('staff.requests.update', $r) }}" style="display:flex;gap:6px">@csrf<input type="hidden" name="status" value="rejected"><input name="staff_note" placeholder="السبب" style="width:auto"><button class="ghost">تعذّر</button></form>
      @endif
    </div>
    @endif
  </div>
@empty
  <div class="empty">لا توجد طلبات {{ $show === 'open' ? 'مفتوحة' : '' }} 👌</div>
@endforelse
@endsection
