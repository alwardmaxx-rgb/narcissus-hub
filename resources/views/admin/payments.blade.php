@extends('layouts.admin')
@section('title', 'مراجعة الدفع')
@section('content')
<p class="muted">طابق كل عملية مع كشف المحفظة: رقم العملية والمبلغ والرقم المرسل. @if(\App\Models\Setting::autoConfirm())عند التأكيد يُؤكَّد الحجز وتصل الزائرَ رسالة.@else بعد تأكيد الدفعة ينتقل الحجز إلى «بانتظار التأكيد» حتى يؤكده الاستقبال أو الإدارة من صفحة الحجوزات.@endif</p>
<table>
  <tr><th>الوقت</th><th>الحجز</th><th>المحفظة</th><th>رقم العملية</th><th>المبلغ المُدخل</th><th>المطلوب</th><th>الإجراء</th></tr>
  @forelse($payments as $p)
  <tr>
    <td>{{ $p->created_at->format('m-d H:i') }}</td>
    <td><a href="{{ route('admin.bookings.show', $p->booking) }}">{{ $p->booking->code }}</a><br><span class="muted">{{ $p->booking->guest_name }}</span></td>
    <td>{{ $p->wallet->name }}<br><span class="muted">{{ $p->payer_phone }}</span></td>
    <td><strong>{{ $p->transaction_ref }}</strong></td>
    <td>{{ number_format($p->amount) }}</td>
    <td>{{ number_format(max(0, $p->booking->amount_due_now - $p->booking->amount_paid)) }}</td>
    <td>
      <form method="post" action="{{ route('admin.payments.approve', $p) }}" class="row">@csrf
        <div><input name="actual_amount" type="number" placeholder="المبلغ الفعلي في الكشف" value="{{ $p->amount }}"></div>
        <div style="flex:0"><button>تأكيد</button></div>
      </form>
      <form method="post" action="{{ route('admin.payments.reject', $p) }}" class="row" style="margin-top:6px">@csrf
        <div><input name="reason" placeholder="سبب الرفض" required></div>
        <div style="flex:0"><button class="danger">رفض</button></div>
      </form>
    </td>
  </tr>
  @empty <tr><td colspan="7" class="muted">لا توجد دفعات بانتظار المراجعة.</td></tr>
  @endforelse
</table>
@endsection
