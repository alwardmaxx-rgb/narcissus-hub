@extends('layouts.app')
@section('title', 'طلبات الغرف')
@section('content')
<div class="tabs">
  <a href="?show=open" @class(['on' => $show === 'open'])>المفتوحة</a>
  <a href="?show=done" @class(['on' => $show === 'done'])>المنتهية (يومان)</a>
</div>
@php($deskOnly = fn ($r) => in_array($r->type, ['extend', 'late_checkout'], true))
@php($canDesk = auth()->user()->hasPermission('bookings.manage'))
@php($visible = $requests->reject(fn ($r) => $deskOnly($r) && ! $canDesk && in_array($r->status, ['new', 'in_progress'], true)))
@forelse($visible as $r)
  @php($open = in_array($r->status, ['new', 'in_progress'], true))
  <div @class(['card', 'new' => $r->status === 'new', 'dim' => ! $open])>
    <div class="row">
      <div @class(['room', 'sm' => ! $r->room])>{{ $r->room?->number ?? '—' }}<small>{{ $r->room ? 'غرفة' : ($r->booking?->facility?->name ?? '') }}</small></div>
      <div class="grow"><b>{{ \App\Models\ServiceRequest::TYPES[$r->type] }}</b>
        <div class="muted">{{ $r->booking?->guest_name }} · منذ {{ $r->created_at->diffForHumans(null, true) }}@if($r->handler) · {{ $r->handler->name }}@endif</div></div>
      <span @class(['chip', 'c-new' => $r->status === 'new', 'c-prog' => $r->status === 'in_progress', 'c-ok' => $r->status === 'delivered', 'c-bad' => $r->status === 'rejected'])>{{ $r->statusLabel() }}</span>
    </div>
    @if($r->items)<ul class="items">@foreach($r->items as $i)<li><b>{{ $i['qty'] ?? 1 }}×</b> {{ $i['name'] }}</li>@endforeach</ul>@endif
    @if($r->notes)<div class="note">{{ $r->notes }}</div>@endif
    @if($r->total)<div style="margin-top:6px"><b>{{ number_format($r->total) }} ريال</b> <span class="muted">تُضاف لفاتورة الغرفة عند التوصيل</span></div>@endif
    @if($r->staff_note)<div class="muted">ملاحظة الطاقم: {{ $r->staff_note }}</div>@endif
    @if($open)
      @if($deskOnly($r))
        <div class="btns">
          <form method="post" action="{{ route('staff.requests.update', $r) }}">@csrf<input type="hidden" name="status" value="delivered"><button class="b-ok">موافقة</button></form>
        </div>
        <details class="more"><summary>غير متاح</summary>
          <form method="post" action="{{ route('staff.requests.update', $r) }}">@csrf<input type="hidden" name="status" value="rejected">
            <input name="staff_note" placeholder="السبب (يصل للضيف)" maxlength="150"><button class="b-bad">إبلاغ الضيف بأنه غير متاح</button></form>
        </details>
      @else
        <div class="btns">
          @if($r->status === 'new')<form method="post" action="{{ route('staff.requests.update', $r) }}">@csrf<input type="hidden" name="status" value="in_progress"><button>بدء التنفيذ</button></form>@endif
          <form method="post" action="{{ route('staff.requests.update', $r) }}">@csrf<input type="hidden" name="status" value="delivered"><button class="b-ok">{{ $r->type === 'maintenance' ? 'تم الإصلاح' : 'تم التوصيل' }}</button></form>
        </div>
        <details class="more"><summary>تعذّر التنفيذ</summary>
          <form method="post" action="{{ route('staff.requests.update', $r) }}">@csrf<input type="hidden" name="status" value="rejected">
            <input name="staff_note" placeholder="السبب" maxlength="150"><button class="b-bad">تعذّر</button></form>
        </details>
      @endif
    @endif
  </div>
@empty
  <div class="empty"><b>🛎️</b>لا توجد طلبات {{ $show === 'open' ? 'مفتوحة' : '' }} 👌</div>
@endforelse
@endsection
