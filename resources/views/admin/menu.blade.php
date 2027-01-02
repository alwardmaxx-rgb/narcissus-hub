@extends('layouts.admin')
@section('title', 'المنيو')
@section('content')
<p class="intro">هذا ما يراه الزائر في <a href="{{ route('menu') }}" target="_blank">صفحة المنيو</a>. الأسعار بالريال اليمني. الصنف بلا سعر يظهر للزائر بعبارة "السعر يُحدد قريباً" ولا يمكن طلبه حتى تضع سعره. زر "نفد" يخفي الصنف مؤقتاً عن الطلب.</p>
@foreach($categories as $c)
<div class="card">
  <form method="post" action="{{ route('admin.menu.categories.update', $c) }}" class="row">@csrf
    <div><label>القسم</label><input name="name" value="{{ $c->name }}" required></div>
    <div><label>بالإنجليزية</label><input name="name_en" value="{{ $c->name_en }}"></div>
    <div><label>ظاهر للزائر</label><select name="active"><option value="1" @selected($c->active)>نعم</option><option value="0" @selected(!$c->active)>لا</option></select></div>
    <div class="fit"><button class="secondary">حفظ القسم</button></div>
  </form>
  <div style="margin-top:14px">
    @foreach($c->items as $i)
    <div @class(['dish', 'off' => !$i->available || $i->price===null])>
      @if($i->imageUrl())<img src="{{ $i->imageUrl() }}" alt="" loading="lazy">@else<span class="ph">@icon('orders')</span>@endif
      <form id="f{{ $i->id }}" method="post" action="{{ route('admin.menu.items.update', $i) }}" class="fields">@csrf
        <input type="hidden" name="menu_category_id" value="{{ $c->id }}">
        <label>الصنف<input name="name" value="{{ $i->name }}" required></label>
        <label>بالإنجليزية<input name="name_en" dir="ltr" value="{{ $i->name_en }}"></label>
        <label>السعر<input name="price" type="number" min="0" value="{{ $i->price }}" placeholder="بلا سعر"></label>
        <label>سعرات<input name="kcal" type="number" min="0" value="{{ $i->kcal }}"></label>
        <label>متوفر<select name="available"><option value="1" @selected($i->available)>نعم</option><option value="0" @selected(!$i->available)>لا</option></select></label>
      </form>
      <div class="acts"><button form="f{{ $i->id }}" class="secondary">حفظ</button>
        <form method="post" action="{{ route('admin.menu.items.toggle', $i) }}">@csrf<button @class(['danger' => $i->available, 'ok' => !$i->available]) style="min-width:84px">{{ $i->available ? 'نفد' : 'توفّر' }}</button></form></div>
    </div>
    @endforeach
  </div>
  <form method="post" action="{{ route('admin.menu.items.store') }}" class="row" style="margin-top:14px">@csrf
    <input type="hidden" name="menu_category_id" value="{{ $c->id }}"><input type="hidden" name="available" value="1">
    <div><label>صنف جديد في {{ $c->name }}</label><input name="name" required></div>
    <div><label>بالإنجليزية</label><input name="name_en"></div>
    <div><label>السعر</label><input name="price" type="number" min="0"></div>
    <div><label>سعرات</label><input name="kcal" type="number" min="0"></div>
    <div class="fit"><button>@icon('plus')إضافة</button></div>
  </form>
</div>
@endforeach
<form class="card row" method="post" action="{{ route('admin.menu.categories.store') }}">@csrf
  <div><label>قسم جديد</label><input name="name" required></div>
  <div><label>بالإنجليزية</label><input name="name_en"></div>
  <input type="hidden" name="active" value="1">
  <div class="fit"><button>@icon('plus')إضافة قسم</button></div>
</form>
@endsection
