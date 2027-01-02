@extends('layouts.admin')
@section('title', 'المستخدمون')
@section('content')
<p class="intro">حسابات الموظفين وصلاحياتهم. اضغط على أي موظف لتغيير دوره أو كلمة مروره.</p>
@foreach($users as $u)
<details class="item">
  <summary>
    <span class="avatar">{{ mb_substr($u->name, 0, 1) }}</span>
    <span class="main"><b>{{ $u->name }}</b><span>{{ $u->email }}@if($u->phone) · {{ $u->phone }}@endif</span></span>
    <span class="badge gold">{{ \App\Models\User::ROLES[$u->role] ?? $u->role }}</span>
    <span class="chev">@icon('down')</span>
  </summary>
  <form method="post" action="{{ route('admin.users.update', $u) }}" class="body row">@csrf
    <div><label>الدور</label><select name="role">@foreach(\App\Models\User::ROLES as $k=>$l)<option value="{{ $k }}" @selected($u->role===$k)>{{ $l }}</option>@endforeach</select></div>
    <div><label>كلمة مرور جديدة (اختياري)</label><input name="password" type="password" dir="ltr" autocomplete="new-password" minlength="8"></div>
    <div class="fit"><button>حفظ</button></div>
  </form>
</details>
@endforeach
<details class="item add" @if($errors->any()) open @endif>
  <summary><span class="mark-sq">@icon('plus')</span><span class="main"><b>إضافة مستخدم</b></span><span class="chev">@icon('down')</span></summary>
  <form class="body" method="post" action="{{ route('admin.users.store') }}">@csrf
    <div class="grid">
      <div><label>الاسم</label><input name="name" required></div>
      <div><label>البريد</label><input name="email" type="email" dir="ltr" required></div>
      <div><label>الجوال</label><input name="phone" dir="ltr"></div>
      <div><label>الدور</label><select name="role">@foreach(\App\Models\User::ROLES as $k=>$l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select></div>
      <div><label>كلمة المرور (8 أحرف على الأقل)</label><input name="password" type="password" dir="ltr" autocomplete="new-password" minlength="8" required></div>
    </div>
    <button style="margin-top:14px">إضافة</button>
  </form>
</details>
@endsection
