@extends('layouts.app')
@section('title', 'المنيو')
@section('content')
<div class="muted">اضغط على الصنف عندما ينفد ليختفي من منيو الضيوف، واضغط مرة أخرى عند توفره. تعديل الأسعار والأصناف من لوحة الإدارة في الموقع.</div>
@forelse($categories as $c)
  <h3 class="sec">{{ $c->name }}</h3>
  <div class="card" style="padding:4px 14px">
  @forelse($c->items as $i)
    <form method="post" action="{{ route('admin.menu.items.toggle', $i) }}" class="row" style="padding:10px 0;@if(! $loop->last)border-bottom:1px solid var(--line);@endif">@csrf
      <div class="grow" @if(! $i->available) style="opacity:.55" @endif><b>{{ $i->name }}</b><div class="muted">{{ $i->price ? number_format($i->price).' ريال' : 'بدون سعر' }}</div></div>
      <button style="flex:0 0 auto;width:auto;padding:8px 14px" @class(['b-ok' => $i->available, 'b-gh' => ! $i->available])>{{ $i->available ? 'متوفر' : 'غير متوفر' }}</button>
    </form>
  @empty
    <div class="muted" style="padding:10px 0">لا أصناف.</div>
  @endforelse
  </div>
@empty
  <div class="empty">لم تُضف أقسام المنيو بعد.</div>
@endforelse
@endsection
