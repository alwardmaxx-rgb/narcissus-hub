@extends('layouts.admin')
@section('title', 'المحافظ')
@section('content')
<p class="intro">أرقام التاجر التي يحوّل إليها الزائر. اضغط على أي محفظة لتعديلها. كل المحافظ تعمل الآن بالمراجعة اليدوية، ويتحول كل منها إلى التحقق الآلي عند ربط واجهته.</p>
@foreach($wallets->push(new \App\Models\Wallet(['adapter'=>'manual','active'=>true])) as $w)
<details @class(['item', 'add' => !$w->exists])>
  <summary>
    <span class="mark-sq">@if($w->exists)@icon('wallet')@else @icon('plus')@endif</span>
    @if($w->exists)
    <span class="main"><b>{{ $w->name }}</b><span>{{ $w->merchant_number }}@if($w->merchant_name) · {{ $w->merchant_name }}@endif</span></span>
    <span class="badge {{ $w->active ? 'confirmed' : '' }}">{{ $w->active ? 'مفعّلة' : 'موقوفة' }}</span>
    @else
    <span class="main"><b>إضافة محفظة جديدة</b></span>
    @endif
    <span class="chev">@icon('down')</span>
  </summary>
  <form class="body" method="post" action="{{ $w->exists ? route('admin.wallets.update', $w) : route('admin.wallets.store') }}">@csrf
    <div class="grid">
      <div><label>الرمز (إنجليزي)</label><input name="code" dir="ltr" value="{{ $w->code }}" required pattern="[a-z0-9_]+"></div>
      <div><label>الاسم</label><input name="name" value="{{ $w->name }}" required></div>
      <div><label>رقم التاجر</label><input name="merchant_number" value="{{ $w->merchant_number }}" required></div>
      <div><label>اسم الحساب</label><input name="merchant_name" value="{{ $w->merchant_name }}"></div>
      <div><label>طريقة التحقق</label><select name="adapter">@foreach(array_keys(\App\Services\Wallets\WalletRegistry::ADAPTERS) as $a)<option value="{{ $a }}" @selected($w->adapter===$a)>{{ $a === 'manual' ? 'مراجعة يدوية' : $a }}</option>@endforeach</select></div>
      <div><label>مفعّلة</label><select name="active"><option value="1" @selected($w->active)>نعم</option><option value="0" @selected(!$w->active)>لا</option></select></div>
    </div>
    <button style="margin-top:14px">{{ $w->exists ? 'حفظ' : 'إضافة محفظة' }}</button>
  </form>
</details>
@endforeach
@endsection
