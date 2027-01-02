@extends('layouts.admin')
@section('title', 'سجل الرسائل')
@section('content')
<div class="card">
  <dl class="kv">
    <div><dt>مزوّد الرسائل الحالي</dt><dd>{{ ['log' => 'وضع التجربة (لا تُرسل الرسائل فعلياً، تظهر هنا فقط)', 'smsto' => 'SMS.to', 'http' => 'مزوّد HTTP مخصص'][config('sms.driver')] ?? config('sms.driver') }}</dd></div>
    <div><dt>اسم المرسل</dt><dd><bdi dir="ltr">{{ config('sms.driver') === 'smsto' ? config('sms.smsto.sender') : config('sms.http.sender') }}</bdi></dd></div>
  </dl>
  <hr class="sep">
  <form method="post" action="{{ route('admin.sms.test') }}" class="row">@csrf
    <div style="max-width:340px"><label>أرسل رسالة تجريبية إلى</label><input name="phone" inputmode="tel" placeholder="7XXXXXXXX" dir="ltr" required></div>
    <div class="fit"><button class="secondary">إرسال</button></div>
  </form>
</div>
@if($messages->isEmpty())<div class="card empty">@icon('sms')لا توجد رسائل بعد.</div>@else
<div class="table"><table>
  <tr><th>الوقت</th><th>إلى</th><th>الرسالة</th><th>الحالة</th></tr>
  @foreach($messages as $m)
  <tr><td class="nowrap"><bdi dir="ltr">{{ $m->created_at->format('Y-m-d H:i') }}</bdi></td><td><bdi dir="ltr">{{ $m->to }}</bdi></td><td class="full"><span class="strong">{{ \App\Services\Sms\Templates::ALL[$m->event][0] ?? $m->event }}</span><span class="sub" style="white-space:pre-line">{{ $m->body }}</span></td>
    <td><div>@include('admin.partials.sms-status')@if($m->status==='failed')<span class="sub">{{ \Illuminate\Support\Str::limit($m->provider_response, 80) }}</span>@endif</div></td></tr>
  @endforeach
</table></div>
{{ $messages->links('admin.partials.pager') }}@endif
@endsection
