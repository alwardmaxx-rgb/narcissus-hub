@extends('layouts.admin')
@section('title', 'المرافق والأسعار')
@section('content')
@php($units = ['night' => 'لليلة', 'day' => 'لليوم', 'person' => 'للشخص'])
@php($hints = [
  'components' => "مثال:\nسرير مزدوج كبير\nصالة جلوس\nحمام خاص\nثلاجة صغيرة",
  'services' => "مثال:\nإنترنت مجاني\nخدمة غرف 24 ساعة\nتنظيف يومي",
  'instructions' => "مثال:\nالدخول من الساعة 2 ظهراً\nيلزم إحضار الهوية\nالتدخين ممنوع",
])
<p class="intro">كل ما يُحجز من الموقع. اضغط على أي مرفق لتعديله. «العدد» هو عدد الوحدات التي يمكن حجزها في نفس الوقت (مثلاً 12 غرفة ديلوكس). الأسعار بالريال اليمني. وفي كل مرفق خانات «المكونات» و«الخدمات» و«التعليمات»، وما تكتبه فيها يظهر في الموقع وصفحة الحجز فور الحفظ.</p>
@foreach($facilities->push(new \App\Models\Facility(['kind'=>'room','units'=>1,'price_unit'=>'night','deposit_percent'=>100,'active'=>true])) as $f)
@php($content = $f->content())
@php($written = array_filter(array_map('count', $content)))
<details @class(['item', 'add' => !$f->exists])>
  <summary>
    <span class="mark-sq">@if($f->exists)@icon('facility')@else @icon('plus')@endif</span>
    @if($f->exists)
    <span class="main"><b>{{ $f->name }}</b><span>{{ \App\Models\Facility::KINDS[$f->kind] ?? $f->kind }} · {{ $f->units }} وحدة · {{ number_format($f->price) }} ريال {{ $units[$f->price_unit] ?? '' }}{{ $written ? '' : ' · لم تُكتب المكونات والتعليمات بعد' }}</span></span>
    <span class="badge {{ $f->active ? 'confirmed' : '' }}">{{ $f->active ? 'متاح للحجز' : 'موقوف' }}</span>
    @else
    <span class="main"><b>إضافة مرفق جديد</b></span>
    @endif
    <span class="chev">@icon('down')</span>
  </summary>
  <form class="body" method="post" action="{{ $f->exists ? route('admin.facilities.update', $f) : route('admin.facilities.store') }}">@csrf
    <div class="grid">
      <div><label>النوع</label><select name="kind">@foreach(\App\Models\Facility::KINDS as $k=>$l)<option value="{{ $k }}" @selected($f->kind===$k)>{{ $l }}</option>@endforeach</select></div>
      <div><label>الاسم</label><input name="name" value="{{ $f->name }}" required></div>
      <div><label>العدد المتاح</label><input name="units" type="number" min="1" value="{{ $f->units }}" required></div>
      <div><label>السعر (ريال)</label><input name="price" type="number" min="0" value="{{ $f->price }}" required></div>
      <div><label>وحدة السعر</label><select name="price_unit">@foreach($units as $k=>$l)<option value="{{ $k }}" @selected($f->price_unit===$k)>{{ $l }}</option>@endforeach</select></div>
      <div><label>نسبة العربون المطلوبة الآن %</label><input name="deposit_percent" type="number" min="1" max="100" value="{{ $f->deposit_percent }}" required></div>
      <div><label>أقصى عدد أشخاص للوحدة</label><input name="max_guests" type="number" min="1" value="{{ $f->max_guests }}"></div>
      <div><label>متاح للحجز</label><select name="active"><option value="1" @selected($f->active)>نعم</option><option value="0" @selected(!$f->active)>لا</option></select></div>
    </div>
    <label style="margin-top:12px">الوصف</label><textarea name="description" rows="2">{{ $f->description }}</textarea>
    <hr class="sep">
    <h3>ما يقرأه الضيف عن هذا المرفق</h3>
    <p class="muted small">اكتب كل بند في سطر مستقل. الخانة الفارغة لا تظهر للضيف.</p>
    <div class="grid">
      @foreach(\App\Models\Facility::CONTENT as $k => $l)
      <div><label>{{ $l }}<textarea name="content[{{ $k }}]" rows="7" maxlength="3000" placeholder="{{ $hints[$k] }}">{{ implode("\n", $content[$k]) }}</textarea></label></div>
      @endforeach
    </div>
    <button style="margin-top:14px">{{ $f->exists ? 'حفظ' : 'إضافة' }}</button>
  </form>
</details>
@endforeach
@endsection
