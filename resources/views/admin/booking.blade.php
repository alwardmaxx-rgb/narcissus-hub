@extends('layouts.admin')
@section('title', $booking->code)
@section('content')
<div class="card">
  <h2>حجز {{ $booking->code }} <span class="badge {{ $booking->status->value }}">{{ $booking->status->label() }}</span></h2>
  <div class="grid">
    <div><span class="muted">المرفق</span><br>{{ $booking->facility->name }} @if($booking->quantity>1)×{{ $booking->quantity }}@endif</div>
    <div><span class="muted">الزائر</span><br>{{ $booking->guest_name }} · {{ $booking->guest_phone }}</div>
    <div><span class="muted">مصدر الحجز</span><br>{{ \App\Models\Booking::SOURCES[$booking->source] ?? $booking->source }}@if($booking->creator) · بواسطة {{ $booking->creator->name }}@endif · {{ $booking->created_at->format('Y-m-d H:i') }}</div>
    <div><span class="muted">الفترة</span><br>{{ $booking->start_date->format('Y-m-d') }} ← {{ $booking->end_date->format('Y-m-d') }} · {{ $booking->guests }} شخص</div>
    <div><span class="muted">المبالغ</span><br>الإجمالي {{ number_format($booking->total) }} · المطلوب الآن {{ number_format($booking->amount_due_now) }} · المدفوع {{ number_format($booking->amount_paid) }}</div>
  </div>
  @if($booking->notes)<p><span class="muted">ملاحظات:</span> {{ $booking->notes }}</p>@endif
</div>

@if(auth()->user()->hasPermission('bookings.manage'))
<div class="card">
  <h3>الإدخال في eZee FrontDesk</h3>
  <p class="muted">انسخ البيانات أعلاه إلى eZee، ثم اكتب رقم الحجز الذي يعطيه eZee ليرتبط الحجزان.</p>
  <form method="post" action="{{ route('admin.bookings.ezee', $booking) }}" class="row">@csrf
    <div><label>رقم حجز eZee</label><input name="ezee_reservation_no" value="{{ $booking->ezee_reservation_no }}" required></div>
    <div style="flex:0"><button>حفظ</button></div>
  </form>
  @if(in_array($booking->status->value, ['pending_payment','under_review','confirmed']) && $booking->remaining() > 0)
  <form method="post" action="{{ route('admin.bookings.cash', $booking) }}" style="margin-top:12px" class="row">@csrf
    <div><label>تسجيل دفعة نقدية في الاستقبال (المتبقي {{ number_format($booking->remaining()) }} ريال)</label><input type="number" name="amount" min="1" max="{{ $booking->remaining() }}" value="{{ $booking->remaining() }}" required></div>
    <div style="flex:0"><button>تسجيل الدفعة</button></div>
  </form>
  @endif
  @if(in_array($booking->status->value, ['pending_payment','under_review','confirmed']))
  <form method="post" action="{{ route('admin.bookings.cancel', $booking) }}" style="margin-top:12px" class="row">@csrf
    <div><label>سبب الإلغاء</label><input name="reason" required></div>
    <div style="flex:0"><button class="danger">إلغاء الحجز</button></div>
  </form>
  @endif
</div>
@endif

<div class="card">
  <h3>الدفعات</h3>
  <table><tr><th>المحفظة</th><th>رقم العملية</th><th>المبلغ</th><th>الحالة</th><th>المراجِع</th></tr>
  @forelse($booking->payments as $p)
    <tr><td>{{ $p->wallet?->name ?? 'نقداً في الاستقبال' }}</td><td>{{ $p->transaction_ref }}</td><td>{{ number_format($p->amount) }}</td>
      <td><span class="badge {{ $p->status }}">{{ ['submitted'=>'بانتظار المراجعة','verified'=>'مؤكدة','rejected'=>'مرفوضة'][$p->status] }}</span> {{ $p->reject_reason }}</td>
      <td>{{ $p->reviewer?->name ?? ($p->method==='api' ? 'آلي' : '—') }}</td></tr>
  @empty <tr><td colspan="5" class="muted">لا توجد دفعات.</td></tr>
  @endforelse
  </table>
</div>

<div class="card">
  <h3>الرسائل المرسلة</h3>
  <table><tr><th>الوقت</th><th>الحدث</th><th>النص</th><th>الحالة</th></tr>
  @foreach($booking->smsMessages ?? [] as $m)
    <tr><td>{{ $m->created_at->format('m-d H:i') }}</td><td>{{ $m->event }}</td><td style="white-space:pre-line">{{ $m->body }}</td><td>{{ $m->status }}</td></tr>
  @endforeach
  </table>
</div>
@endsection
