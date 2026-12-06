@extends('layouts.base')
@section('title', 'تسجيل الدخول')
@section('body')
<main style="max-width:380px">
  <div class="card">
    <h2>{{ config('hotel.name') }}</h2>
    @if($errors->any())<div class="errors">{{ $errors->first() }}</div>@endif
    <form method="post" action="{{ route('admin.login.submit') }}">@csrf
      <label>البريد الإلكتروني</label><input name="email" type="email" value="{{ old('email') }}" required autofocus>
      <label>كلمة المرور</label><input name="password" type="password" required>
      <p><label style="display:inline"><input type="checkbox" name="remember" style="width:auto"> تذكرني</label></p>
      <button>دخول</button>
    </form>
  </div>
</main>
@endsection
