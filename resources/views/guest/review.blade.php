@extends('layouts.guest')
@section('title', 'قيّم إقامتك')
@section('subtitle', 'رأيك يهمنا')
@section('content')
@if($review)
  <div class="card" style="text-align:center">
    <div style="font-size:34px;color:var(--gold)">{{ str_repeat('★', $review->rating) }}</div>
    @if($review->rating >= 4)
      <h2>شكراً يا {{ $booking->guest_name }} 🌸</h2>
      @if($google)
        <p>يسعدنا جداً أن إقامتك أعجبتك! هل تشاركنا رأيك على Google؟ يساعدنا ذلك كثيراً.</p>
        <a class="btn wide" href="{{ route('guest.review.google', [$booking, $token]) }}" rel="noopener">اكتب تقييمك على Google</a>
      @else
        <p>يسعدنا أن إقامتك أعجبتك، وننتظرك مرة أخرى.</p>
      @endif
    @else
      <h2>نعتذر لك يا {{ $booking->guest_name }}</h2>
      <p>وصلت ملاحظتك مباشرة إلى إدارة الفندق، وسنتواصل معك لتصحيح الأمر. شكراً لصراحتك.</p>
    @endif
  </div>
@else
  <div class="card">
    <h2 style="text-align:center">كيف كانت إقامتك في {{ config('hotel.name') }}؟</h2>
    <form method="post" action="{{ route('guest.review.save', [$booking, $token]) }}">@csrf
      <div class="stars">
        @for($i = 5; $i >= 1; $i--)<input type="radio" name="rating" id="s{{ $i }}" value="{{ $i }}" @checked(old('rating') == $i)><label for="s{{ $i }}" title="{{ $i }}">★</label>@endfor
      </div>
      <label>ملاحظاتك (اختياري)</label>
      <textarea name="comment" rows="4" maxlength="1000" placeholder="ما الذي أعجبك؟ وما الذي نحسّنه؟">{{ old('comment') }}</textarea>
      <button class="wide" style="margin-top:12px">إرسال التقييم</button>
    </form>
  </div>
@endif
@endsection
