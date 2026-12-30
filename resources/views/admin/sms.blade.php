@extends('layouts.admin')
@section('title', 'سجل الرسائل')
@section('content')
<div class="card">
  <strong>مزوّد الرسائل الحالي:</strong> {{ ['log' => 'وضع التجربة (لا تُرسل الرسائل فعلياً، تظهر هنا فقط)', 'smsto' => 'SMS.to', 'http' => 'مزوّد HTTP مخصص'][config('sms.driver')] ?? config('sms.driver') }}
  · اسم المرسل: <span dir="ltr">{{ config('sms.driver') === 'smsto' ? config('sms.smsto.sender') : config('sms.http.sender') }}</span>
  <form method="post" action="{{ route('admin.sms.test') }}" class="row" style="margin-top:10px">@csrf
    <div><label>أرسل رسالة تجريبية إلى</label><input name="phone" inputmode="tel" placeholder="7XXXXXXXX" dir="ltr" required></div>
    <div style="flex:0"><button>إرسال</button></div>
  </form>
  @error('phone')<div class="errors" style="margin-top:8px">{{ $message }}</div>@enderror
</div>
<table>
  <tr><th>الوقت</th><th>إلى</th><th>الحدث</th><th>النص</th><th>الحالة</th></tr>
  @foreach($messages as $m)
  <tr><td>{{ $m->created_at->format('Y-m-d H:i') }}</td><td>{{ $m->to }}</td><td>{{ $m->event }}</td><td style="white-space:pre-line">{{ $m->body }}</td>
    <td><span class="badge {{ $m->status === 'failed' ? 'rejected' : 'confirmed' }}">{{ $m->status }}</span>@if($m->status==='failed')<br><span class="muted">{{ \Illuminate\Support\Str::limit($m->provider_response, 80) }}</span>@endif</td></tr>
  @endforeach
</table>
{{ $messages->links() }}
@endsection
