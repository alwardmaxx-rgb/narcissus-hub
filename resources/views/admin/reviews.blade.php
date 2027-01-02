@extends('layouts.admin')
@section('title', 'تقييمات الضيوف')
@section('content')
<div class="kpis">
  <div class="kpi"><span>متوسط التقييم</span><b>{{ $stats->n ? number_format($stats->avg, 1) : '—' }} <small>من 5</small></b></div>
  <div class="kpi"><span>عدد التقييمات</span><b>{{ $stats->n }}</b></div>
  <div class="kpi"><span>راضون (4 و5 نجوم)</span><b>{{ (int) $stats->high }}</b></div>
  <div class="kpi"><span>ضغطوا على رابط Google</span><b>{{ (int) $stats->google }}</b></div>
</div>
<p class="intro">من يقيّم 4 أو 5 نجوم ندعوه لكتابة تقييم على Google. من يقيّم 3 أو أقل يصل تقييمه للإدارة فقط ويصل تنبيه لجوال الطاقم.</p>
@if(auth()->user()->hasPermission('settings.manage') && !\App\Models\Setting::get('google_review_url'))<p class="note warn" style="margin-bottom:16px">@icon('alert')<span>لم يُضف رابط تقييم Google بعد. <a href="{{ route('admin.website') }}#guests">أضفه من «إدارة الموقع»</a></span></p>@endif
<div class="tabs"><a href="?" @class(['on' => !request('low')])>الكل</a><a href="?low=1" @class(['on' => request('low')])>المنخفضة فقط</a></div>
@if($reviews->isEmpty())<div class="card empty">@icon('star')لا توجد تقييمات. يصل رابط التقييم للضيف تلقائياً بعد المغادرة.</div>@else
<div class="table"><table>
  <tr><th>التقييم</th><th>التعليق</th><th>الضيف</th><th>التاريخ</th></tr>
  @foreach($reviews as $r)
  <tr><td><div><span class="stars" role="img" aria-label="{{ $r->rating }} من 5">{{ str_repeat('★', $r->rating) }}<i>{{ str_repeat('★', 5 - $r->rating) }}</i></span>@if($r->rating <= 3)<span class="sub bad">منخفض</span>@elseif($r->sent_to_google)<span class="sub">فتح رابط Google</span>@endif</div></td>
    <td>{{ $r->comment ?: '—' }}</td>
    <td><div><span class="strong">{{ $r->booking->guest_name }}</span><span class="sub"><a href="{{ route('admin.bookings.show', $r->booking) }}">{{ $r->booking->code }}</a> · <bdi dir="ltr">{{ $r->booking->guest_phone }}</bdi></span></div></td>
    <td class="nowrap"><bdi dir="ltr">{{ $r->created_at->format('Y-m-d') }}</bdi></td></tr>
  @endforeach
</table></div>
{{ $reviews->withQueryString()->links('admin.partials.pager') }}@endif
@endsection
