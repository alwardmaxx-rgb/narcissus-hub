@extends('layouts.base')
@section('title', 'تسجيل الدخول')
@section('body')
<div class="login">
  <main class="form" style="max-width:none;margin:0"><div>
    <img class="logo" src="/assets/img/logo.svg" alt="{{ config('hotel.name') }}">
    <h1>لوحة الإدارة</h1>
    <p class="lead">سجّل الدخول لمتابعة الحجوزات والضيوف</p>
    @if($errors->any())<div class="errors" role="alert">@icon('alert')<div>{{ $errors->first() }}</div></div>@endif
    <form method="post" action="{{ route('admin.login.submit') }}">@csrf
      <label for="email">البريد الإلكتروني</label><input id="email" name="email" type="email" dir="ltr" autocomplete="username" value="{{ old('email') }}" required autofocus>
      <label for="password">كلمة المرور</label><input id="password" name="password" type="password" dir="ltr" autocomplete="current-password" required>
      <label class="check"><input type="checkbox" name="remember"> تذكرني على هذا الجهاز</label>
      <button>دخول</button>
    </form>
  </div></main>
  <div class="photo"></div>
</div>
@endsection
