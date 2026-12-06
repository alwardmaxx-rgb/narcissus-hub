@extends('layouts.admin')
@section('title', 'المستخدمون')
@section('content')
<table>
  <tr><th>الاسم</th><th>البريد</th><th>الجوال</th><th>الدور</th><th>تعديل</th></tr>
  @foreach($users as $u)
  <tr><td>{{ $u->name }}</td><td>{{ $u->email }}</td><td>{{ $u->phone }}</td><td>{{ \App\Models\User::ROLES[$u->role] ?? $u->role }}</td>
    <td><form method="post" action="{{ route('admin.users.update', $u) }}" class="row">@csrf
      <div><select name="role">@foreach(\App\Models\User::ROLES as $k=>$l)<option value="{{ $k }}" @selected($u->role===$k)>{{ $l }}</option>@endforeach</select></div>
      <div><input name="password" type="password" placeholder="كلمة مرور جديدة (اختياري)" minlength="8"></div>
      <div style="flex:0"><button class="secondary">حفظ</button></div>
    </form></td></tr>
  @endforeach
</table>
<form class="card" method="post" action="{{ route('admin.users.store') }}" style="margin-top:16px">@csrf
  <h3>إضافة مستخدم</h3>
  <div class="grid">
    <div><label>الاسم</label><input name="name" required></div>
    <div><label>البريد</label><input name="email" type="email" required></div>
    <div><label>الجوال</label><input name="phone"></div>
    <div><label>الدور</label><select name="role">@foreach(\App\Models\User::ROLES as $k=>$l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select></div>
    <div><label>كلمة المرور</label><input name="password" type="password" minlength="8" required></div>
  </div>
  <p><button>إضافة</button></p>
</form>
@endsection
