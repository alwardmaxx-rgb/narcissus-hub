@extends('layouts.admin')
@section('title', 'التقييمات')
@section('content')
<div class="card">
  <h2 style="margin-top:0">تقييمات الضيوف</h2>
  <p>{{ $stats->n }} تقييم · المتوسط <b>{{ $stats->n ? number_format($stats->avg, 1) : '—' }}</b> / 5 · {{ (int) $stats->high }} راضٍ (4-5 نجوم) · {{ (int) $stats->google }} ضغطوا على رابط Google</p>
  <p class="muted">من يقيّم 4 أو 5 نجوم ندعوه لكتابة تقييم على Google. من يقيّم 3 أو أقل يصل تقييمه للإدارة فقط ويصل تنبيه لجوال الطاقم.
    @if(auth()->user()->hasPermission('settings.manage') && !\App\Models\Setting::get('google_review_url'))<br><b style="color:var(--bad)">لم يُضف رابط تقييم Google بعد:</b> <a href="{{ route('admin.website') }}#guests">أضفه من «إدارة الموقع»</a>@endif</p>
  <a href="?low=1" class="secondary">التقييمات المنخفضة فقط</a> · <a href="?">الكل</a>
</div>
<table>
  <tr><th>التقييم</th><th>التعليق</th><th>الضيف</th><th>التاريخ</th></tr>
  @forelse($reviews as $r)
  <tr @style(['background:#fff1ef' => $r->rating <= 3])><td style="color:var(--gold);white-space:nowrap">{{ str_repeat('★', $r->rating) }}<span style="color:#ccc">{{ str_repeat('★', 5 - $r->rating) }}</span>@if($r->sent_to_google)<br><span class="muted">→ Google</span>@endif</td>
    <td>{{ $r->comment ?: '—' }}</td>
    <td>{{ $r->booking->guest_name }}<br><a href="{{ route('admin.bookings.show', $r->booking) }}">{{ $r->booking->code }}</a> <span class="muted" dir="ltr">{{ $r->booking->guest_phone }}</span></td>
    <td>{{ $r->created_at->format('Y-m-d') }}</td></tr>
  @empty<tr><td colspan="4" class="muted">لا توجد تقييمات بعد. يصل رابط التقييم للضيف تلقائياً بعد المغادرة.</td></tr>@endforelse
</table>
{{ $reviews->withQueryString()->links() }}
@endsection
