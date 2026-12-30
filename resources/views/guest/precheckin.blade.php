@extends('layouts.guest')
@section('title', 'الدخول المسبق')
@section('subtitle', 'الدخول المسبق · حجز '.$booking->code)
@section('content')
<div class="card">
  <h2>وفّر وقتك عند الوصول ⏱️</h2>
  <p class="muted">{{ $booking->guest_name }} · {{ $booking->facility->name }} · الوصول {{ $booking->start_date->format('Y-m-d') }}</p>
  @if($booking->precheckin_at)<div class="flash" style="margin:8px 0">✓ سُجّل دخولك المسبق {{ $booking->precheckin_at->format('Y-m-d H:i') }}. يمكنك تعديل البيانات أدناه.</div>@endif
  <form method="post" action="{{ route('guest.precheckin.save', [$booking, $token]) }}" enctype="multipart/form-data">@csrf
    <label>نوع الهوية</label>
    <select name="id_type">@foreach(\App\Http\Controllers\GuestController::ID_TYPES as $k => $v)<option value="{{ $k }}" @selected(old('id_type', $booking->id_type) === $k)>{{ $v }}</option>@endforeach</select>
    <label>رقم الهوية</label>
    <input name="id_number" dir="ltr" value="{{ old('id_number', $booking->id_number) }}" required maxlength="40">
    <label>صورة الهوية @if($booking->id_file)<span class="muted">(مرفوعة ✓، ارفع صورة جديدة للتغيير فقط)</span>@endif</label>
    <input type="file" name="id_photo" accept="image/*" capture="environment" @required(!$booking->id_file)>
    <label>موعد وصولك التقريبي</label>
    <input name="arrival_time" value="{{ old('arrival_time', $booking->arrival_time) }}" placeholder="مثال: 3 عصراً" maxlength="20">
    <button class="wide" style="margin-top:14px">حفظ</button>
  </form>
  <p class="muted" style="margin-bottom:0">🔒 صورة الهوية محفوظة بشكل خاص، لا يراها إلا موظف الاستقبال، وتُحذف تلقائياً بعد مغادرتك.</p>
</div>
<a class="btn ghost wide" href="{{ $booking->guestUrl() }}">صفحة إقامتي</a>
@endsection
