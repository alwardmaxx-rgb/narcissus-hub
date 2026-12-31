@extends('layouts.app')
@section('title', 'حجز '.$booking->code)
@section('content')
@php($can = auth()->user()->hasPermission('bookings.manage'))
@php($live = in_array($booking->status->value, \App\Enums\BookingStatus::holding(), true))
@php($chip = ['confirmed' => 'c-ok', 'pending_payment' => 'c-new', 'under_review' => 'c-new', 'awaiting_confirmation' => 'c-new', 'cancelled' => 'c-bad', 'expired' => 'c-gray'])
<a href="{{ url()->previous() !== url()->current() ? url()->previous() : route('admin.bookings') }}" class="muted">› رجوع</a>
<div class="card">
  <div class="row"><b class="grow" style="font-size:18px">{{ $booking->guest_name }}</b><span class="chip {{ $chip[$booking->status->value] ?? 'c-gray' }}">{{ $booking->status->label() }}</span></div>
  <div class="kv" style="margin-top:8px">
    <span>الجوال</span><a href="tel:{{ $booking->guest_phone }}"><b class="ltr">{{ $booking->guest_phone }}</b> 📞</a>
    <span>المرفق</span><b>{{ $booking->facility->name }}@if($booking->quantity > 1) ×{{ $booking->quantity }}@endif</b>
    <span>الفترة</span><b>{{ $booking->start_date->format('Y-m-d') }} ← {{ $booking->end_date->format('Y-m-d') }} · {{ $booking->guests }} شخص</b>
    <span>الغرف</span><b>@forelse($booking->rooms as $r){{ $r->number }}@if(! $loop->last)، @endif @empty — @endforelse</b>
    <span>المصدر</span><b>{{ \App\Models\Booking::SOURCES[$booking->source] ?? $booking->source }}</b>
    <span>eZee</span><b>{{ $booking->ezee_reservation_no ?? ($booking->status->value === 'confirmed' ? 'بانتظار الإدخال' : '—') }}</b>
  </div>
  <div class="amt">
    <div><span class="muted">الإجمالي</span><b>{{ number_format($booking->charges->isNotEmpty() ? $booking->billTotal() : $booking->total) }}</b></div>
    <div><span class="muted">المدفوع</span><b>{{ number_format($booking->amount_paid) }}</b></div>
    <div @class(['miss' => $booking->remaining() > 0])><span class="muted">المتبقي</span><b>{{ number_format($booking->remaining()) }}</b></div>
  </div>
  @if($booking->notes)<div class="note" style="white-space:pre-line">{{ $booking->notes }}</div>@endif
</div>

@if($can && $booking->status->canConfirm())
<div class="card">
  <form method="post" action="{{ route('admin.bookings.confirm', $booking) }}" onsubmit="return confirm('تأكيد الحجز وإرسال رسالة التأكيد للزائر؟')">@csrf<button class="b-ok">✓ تأكيد الحجز</button></form>
  <div class="muted" style="margin-top:4px">@if($booking->amount_paid < $booking->amount_due_now)لم يكتمل المبلغ المطلوب بعد. @endifتصل للزائر رسالة التأكيد.</div>
</div>
@endif

@if($can && $booking->status->value === 'confirmed')
<div class="card">
  <b>الإقامة</b>
  <div class="muted" style="margin:4px 0 8px">
    الدخول: {{ $booking->checked_in_at?->format('m-d H:i') ?? '—' }} ·
    الخروج: {{ $booking->checked_out_at?->format('m-d H:i') ?? '—' }}
    @if($booking->precheckin_at) · سجّل الضيف دخولاً مسبقاً@endif
  </div>
  @if(! $booking->checked_out_at)
  <div class="btns">
    @if(! $booking->checked_in_at)<form method="post" action="{{ route('admin.bookings.checkin', $booking) }}">@csrf<button>تسجيل دخول الضيف</button></form>@endif
    <form method="post" action="{{ route('admin.bookings.checkout', $booking) }}" onsubmit="return confirm('تسجيل خروج الضيف الآن؟ تصل مهمة التنظيف للطاقم.')">@csrf<button class="b-gh">تسجيل خروج</button></form>
  </div>
  <details class="more"><summary style="color:var(--ink2)">+ إضافة على فاتورة الغرفة</summary>
    <form method="post" action="{{ route('admin.bookings.charge', $booking) }}">@csrf
      <input name="description" placeholder="البند (ميني بار، غسيل...)" required maxlength="150">
      <input type="number" inputmode="numeric" name="amount" min="1" placeholder="المبلغ" required>
      <button class="b-dark">إضافة للفاتورة</button>
    </form>
  </details>
  @endif
</div>
@endif

@if($can)
<div class="card">
  <b>eZee FrontDesk</b>
  <form method="post" action="{{ route('admin.bookings.ezee', $booking) }}" class="row" style="margin-top:8px">@csrf
    <input name="ezee_reservation_no" value="{{ $booking->ezee_reservation_no }}" placeholder="رقم حجز eZee" required maxlength="50">
    <button style="flex:0 0 90px">حفظ</button>
  </form>
  @if($live && $booking->remaining() > 0)
  <details class="more"><summary style="color:var(--ink2)">+ دفعة نقدية في الاستقبال</summary>
    <form method="post" action="{{ route('admin.bookings.cash', $booking) }}">@csrf
      <input type="number" inputmode="numeric" name="amount" min="1" max="{{ $booking->remaining() }}" value="{{ $booking->remaining() }}" required>
      <button class="b-ok">تسجيل الدفعة</button>
    </form>
  </details>
  @endif
  @if($live)
  <details class="more"><summary>✕ إلغاء الحجز</summary>
    <form method="post" action="{{ route('admin.bookings.cancel', $booking) }}">@csrf
      <input name="reason" placeholder="سبب الإلغاء (يصل للزائر)" required maxlength="200">
      <button class="b-bad">إلغاء الحجز وإبلاغ الزائر</button>
    </form>
  </details>
  @endif
</div>
@endif

<h3 class="sec">الدفعات</h3>
@forelse($booking->payments as $p)
  <div class="card">
    <div class="row"><b class="grow">{{ $p->wallet?->name ?? 'نقداً في الاستقبال' }}</b>
      <span @class(['chip', 'c-new' => $p->status === 'submitted', 'c-ok' => $p->status === 'verified', 'c-bad' => $p->status === 'rejected'])>{{ ['submitted' => 'بانتظار المراجعة', 'verified' => 'مؤكدة', 'rejected' => 'مرفوضة'][$p->status] ?? $p->status }}</span></div>
    <div class="muted">{{ number_format($p->amount) }} ريال @if($p->transaction_ref)· <span class="ltr">{{ $p->transaction_ref }}</span>@endif @if($p->reviewer)· {{ $p->reviewer->name }}@endif</div>
    @if($p->reject_reason)<div class="note">{{ $p->reject_reason }}</div>@endif
  </div>
@empty
  <div class="muted">لا توجد دفعات.</div>
@endforelse

@if($booking->charges->isNotEmpty())
<h3 class="sec">إضافات الفاتورة</h3>
<div class="card">@foreach($booking->charges as $c)<div class="row" style="padding:4px 0"><span class="grow">{{ $c->description }}</span><b>{{ number_format($c->amount) }}</b></div>@endforeach</div>
@endif

@if(auth()->user()->hasPermission('admin.panel'))
<a class="b b-gh" href="{{ route('admin.bookings.show', $booking) }}?full=1" onclick="if(window.NarcissusApp){NarcissusApp.openInBrowser(this.href);return false;}">فتح الصفحة الكاملة في المتصفح ↗</a>
@endif
@endsection
