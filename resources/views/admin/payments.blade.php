@extends('layouts.admin')
@section('title', 'مراجعة الدفع')
@section('content')
<p class="intro">طابق كل عملية مع كشف المحفظة: رقم العملية والمبلغ والرقم المرسل. @if(\App\Models\Setting::autoConfirm())عند التأكيد يُؤكَّد الحجز وتصل الزائرَ رسالة.@else بعد تأكيد الدفعة ينتقل الحجز إلى «بانتظار التأكيد» حتى يؤكده الاستقبال أو الإدارة من صفحة الحجوزات.@endif</p>
@forelse($payments as $p)
@php($due = max(0, $p->booking->amount_due_now - $p->booking->amount_paid))
<div class="card">
  <div class="card-head">
    <div><h3>{{ $p->booking->guest_name }} <a href="{{ route('admin.bookings.show', $p->booking) }}">{{ $p->booking->code }}</a></h3><span class="muted small"><bdi dir="ltr">{{ $p->created_at->format('m-d H:i') }}</bdi> · {{ $p->created_at->diffForHumans() }}</span></div>
    @if((int) $p->amount !== (int) $due)<span class="badge under_review">@icon('alert')المبلغ لا يطابق المطلوب</span>@else<span class="badge confirmed">المبلغ مطابق للمطلوب</span>@endif
  </div>
  <dl class="kv">
    <div><dt>رقم العملية</dt><dd style="font-size:19px;font-weight:700;user-select:all">{{ $p->transaction_ref }}</dd></div>
    <div><dt>المحفظة والرقم المرسل</dt><dd>{{ $p->wallet->name }} · {{ $p->payer_phone ?: '—' }}</dd></div>
    <div><dt>المبلغ المُدخل</dt><dd>{{ number_format($p->amount) }} ريال</dd></div>
    <div><dt>المطلوب</dt><dd>{{ number_format($due) }} ريال</dd></div>
  </dl>
  <hr class="sep">
  <div class="cols">
    <form method="post" action="{{ route('admin.payments.approve', $p) }}" class="row">@csrf
      <div><label>المبلغ الفعلي في الكشف</label><input name="actual_amount" type="number" value="{{ $p->amount }}"></div>
      <div class="fit"><button class="ok">@icon('check')تأكيد الدفعة</button></div>
    </form>
    <form method="post" action="{{ route('admin.payments.reject', $p) }}" class="row">@csrf
      <div><label>سبب الرفض</label><input name="reason" required></div>
      <div class="fit"><button class="danger">رفض</button></div>
    </form>
  </div>
</div>
@empty
<div class="card empty">@icon('payments')لا توجد دفعات بانتظار المراجعة.</div>
@endforelse
@endsection
