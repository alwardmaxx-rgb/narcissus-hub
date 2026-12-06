@extends('layouts.admin')
@section('title', 'سجل الرسائل')
@section('content')
<table>
  <tr><th>الوقت</th><th>إلى</th><th>الحدث</th><th>النص</th><th>الحالة</th></tr>
  @foreach($messages as $m)
  <tr><td>{{ $m->created_at->format('Y-m-d H:i') }}</td><td>{{ $m->to }}</td><td>{{ $m->event }}</td><td style="white-space:pre-line">{{ $m->body }}</td>
    <td><span class="badge {{ $m->status === 'failed' ? 'rejected' : 'confirmed' }}">{{ $m->status }}</span>@if($m->status==='failed')<br><span class="muted">{{ \Illuminate\Support\Str::limit($m->provider_response, 80) }}</span>@endif</td></tr>
  @endforeach
</table>
{{ $messages->links() }}
@endsection
