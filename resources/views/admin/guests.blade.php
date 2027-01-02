@extends('layouts.admin')
@section('title', 'الضيوف والنقاط')
@section('content')
<p class="intro">يُنشأ ملف الضيف تلقائياً عند تسجيل دخوله أو خروجه. يكسب {{ \App\Models\Setting::get('points_per_night') }} نقاط عن كل ليلة.
  الاستبدال: {{ \App\Models\Setting::get('points_for_discount') }} نقطة = خصم {{ \App\Models\Setting::get('points_discount_percent') }}%،
  و{{ \App\Models\Setting::get('points_for_free_night') }} نقطة = ليلة مجانية.
  @if(auth()->user()->hasPermission('settings.manage'))<a href="{{ route('admin.website') }}#guests">تغيير القيم</a>@endif</p>
<form class="card row" method="get"><div class="w3"><label for="q">بحث</label><input id="q" name="q" value="{{ request('q') }}" placeholder="الاسم أو الجوال"></div>
  <div><label for="sort">الترتيب</label><select id="sort" name="sort"><option value="">الأعلى نقاطاً</option><option value="recent" @selected(request('sort') === 'recent')>آخر زيارة</option></select></div>
  <div class="fit"><button>@icon('search')عرض</button></div></form>
@if($guests->isEmpty())<div class="card empty">@icon('guests')لا يوجد ضيوف مطابقون.</div>@else
<div class="table"><table>
  <tr><th>الضيف</th><th>النقاط</th><th>الإقامات</th><th>آخر زيارة</th><th>الرسائل التسويقية</th></tr>
  @foreach($guests as $g)
  <tr><td><div><a class="who" href="{{ route('admin.guests.show', $g) }}">{{ $g->name }}</a><span class="sub"><bdi dir="ltr">{{ $g->phone }}</bdi></span></div></td>
    <td><span class="badge gold">{{ number_format($g->points) }}</span></td><td>{{ $g->stays }}</td><td>{{ $g->last_stay_on?->format('Y-m-d') ?? '—' }}</td>
    <td>{{ $g->marketing_opt_out ? 'لا يستقبل' : 'يستقبل' }}</td></tr>
  @endforeach
</table></div>
{{ $guests->withQueryString()->links('admin.partials.pager') }}@endif
@endsection
