@extends('layouts.admin')
@section('title', 'الحملات التسويقية')
@section('content')
<div class="card">
  <h2 style="margin-top:0">📣 رسالة تسويقية لكل الضيوف</h2>
  <p class="muted">تصل إلى <b>{{ number_format($audience) }}</b> ضيف (عدا من أوقف الرسائل التسويقية). تُرسل على دفعات بنحو 50 رسالة في الدقيقة، وكل رسالة تُحسب من رصيد مزوّد الرسائل.
    اكتب {الاسم} ليُستبدل باسم كل ضيف.</p>
  <form method="post" action="{{ route('admin.campaigns.store') }}">@csrf
    <label>عنوان داخلي</label><input name="title" required maxlength="100" value="{{ old('title', 'عرض نهاية الأسبوع') }}">
    <label>نص الرسالة</label><textarea name="body" rows="4" required maxlength="600" style="width:100%">{{ old('body', $default) }}</textarea>
    <label style="font-weight:normal"><input type="checkbox" name="confirm" value="1" style="width:auto"> تأكدت من النص، أرسلها إلى {{ number_format($audience) }} ضيف</label>
    <button style="margin-top:8px">بدء الإرسال</button>
  </form>
</div>
<table>
  <tr><th>الحملة</th><th>التقدم</th><th>الحالة</th><th>بواسطة</th><th></th></tr>
  @forelse($campaigns as $c)
  <tr><td><b>{{ $c->title }}</b><br><span class="muted">{{ \Illuminate\Support\Str::limit($c->body, 90) }}</span></td>
    <td>{{ $c->sent }} / {{ $c->recipients }}</td>
    <td>{{ ['sending' => 'قيد الإرسال', 'done' => 'اكتملت', 'stopped' => 'أُوقفت'][$c->status] }}<br><span class="muted">{{ $c->created_at->format('Y-m-d H:i') }}</span></td>
    <td>{{ $c->creator?->name }}</td>
    <td>@if($c->status === 'sending')<form method="post" action="{{ route('admin.campaigns.stop', $c) }}">@csrf<button class="secondary">إيقاف</button></form>@endif</td></tr>
  @empty<tr><td colspan="5" class="muted">لا توجد حملات بعد.</td></tr>@endforelse
</table>
@endsection
