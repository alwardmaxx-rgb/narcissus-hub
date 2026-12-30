@extends('layouts.admin')
@section('title', 'المنيو')
@section('content')
<style>
.items{width:100%}.items img{width:44px;height:44px;border-radius:8px;object-fit:cover}
.items input{padding:5px}.items td{vertical-align:middle}
.off{opacity:.55}
</style>
<p class="muted">هذا ما يراه الزائر في <a href="{{ route('menu') }}" target="_blank">صفحة المنيو</a>. الأسعار بالريال اليمني. الصنف بلا سعر يظهر للزائر بعبارة "السعر يُحدد قريباً" ولا يمكن طلبه حتى تضع سعره. زر "نفد" يخفي الصنف مؤقتاً عن الطلب.</p>
@foreach($categories as $c)
<div class="card">
  <form method="post" action="{{ route('admin.menu.categories.update', $c) }}" class="row">@csrf
    <div><label>القسم</label><input name="name" value="{{ $c->name }}" required></div>
    <div><label>بالإنجليزية</label><input name="name_en" value="{{ $c->name_en }}"></div>
    <div><label>ظاهر للزائر</label><select name="active"><option value="1" @selected($c->active)>نعم</option><option value="0" @selected(!$c->active)>لا</option></select></div>
    <div style="flex:0"><button class="secondary">حفظ القسم</button></div>
  </form>
  <table class="items" style="margin-top:12px">
    @foreach($c->items as $i)
    <tr @class(['off' => !$i->available || $i->price===null])>
      <td>@if($i->imageUrl())<img src="{{ $i->imageUrl() }}" alt="">@endif</td>
      <td colspan="5">
        <form id="f{{ $i->id }}" method="post" action="{{ route('admin.menu.items.update', $i) }}" class="row" style="gap:6px">@csrf
          <input type="hidden" name="menu_category_id" value="{{ $c->id }}">
          <input name="name" value="{{ $i->name }}" required style="flex:2" aria-label="الصنف">
          <input name="name_en" value="{{ $i->name_en }}" style="flex:2" aria-label="بالإنجليزية">
          <label style="flex:1;margin:0">السعر<input name="price" type="number" min="0" value="{{ $i->price }}" placeholder="بلا سعر"></label>
          <label style="flex:1;margin:0">سعرات<input name="kcal" type="number" min="0" value="{{ $i->kcal }}"></label>
          <label style="flex:1;margin:0">متوفر<select name="available"><option value="1" @selected($i->available)>نعم</option><option value="0" @selected(!$i->available)>لا</option></select></label>
        </form>
      </td>
      <td><button form="f{{ $i->id }}">حفظ</button></td>
      <td><form method="post" action="{{ route('admin.menu.items.toggle', $i) }}">@csrf<button class="secondary">{{ $i->available ? 'نفد' : 'أعِده متوفراً' }}</button></form></td>
    </tr>
    @endforeach
  </table>
  <form method="post" action="{{ route('admin.menu.items.store') }}" class="row" style="margin-top:10px">@csrf
    <input type="hidden" name="menu_category_id" value="{{ $c->id }}"><input type="hidden" name="available" value="1">
    <div><label>صنف جديد في {{ $c->name }}</label><input name="name" required></div>
    <div><label>بالإنجليزية</label><input name="name_en"></div>
    <div><label>السعر</label><input name="price" type="number" min="0"></div>
    <div><label>سعرات</label><input name="kcal" type="number" min="0"></div>
    <div style="flex:0"><button>إضافة</button></div>
  </form>
</div>
@endforeach
<form class="card row" method="post" action="{{ route('admin.menu.categories.store') }}">@csrf
  <div><label>قسم جديد</label><input name="name" required></div>
  <div><label>بالإنجليزية</label><input name="name_en"></div>
  <input type="hidden" name="active" value="1">
  <div style="flex:0"><button>إضافة قسم</button></div>
</form>
@endsection
