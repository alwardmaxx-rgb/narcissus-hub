@extends('layouts.app')
@section('title', 'مراجعة الدفع')
@section('content')
<div class="tabs">
  <a href="?show=pending" @class(['on' => $show === 'pending'])>بانتظار المراجعة {{ $payments->count() ?: '' }}</a>
  <a href="?show=verified" @class(['on' => $show === 'verified'])>المؤكدة اليوم</a>
  <a href="?show=rejected" @class(['on' => $show === 'rejected'])>المرفوضة اليوم</a>
</div>
@if($show === 'pending')
  <div class="muted">طابق كل عملية مع كشف المحفظة: رقم العملية والمبلغ والرقم المرسل.</div>
  @forelse($payments as $p)
    @php($due = max(0, $p->booking->amount_due_now - $p->booking->amount_paid))
    <div @class(['card', 'new' => $p->created_at->gt(now()->subMinutes(15))])>
      <div class="row"><span class="chip c-new">منذ {{ $p->created_at->diffForHumans(null, true) }}</span><span class="grow"></span><b>{{ $p->wallet->name }}</b></div>
      <div class="muted" style="margin-top:8px">رقم العملية</div>
      <div class="ref">{{ $p->transaction_ref }}</div>
      <div class="amt">
        <div><span class="muted">المُدخل</span><b>{{ number_format($p->amount) }}</b></div>
        <div @class(['miss' => $p->amount < $due])><span class="muted">المطلوب</span><b>{{ number_format($due) }}</b></div>
      </div>
      <div class="row muted"><a class="grow" href="{{ route('admin.bookings.show', $p->booking) }}">حجز <b>{{ $p->booking->code }}</b> · {{ $p->booking->guest_name }} ‹</a><span class="ltr">{{ $p->payer_phone }}</span></div>
      <form method="post" action="{{ route('admin.payments.approve', $p) }}" style="margin-top:10px">@csrf
        <div class="row">
          <input name="actual_amount" type="number" inputmode="numeric" min="1" value="{{ $p->amount }}" aria-label="المبلغ الفعلي في الكشف" style="flex:0 0 42%">
          <button class="b-ok">✓ تأكيد</button>
        </div>
        <div class="muted" style="margin-top:4px">عدّل المبلغ إن كان الكشف يختلف عمّا كتبه الزائر.</div>
      </form>
      <details class="more"><summary>✕ رفض الدفعة</summary>
        <form method="post" action="{{ route('admin.payments.reject', $p) }}">@csrf
          <input name="reason" placeholder="سبب الرفض (يصل للزائر)" required maxlength="200">
          <button class="b-bad">رفض وإبلاغ الزائر</button>
        </form>
      </details>
    </div>
  @empty
    <div class="empty"><b>✓</b>لا توجد دفعات بانتظار المراجعة.</div>
  @endforelse
@else
  @forelse($reviewed as $p)
    <div class="card dim">
      <div class="row"><b class="grow">{{ $p->wallet?->name ?? 'نقداً' }} · <span class="ltr">{{ $p->transaction_ref }}</span></b><span @class(['chip', 'c-ok' => $p->status === 'verified', 'c-bad' => $p->status === 'rejected'])>{{ $p->status === 'verified' ? 'مؤكدة' : 'مرفوضة' }}</span></div>
      <div class="muted">{{ number_format($p->amount) }} ريال · حجز {{ $p->booking?->code }} · {{ $p->reviewed_at?->format('H:i') }}@if($p->reviewer) · {{ $p->reviewer->name }}@endif</div>
      @if($p->reject_reason)<div class="note">{{ $p->reject_reason }}</div>@endif
    </div>
  @empty
    <div class="empty">لا شيء اليوم.</div>
  @endforelse
@endif
@endsection
