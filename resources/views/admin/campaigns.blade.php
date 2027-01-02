@extends('layouts.admin')
@section('title', 'الحملات التسويقية')
@section('content')
<div class="card">
  <h2>@icon('campaign')رسالة تسويقية لكل الضيوف</h2>
  <p class="muted">تصل إلى <b>{{ number_format($audience) }}</b> ضيف (عدا من أوقف الرسائل التسويقية). تُرسل على دفعات بنحو 50 رسالة في الدقيقة، وكل رسالة تُحسب من رصيد مزوّد الرسائل.
    اكتب {الاسم} ليُستبدل باسم كل ضيف.</p>
  <form method="post" action="{{ route('admin.campaigns.store') }}">@csrf
    <label>عنوان داخلي</label><input name="title" required maxlength="100" value="{{ old('title', 'عرض نهاية الأسبوع') }}">
    <label>نص الرسالة</label><textarea name="body" rows="4" required maxlength="600">{{ old('body', $default) }}</textarea>
    <label class="check" style="margin:12px 0"><input type="checkbox" name="confirm" value="1"> تأكدت من النص، أرسلها إلى {{ number_format($audience) }} ضيف</label>
    <button>@icon('campaign')بدء الإرسال</button>
  </form>
</div>
@if($campaigns->isEmpty())<div class="card empty">@icon('campaign')لا توجد حملات بعد.</div>@else
<div class="table"><table>
  <tr><th>الحملة</th><th>التقدم</th><th>الحالة</th><th>بواسطة</th><th></th></tr>
  @foreach($campaigns as $c)
  <tr><td class="full"><span class="strong">{{ $c->title }}</span><span class="sub">{{ \Illuminate\Support\Str::limit($c->body, 90) }}</span></td>
    <td style="min-width:130px"><div style="flex:1">{{ $c->sent }} من {{ $c->recipients }}<div class="bar"><i style="width:{{ $c->recipients ? min(100, round($c->sent * 100 / $c->recipients)) : 0 }}%"></i></div></div></td>
    <td><div><span class="badge {{ ['sending' => 'preparing', 'done' => 'confirmed', 'stopped' => 'cancelled'][$c->status] }}">{{ ['sending' => 'قيد الإرسال', 'done' => 'اكتملت', 'stopped' => 'أُوقفت'][$c->status] }}</span><span class="sub"><bdi dir="ltr">{{ $c->created_at->format('Y-m-d H:i') }}</bdi></span></div></td>
    <td>{{ $c->creator?->name }}</td>
    <td>@if($c->status === 'sending')<form method="post" action="{{ route('admin.campaigns.stop', $c) }}">@csrf<button class="danger sm">إيقاف</button></form>@endif</td></tr>
  @endforeach
</table></div>@endif
@endsection
