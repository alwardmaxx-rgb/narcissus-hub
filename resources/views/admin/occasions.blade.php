@extends('layouts.admin')
@section('title', 'المناسبات')
@section('content')
<div class="card">
  <h2 style="margin-top:0">مناسبات الضيوف 💍</h2>
  <p class="muted">يصل الضيف تلقائياً تذكير قبل ذكرى زواجه بيوم، وتهنئة في يوم الذكرى، ومعهما كود خصم
    {{ \App\Models\Setting::get('anniversary_percent') }}% صالح {{ \App\Models\Setting::get('coupon_days') }} يوماً ولرقمه فقط.
    @if(auth()->user()->hasPermission('settings.manage'))<a href="{{ route('admin.website') }}#occasions">تغيير النسبة</a>@endif
    @if(\App\Models\Setting::get('occasions_enabled') !== '1')<br><b style="color:var(--bad)">التذكيرات متوقفة حالياً من «إدارة الموقع».</b>@endif
  </p>
  <form method="post" action="{{ route('admin.occasions.store') }}" class="row">@csrf
    <div><label>المناسبة</label><select name="type">@foreach(\App\Models\Occasion::TYPES as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach</select></div>
    <div><label>الاسم</label><input name="guest_name" value="{{ old('guest_name') }}" required></div>
    <div><label>الجوال</label><input name="phone" dir="ltr" inputmode="tel" placeholder="7XXXXXXXX" value="{{ old('phone') }}" required></div>
    <div><label>التاريخ</label><input type="date" name="date" value="{{ old('date') }}" required></div>
    <div style="flex:0"><button>إضافة</button></div>
  </form>
</div>

<form class="row" method="get" style="margin-bottom:10px"><div><input name="q" value="{{ request('q') }}" placeholder="بحث بالاسم أو الجوال"></div><div style="flex:0"><button class="secondary">بحث</button></div></form>

<table>
  <tr><th>الضيف</th><th>المناسبة</th><th>الذكرى القادمة</th><th>آخر كود خصم</th><th>من حجز</th><th></th></tr>
  @forelse($occasions as $o)
  @php($next = $o->nextDate($today))
  @php($c = $o->coupons->first())
  <tr @style(['opacity:.5' => !$o->active])>
    <td>{{ $o->guest_name }}<br><span class="muted" dir="ltr">{{ $o->phone }}</span></td>
    <td>{{ \App\Models\Occasion::TYPES[$o->type] }}<br><span class="muted">{{ $o->date->format('Y-m-d') }}</span></td>
    <td>{{ $next->format('Y-m-d') }} @if($o->years($next) > 0)<span class="muted">(الـ{{ $o->years($next) }})</span>@endif
      <br><span class="badge {{ $today->diffInDays($next) <= 7 ? 'pending_payment' : '' }}">@if($next->isToday()) اليوم 🎉 @elseif($next->isTomorrow()) غداً @else بعد {{ (int) $today->diffInDays($next) }} يوم @endif</span></td>
    <td>@if($c)<b dir="ltr">{{ $c->code }}</b> {{ $c->percent }}%<br><span class="muted">{{ $c->used_at ? 'استُخدم في '.$c->booking?->code : 'حتى '.$c->expires_on->format('Y-m-d') }}</span>@else<span class="muted">يُنشأ مع أول تذكير</span>@endif</td>
    <td>@if($o->booking)<a href="{{ route('admin.bookings.show', $o->booking) }}">{{ $o->booking->code }}</a>@else — @endif</td>
    <td>
      <form method="post" action="{{ route('admin.occasions.update', $o) }}">@csrf
        <input type="hidden" name="type" value="{{ $o->type }}"><input type="hidden" name="guest_name" value="{{ $o->guest_name }}">
        <input type="hidden" name="phone" value="{{ $o->phone }}"><input type="hidden" name="date" value="{{ $o->date->toDateString() }}">
        <input type="hidden" name="active" value="{{ $o->active ? 0 : 1 }}">
        <button class="secondary">{{ $o->active ? 'إيقاف التذكير' : 'تفعيل' }}</button>
      </form>
    </td>
  </tr>
  @empty <tr><td colspan="6" class="muted">لا توجد مناسبات بعد. تُضاف تلقائياً عندما يختار الضيف «عريس أو عروس؟» في صفحة الحجز.</td></tr>
  @endforelse
</table>
@endsection
