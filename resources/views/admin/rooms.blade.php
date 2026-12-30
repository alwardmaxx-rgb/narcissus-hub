@extends('layouts.admin')
@section('title', 'الغرف')
@section('content')
<form method="post" action="{{ route('admin.rooms.store') }}" class="card row">@csrf
  <div><label>المرفق</label><select name="facility_id">@foreach($facilities as $f)<option value="{{ $f->id }}">{{ $f->name }} ({{ $f->units }} وحدة)</option>@endforeach</select></div>
  <div style="flex:2"><label>أرقام الغرف (مثال: 101-110, 201, 202 أو C1, C2)</label><input name="numbers" dir="ltr" required></div>
  <div><label>الطابق (اختياري)</label><input name="floor"></div>
  <div style="flex:0"><button>إضافة</button></div>
</form>
<p class="muted">عند تأكيد أي حجز يُحجز له رقم غرفة محدد تلقائياً، فلا تُعطى لضيف آخر في نفس الفترة، وتصل للموظفين مهمة تجهيزها. المرافق بلا أرقام غرف (القاعة، المسبح...) تصلها مهمة تجهيز عامة.</p>
@foreach($facilities as $f)
<div class="card">
  <h3 style="margin-top:0">{{ $f->name }} <span class="muted" style="font-size:14px">{{ $f->rooms->where('active', true)->count() }} غرفة مفعّلة من {{ $f->units }} وحدة</span></h3>
  @if($f->rooms->isEmpty())<p class="muted">لا توجد أرقام غرف لهذا المرفق.</p>@endif
  @foreach($f->rooms as $r)
  <form method="post" action="{{ route('admin.rooms.update', $r) }}" class="row" style="margin-bottom:6px">@csrf
    <div style="max-width:120px"><input name="number" value="{{ $r->number }}" dir="ltr"></div>
    <div style="max-width:120px"><input name="floor" value="{{ $r->floor }}" placeholder="الطابق"></div>
    <div><select name="status">@foreach(\App\Models\Room::STATUSES as $k => $v)<option value="{{ $k }}" @selected($r->status === $k)>{{ $v }}</option>@endforeach</select></div>
    <div style="flex:0;white-space:nowrap"><label style="color:inherit;margin:0"><input type="hidden" name="active" value="0"><input type="checkbox" name="active" value="1" style="width:auto" @checked($r->active)> مفعّلة</label></div>
    <div style="flex:0"><button class="secondary">حفظ</button></div>
  </form>
  @endforeach
</div>
@endforeach
@endsection
