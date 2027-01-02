@extends('layouts.admin')
@section('title', 'حجز '.$booking->code)
@section('content')
@php($manage = auth()->user()->hasPermission('bookings.manage'))
@php($status = $booking->status->value)
@php($holding = in_array($status, \App\Enums\BookingStatus::holding()))
<div class="card">
  <div class="card-head">
    <div style="display:flex;align-items:center;gap:14px"><span class="avatar">{{ mb_substr($booking->guest_name, 0, 1) }}</span>
      <div><h2>{{ $booking->guest_name }} <span class="badge dot {{ $status }}">{{ $booking->status->label() }}</span></h2>
      <span class="muted"><a href="tel:{{ $booking->guest_phone }}" dir="ltr">{{ $booking->guest_phone }}</a> · {{ $booking->code }}</span></div></div>
    <div class="acts">
      @if($booking->status->canConfirm() && $manage)
      <form method="post" action="{{ route('admin.bookings.confirm', $booking) }}" onsubmit="return confirm('تأكيد الحجز وإرسال رسالة التأكيد للزائر؟')">@csrf<button class="ok">@icon('check')تأكيد الحجز</button></form>
      @endif
      @if($manage && $status === 'confirmed' && !$booking->checked_in_at && !$booking->checked_out_at)
      <form method="post" action="{{ route('admin.bookings.checkin', $booking) }}">@csrf<button title="يرسل رسالة الترحيب للضيف">@icon('arrive')تسجيل الدخول</button></form>
      @endif
      @if($manage && $status === 'confirmed' && !$booking->checked_out_at)
      <form method="post" action="{{ route('admin.bookings.checkout', $booking) }}">@csrf<button class="secondary" title="يرسل مهمة التنظيف للطاقم">@icon('depart')تسجيل الخروج</button></form>
      @endif
    </div>
  </div>
  @if($booking->status->canConfirm() && $manage)
  <p class="note">@icon('info')<span>@if($booking->amount_paid < $booking->amount_due_now)لم يكتمل المبلغ المطلوب بعد، ويمكنك التأكيد رغم ذلك. @endifعند التأكيد تصل للزائر رسالة التأكيد.</span></p>
  @elseif($manage && $status === 'confirmed' && !$booking->checked_out_at)
  <p class="note">@icon('info')<span>@if(!$booking->checked_in_at)تسجيل الدخول يرسل رسالة الترحيب للضيف. @endifتسجيل الخروج يرسل مهمة تنظيف الغرفة للطاقم.</span></p>
  @endif
  <hr class="sep">
  <dl class="kv">
    <div><dt>المرفق</dt><dd>{{ $booking->facility->name }} @if($booking->quantity>1)×{{ $booking->quantity }}@endif</dd></div>
    <div><dt>الفترة</dt><dd><bdi dir="ltr">{{ $booking->start_date->format('Y-m-d') }}</bdi>@if(!$booking->start_date->eq($booking->end_date)) إلى <bdi dir="ltr">{{ $booking->end_date->format('Y-m-d') }}</bdi>@endif · {{ $booking->guests }} شخص</dd></div>
    <div><dt>مصدر الحجز</dt><dd>{{ \App\Models\Booking::SOURCES[$booking->source] ?? $booking->source }}@if($booking->creator) · بواسطة {{ $booking->creator->name }}@endif <span class="muted small"><bdi dir="ltr">{{ $booking->created_at->format('Y-m-d H:i') }}</bdi></span></dd></div>
    @if($booking->notes)<div><dt>ملاحظات</dt><dd>{{ $booking->notes }}</dd></div>@endif
  </dl>
</div>

<div class="kpis">
  <div class="kpi"><span>الإجمالي</span><b>{{ number_format($booking->total) }}</b>@if($booking->discount)<span class="small"><s>{{ number_format($booking->total + $booking->discount) }}</s> خصم {{ $booking->coupon?->percent }}% ({{ $booking->coupon?->code }})</span>@endif</div>
  <div class="kpi"><span>المطلوب الآن</span><b>{{ number_format($booking->amount_due_now) }}</b></div>
  <div class="kpi"><span>المدفوع</span><b class="ok-text">{{ number_format($booking->amount_paid) }}</b></div>
  @if($booking->charges->isNotEmpty())<div class="kpi"><span>الفاتورة مع الإضافات</span><b>{{ number_format($booking->billTotal()) }}</b></div>@endif
  <div class="kpi"><span>المتبقي</span><b @class(['bad' => $booking->remaining() > 0])>{{ number_format($booking->remaining()) }}</b></div>
</div>

<div class="cols wide-first">
<div class="stackv">
  <div class="card">
    <h3>@icon('key')الإقامة</h3>
    <dl class="kv">
      <div><dt>تسجيل الدخول</dt><dd>{{ $booking->checked_in_at ? $booking->checked_in_at->format('Y-m-d H:i') : 'لم يسجّل بعد' }}</dd></div>
      <div><dt>تسجيل الخروج</dt><dd>{{ $booking->checked_out_at ? $booking->checked_out_at->format('Y-m-d H:i') : '—' }}</dd></div>
      <div><dt>الدخول المسبق من جوال الضيف</dt><dd>
        @if($booking->precheckin_at)<bdi dir="ltr">{{ $booking->precheckin_at->format('Y-m-d H:i') }}</bdi><br>{{ \App\Http\Controllers\GuestController::ID_TYPES[$booking->id_type] ?? $booking->id_type }} <span dir="ltr">{{ $booking->id_number }}</span>
          @if($booking->arrival_time)<br>يصل تقريباً: {{ $booking->arrival_time }}@endif
          @if($booking->id_file && $manage)<br><a href="{{ route('admin.bookings.id', $booking) }}" target="_blank">عرض صورة الهوية</a> <span class="muted small">(تُحذف تلقائياً بعد {{ \App\Models\Setting::get('id_keep_days') }} يوماً من المغادرة)</span>@endif
        @else لم يسجّل بعد @endif</dd></div>
      <div><dt>صفحة الضيف</dt><dd><a href="{{ $booking->guestUrl() }}" target="_blank">صفحة الخدمات</a> · <a href="{{ $booking->guestUrl('precheckin') }}" target="_blank">الدخول المسبق</a></dd></div>
      <div><dt>التقييم</dt><dd>@if($booking->review)<span class="stars">{{ str_repeat('★', $booking->review->rating) }}<i>{{ str_repeat('★', 5 - $booking->review->rating) }}</i></span> {{ $booking->review->comment }}@else لم يقيّم بعد @endif</dd></div>
    </dl>
  </div>

  <div class="card">
    <h3>@icon('receipt')إضافات على فاتورة الغرفة</h3>
    @if($booking->charges->isEmpty())<p class="muted">لا توجد إضافات. طلبات خدمة الغرف تُضاف هنا تلقائياً عند التوصيل.</p>@else
    <div class="table"><table><tr><th>البند</th><th>المبلغ</th><th>بواسطة</th><th>الوقت</th></tr>
      @foreach($booking->charges as $c)<tr><td>{{ $c->description }}</td><td>{{ number_format($c->amount) }}</td><td>{{ $c->user?->name ?? '—' }}</td><td><bdi dir="ltr">{{ $c->created_at->format('m-d H:i') }}</bdi></td></tr>@endforeach
    </table></div>@endif
    @if($manage && $status === 'confirmed')
    <form method="post" action="{{ route('admin.bookings.charge', $booking) }}" class="row" style="margin-top:12px">@csrf
      <div class="w2"><label>بند إضافي (ميني بار، غسيل...)</label><input name="description" required maxlength="150"></div>
      <div><label>المبلغ</label><input type="number" name="amount" min="1" required></div>
      <div class="fit"><button class="secondary">@icon('plus')إضافة للفاتورة</button></div>
    </form>
    @endif
  </div>

  <div class="card">
    <h3>@icon('money')الدفعات</h3>
    @if($booking->payments->isEmpty())<p class="muted">لا توجد دفعات.</p>@else
    <div class="table"><table><tr><th>المحفظة</th><th>رقم العملية</th><th>المبلغ</th><th>الحالة</th><th>المراجِع</th></tr>
    @foreach($booking->payments as $p)
      <tr><td>{{ $p->wallet?->name ?? 'نقداً في الاستقبال' }}</td><td>{{ $p->transaction_ref }}</td><td>{{ number_format($p->amount) }}</td>
        <td><span class="badge {{ $p->status }}">{{ ['submitted'=>'بانتظار المراجعة','verified'=>'مؤكدة','rejected'=>'مرفوضة'][$p->status] }}</span> {{ $p->reject_reason }}</td>
        <td>{{ $p->reviewer?->name ?? ($p->method==='api' ? 'آلي' : '—') }}</td></tr>
    @endforeach
    </table></div>@endif
    @if($manage && $holding && $booking->remaining() > 0)
    <form method="post" action="{{ route('admin.bookings.cash', $booking) }}" style="margin-top:12px" class="row">@csrf
      <div><label>تسجيل دفعة نقدية في الاستقبال (المتبقي {{ number_format($booking->remaining()) }} ريال)</label><input type="number" name="amount" min="1" max="{{ $booking->remaining() }}" value="{{ $booking->remaining() }}" required></div>
      <div class="fit"><button>تسجيل الدفعة</button></div>
    </form>
    @endif
  </div>

  <div class="card">
    <h3>@icon('sms')الرسائل المرسلة</h3>
    @if(blank($booking->smsMessages))<p class="muted">لم تُرسل رسائل لهذا الحجز.</p>@else
    <div class="table"><table><tr><th>الوقت</th><th>الرسالة</th><th>الحالة</th></tr>
    @foreach($booking->smsMessages as $m)
      <tr><td class="nowrap"><bdi dir="ltr">{{ $m->created_at->format('m-d H:i') }}</bdi></td><td class="full"><span class="strong">{{ \App\Services\Sms\Templates::ALL[$m->event][0] ?? $m->event }}</span><span class="sub" style="white-space:pre-line">{{ $m->body }}</span></td><td>@include('admin.partials.sms-status')</td></tr>
    @endforeach
    </table></div>@endif
  </div>
</div>

<div class="stackv">
  <div class="card">
    <h3>@icon('rooms')الغرف والتجهيز</h3>
    @if($booking->facility->rooms()->exists())
      @php($free = app(\App\Services\HousekeepingService::class)->freeRooms($booking))
      <p class="muted">الغرف المحجوزة لهذا الضيف:</p>
      <p>@forelse($booking->rooms as $r)<span class="badge {{ $r->status }}">{{ $r->number }} · {{ \App\Models\Room::STATUSES[$r->status] }}</span> @empty<span class="muted">لم تُحدد بعد (تُحدد تلقائياً عند التأكيد)</span>@endforelse</p>
      @if($manage && $holding && !$booking->checked_out_at)
      <form method="post" action="{{ route('admin.bookings.rooms', $booking) }}">@csrf
        <label>تغيير الغرف (حتى {{ $booking->quantity }})</label>
        <select name="rooms[]" multiple size="4">@foreach($booking->rooms->merge($free)->unique('id')->sortBy('number') as $r)<option value="{{ $r->id }}" @selected($booking->rooms->contains($r))>{{ $r->number }} ({{ \App\Models\Room::STATUSES[$r->status] }})</option>@endforeach</select>
        <button class="secondary" style="margin-top:10px">حفظ الغرف</button>
      </form>
      @endif
    @else
      <p class="muted">هذا المرفق بلا أرقام غرف، تصل للطاقم مهمة تجهيز عامة. أضف الأرقام من صفحة «الغرف».</p>
    @endif
    @if($booking->tasks->isNotEmpty())
    <h4>مهام الطاقم</h4>
    @foreach($booking->tasks as $t)<div style="padding:7px 0;border-top:1px solid var(--line-2)"><span class="strong">{{ $t->title }}</span><span class="muted small" style="display:block"><bdi dir="ltr">{{ $t->due_date->format('m-d') }}</bdi> · {{ \App\Models\StaffTask::STATUSES[$t->status] }} · {{ $t->doneBy?->name ?? $t->assignee?->name ?? 'لم تُسند' }}</span></div>@endforeach
    @endif
  </div>

  @if($manage)
  <div class="card">
    <h3>@icon('hotel')الإدخال في eZee FrontDesk</h3>
    <p class="muted small">انسخ بيانات الحجز إلى eZee، ثم اكتب رقم الحجز الذي يعطيه eZee ليرتبط الحجزان.</p>
    <form method="post" action="{{ route('admin.bookings.ezee', $booking) }}" class="row">@csrf
      <div><label>رقم حجز eZee</label><input name="ezee_reservation_no" value="{{ $booking->ezee_reservation_no }}" required></div>
      <div class="fit"><button class="secondary">حفظ</button></div>
    </form>
  </div>
  @if($holding)
  <div class="card">
    <h3>@icon('ban')إلغاء الحجز</h3>
    <form method="post" action="{{ route('admin.bookings.cancel', $booking) }}" class="row">@csrf
      <div><label>سبب الإلغاء</label><input name="reason" required></div>
      <div class="fit"><button class="danger">إلغاء الحجز</button></div>
    </form>
  </div>
  @endif
  @endif
</div>
</div>
@endsection
