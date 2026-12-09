@extends('layouts.admin')
@section('title', 'الضيوف والنقاط')
@section('content')
<div class="card">
  <h2 style="margin-top:0">الضيوف ونقاط الولاء ⭐</h2>
  <p class="muted">يُنشأ ملف الضيف تلقائياً عند تسجيل دخوله أو خروجه. يكسب {{ \App\Models\Setting::get('points_per_night') }} نقاط عن كل ليلة.
    الاستبدال: {{ \App\Models\Setting::get('points_for_discount') }} نقطة = خصم {{ \App\Models\Setting::get('points_discount_percent') }}%،
    و{{ \App\Models\Setting::get('points_for_free_night') }} نقطة = ليلة مجانية.
    @if(auth()->user()->hasPermission('settings.manage'))<a href="{{ route('admin.website') }}#guests">تغيير القيم</a>@endif</p>
  <form class="row" method="get"><div><input name="q" value="{{ request('q') }}" placeholder="بحث بالاسم أو الجوال"></div>
    <div><select name="sort"><option value="">الأعلى نقاطاً</option><option value="recent" @selected(request('sort') === 'recent')>آخر زيارة</option></select></div>
    <div style="flex:0"><button class="secondary">عرض</button></div></form>
</div>
<table>
  <tr><th>الضيف</th><th>النقاط</th><th>الإقامات</th><th>آخر زيارة</th><th>التسويق</th></tr>
  @forelse($guests as $g)
  <tr><td><a href="{{ route('admin.guests.show', $g) }}">{{ $g->name }}</a><br><span class="muted" dir="ltr">{{ $g->phone }}</span></td>
    <td><b>{{ number_format($g->points) }}</b></td><td>{{ $g->stays }}</td><td>{{ $g->last_stay_on?->format('Y-m-d') ?? '—' }}</td>
    <td>{{ $g->marketing_opt_out ? 'لا يستقبل' : '✓' }}</td></tr>
  @empty<tr><td colspan="5" class="muted">لا يوجد ضيوف بعد.</td></tr>@endforelse
</table>
{{ $guests->withQueryString()->links() }}
@endsection
