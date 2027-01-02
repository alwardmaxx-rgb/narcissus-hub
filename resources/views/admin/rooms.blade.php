@extends('layouts.admin')
@section('title', 'الغرف')
@section('content')
<form method="post" action="{{ route('admin.rooms.store') }}" class="card row">@csrf
  <div><label>المرفق</label><select name="facility_id">@foreach($facilities as $f)<option value="{{ $f->id }}">{{ $f->name }} ({{ $f->units }} وحدة)</option>@endforeach</select></div>
  <div class="w2"><label>أرقام الغرف (مثال: 101-110, 201, 202 أو C1, C2)</label><input name="numbers" dir="ltr" required></div>
  <div><label>الطابق (اختياري)</label><input name="floor"></div>
  <div class="fit"><button>@icon('plus')إضافة</button></div>
</form>
<p class="intro">عند تأكيد أي حجز يُحجز له رقم غرفة محدد تلقائياً، فلا تُعطى لضيف آخر في نفس الفترة، وتصل للموظفين مهمة تجهيزها. المرافق بلا أرقام غرف (القاعة، المسبح...) تصلها مهمة تجهيز عامة.</p>
@foreach($facilities as $f)
<div class="card">
  <div class="card-head"><h3>@icon('rooms'){{ $f->name }}</h3><span class="muted small">{{ $f->rooms->where('active', true)->count() }} غرفة مفعّلة من {{ $f->units }} وحدة</span></div>
  @if($f->rooms->isEmpty())<p class="muted">لا توجد أرقام غرف لهذا المرفق.</p>@endif
  @foreach($f->rooms as $r)
  <form method="post" action="{{ route('admin.rooms.update', $r) }}" @class(['row', 'line-form', 'off' => !$r->active])>@csrf
    <div style="flex:1 1 90px"><label>الرقم</label><input name="number" value="{{ $r->number }}" dir="ltr"></div>
    <div style="flex:1 1 90px"><label>الطابق</label><input name="floor" value="{{ $r->floor }}"></div>
    <div class="w2"><label>الحالة</label><select name="status">@foreach(\App\Models\Room::STATUSES as $k => $v)<option value="{{ $k }}" @selected($r->status === $k)>{{ $v }}</option>@endforeach</select></div>
    <div class="fit"><label class="check switch inline"><input type="hidden" name="active" value="0"><input type="checkbox" name="active" value="1" @checked($r->active)> مفعّلة</label></div>
    <div class="fit"><button class="secondary">حفظ</button></div>
  </form>
  @endforeach
</div>
@endforeach
@endsection
