@extends('layouts.admin')
@section('title', 'قائمة خدمة الغرف')
@section('content')
<div class="card">
  <h2 style="margin-top:0">🛎️ قائمة خدمة الغرف</h2>
  <p class="muted">هذه الأصناف تظهر للضيف عندما يمسح كود الغرفة. الطلبات تصل للطاقم في <a href="{{ route('staff.requests') }}">تطبيق الطاقم ← الطلبات</a>، ويُضاف المبلغ لفاتورة الغرفة عند التوصيل.
    <a href="{{ route('admin.rooms.qr') }}">طباعة أكواد QR للغرف</a></p>
  <form method="post" action="{{ route('admin.services.store') }}" class="row">@csrf
    <div><label>القسم</label><select name="category">@foreach(\App\Models\ServiceItem::CATEGORIES as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach</select></div>
    <div><label>الصنف</label><input name="name" required maxlength="100" placeholder="مثال: عصير برتقال"></div>
    <div><label>السعر (0 = مجاناً)</label><input type="number" name="price" min="0" value="0" required></div>
    <div style="flex:0"><button>إضافة</button></div>
  </form>
</div>
@foreach(\App\Models\ServiceItem::CATEGORIES as $cat => $label)
<div class="card"><h3 style="margin-top:0">{{ $label }}</h3>
  @forelse($items[$cat] ?? [] as $item)
  <form method="post" action="{{ route('admin.services.update', $item) }}" class="row" @style(['opacity:.55' => !$item->active])>@csrf
    <input type="hidden" name="category" value="{{ $item->category }}">
    <div style="flex:3"><input name="name" value="{{ $item->name }}" required maxlength="100"></div>
    <div><input type="number" name="price" min="0" value="{{ $item->price }}" required></div>
    <div style="flex:0 0 80px"><input type="number" name="sort" min="0" value="{{ $item->sort }}" title="الترتيب"></div>
    <div style="flex:0;white-space:nowrap"><label style="font-weight:normal"><input type="hidden" name="active" value="0"><input type="checkbox" name="active" value="1" style="width:auto" @checked($item->active)> متاح</label></div>
    <div style="flex:0"><button class="secondary">حفظ</button></div>
  </form>
  @empty<p class="muted">لا توجد أصناف.</p>@endforelse
</div>
@endforeach
@endsection
