@extends('layouts.app')
@section('title', 'المهام')
@section('content')
<div class="tabs">
  <a href="?day=today" @class(['on' => $day === 'today'])>اليوم</a>
  <a href="?day=upcoming" @class(['on' => $day === 'upcoming'])>القادمة</a>
  <a href="?day=done" @class(['on' => $day === 'done'])>أُنجزت اليوم</a>
</div>
@if(auth()->user()->hasPermission('tasks.assign'))
<details class="card"><summary style="font-weight:700;cursor:pointer">+ مهمة جديدة</summary>
  <form method="post" action="{{ route('staff.tasks.store') }}" style="display:grid;gap:8px;margin-top:10px">@csrf
    <input name="title" placeholder="مثال: تغيير الشراشف في 305" required maxlength="200">
    <select name="room_id"><option value="">بدون غرفة</option>@foreach($rooms as $r)<option value="{{ $r->id }}">{{ $r->facility->name }} {{ $r->number }}</option>@endforeach</select>
    <select name="assigned_to"><option value="">لأي عامل متاح</option>@foreach($workers as $w)<option value="{{ $w->id }}">{{ $w->name }}</option>@endforeach</select>
    <input type="date" name="due_date" value="{{ today()->toDateString() }}">
    <button>إضافة المهمة</button>
  </form>
</details>
@endif
@forelse($tasks as $t)
  <div @class(['card', 'new' => $t->status === 'open' && $t->type === 'clean', 'dim' => $t->status === 'done'])>
    <div class="row">
      <div @class(['room', 'sm' => ! $t->room])>{{ $t->room?->number ?? '✓' }}<small>{{ $t->room ? 'غرفة' : 'مهمة' }}</small></div>
      <div class="grow"><b>{{ $t->title }}</b>
        <div class="muted">{{ \App\Models\StaffTask::TYPES[$t->type] }} ·
          @if($t->due_date->isToday()) اليوم @elseif($t->due_date->isTomorrow()) غداً @else {{ $t->due_date->format('m-d') }} @endif
          @if($t->assignee) · لـ {{ $t->assignee->name }}@endif
          @if($t->status === 'done' && $t->done_at) · {{ $t->done_at->format('H:i') }}@endif</div></div>
      @if($t->due_date->isPast() && ! $t->due_date->isToday() && $t->status !== 'done')<span class="chip c-bad">متأخرة</span>
      @else<span @class(['chip', 'c-new' => $t->status === 'open', 'c-prog' => $t->status === 'in_progress', 'c-ok' => $t->status === 'done', 'c-gray' => $t->status === 'cancelled'])>{{ \App\Models\StaffTask::STATUSES[$t->status] }}</span>@endif
    </div>
    @if($t->booking && $t->type === 'prepare')<div class="muted" style="margin-top:6px">الوصول: {{ $t->booking->start_date->format('Y-m-d') }} · {{ $t->booking->guests }} شخص</div>@endif
    @if($t->notes)<div class="note">📝 {{ $t->notes }}</div>@endif
    @if(in_array($t->status, ['open', 'in_progress'], true))
      <div class="btns">
        @if($t->status === 'open')<form method="post" action="{{ route('staff.tasks.start', $t) }}">@csrf<button class="b-gh">بدأت</button></form>@endif
        <form method="post" action="{{ route('staff.tasks.done', $t) }}">@csrf<button class="b-ok">✓ تمّت{{ $t->room ? '، الغرفة جاهزة' : '' }}</button></form>
      </div>
      @if($workers->isNotEmpty())
      <form method="post" action="{{ route('staff.tasks.assign', $t) }}" style="margin-top:8px">@csrf
        <select name="assigned_to" onchange="this.form.submit()"><option value="">إسناد إلى…</option>@foreach($workers as $w)<option value="{{ $w->id }}" @selected($t->assigned_to === $w->id)>{{ $w->name }}</option>@endforeach</select>
      </form>
      @endif
    @endif
  </div>
@empty
  <div class="empty"><b>✓</b>لا توجد مهام هنا 👌</div>
@endforelse
@endsection
