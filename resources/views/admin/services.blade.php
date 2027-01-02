@extends('layouts.admin')
@section('title', 'قائمة خدمة الغرف')
@section('content')
<div class="page-head">
  <p class="muted">هذه الأصناف تظهر للضيف عندما يمسح كود الغرفة. الطلبات تصل للطاقم في <a href="{{ route('staff.requests') }}">طلبات الغرف</a>، ويُضاف المبلغ لفاتورة الغرفة عند التوصيل.</p>
  <a class="btn secondary" href="{{ route('admin.rooms.qr') }}">@icon('print')طباعة أكواد QR للغرف</a>
</div>
<form method="post" action="{{ route('admin.services.store') }}" class="card row">@csrf
  <div><label>القسم</label><select name="category">@foreach(\App\Models\ServiceItem::CATEGORIES as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach</select></div>
  <div class="w2"><label>الصنف</label><input name="name" required maxlength="100" placeholder="مثال: عصير برتقال"></div>
  <div><label>السعر (0 = مجاناً)</label><input type="number" name="price" min="0" value="0" required></div>
  <div class="fit"><button>@icon('plus')إضافة</button></div>
</form>
@foreach(\App\Models\ServiceItem::CATEGORIES as $cat => $label)
<div class="card"><h3>{{ $label }}</h3>
  @forelse($items[$cat] ?? [] as $item)
  <form method="post" action="{{ route('admin.services.update', $item) }}" @class(['row', 'line-form', 'off' => !$item->active])>@csrf
    <input type="hidden" name="category" value="{{ $item->category }}">
    <div class="w3"><label>الصنف</label><input name="name" value="{{ $item->name }}" required maxlength="100"></div>
    <div><label>السعر</label><input type="number" name="price" min="0" value="{{ $item->price }}" required></div>
    <div style="flex:0 0 90px"><label>الترتيب</label><input type="number" name="sort" min="0" value="{{ $item->sort }}"></div>
    <div class="fit"><label class="check switch inline"><input type="hidden" name="active" value="0"><input type="checkbox" name="active" value="1" @checked($item->active)> متاح</label></div>
    <div class="fit"><button class="secondary">حفظ</button></div>
  </form>
  @empty<p class="muted">لا توجد أصناف.</p>@endforelse
</div>
@endforeach
@endsection
