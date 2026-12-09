@extends('layouts.guest')
@section('title', 'غرفة '.$room->number)
@section('subtitle', 'غرفة '.$room->number)
@section('content')
<div class="card" style="text-align:center">
  <h2>أهلاً بك 🌸</h2>
  <p>لا توجد إقامة مسجلة في هذه الغرفة اليوم. اطلب ما تحتاجه من الاستقبال مباشرة.</p>
  <a class="btn wide" href="tel:{{ \App\Models\Setting::get('contact_phone') }}">اتصل بالاستقبال</a>
</div>
@endsection
