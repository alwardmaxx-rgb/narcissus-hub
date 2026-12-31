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
    <div><span class="muted">المبالغ</span><br>@if($booking->discount)<s class="muted">{{ number_format($booking->total + $booking->discount) }}</s> خصم {{ $booking->coupon?->percent }}% ({{ $booking->coupon?->code }}) · @endifالإجمالي {{ number_format($booking->total) }} · المطلوب الآن {{ number_format($booking->amount_due_now) }} · المدفوع {{ number_format($booking->amount_paid) }}@if($booking->charges->isNotEmpty())<br><b>فاتورة الغرفة مع الإضافات: {{ number_format($booking->billTotal()) }}</b> · المتبقي {{ number_format($booking->remaining()) }}@endif</div>
  </div>
  @if($booking->status->canConfirm() && auth()->user()->hasPermission('bookings.manage'))
  <form method="post" action="{{ route('admin.bookings.confirm', $booking) }}" style="margin-top:12px" onsubmit="return confirm('تأكيد الحجز وإرسال رسالة التأكيد للزائر؟')">@csrf
    <button>✓ تأكيد الحجز</button>
    <span class="muted">@if($booking->amount_paid < $booking->amount_due_now)لم يكتمل المبلغ المطلوب بعد، ويمكنك التأكيد رغم ذلك. @endifتصل للزائر رسالة التأكيد.</span>
  </form>
  @endif
  @if($booking->notes)<p><span class="muted">ملاحظات:</span> {{ $booking->notes }}</p>@endif
</div>

<div class="card">
  <h3 style="margin-top:0">الإقامة</h3>
  <div class="grid">
    <div><span class="muted">تسجيل الدخول</span><br>
      @if($booking->checked_in_at) ✓ {{ $booking->checked_in_at->format('Y-m-d H:i') }}
      @elseif(auth()->user()->hasPermission('bookings.manage') && $booking->status->value === 'confirmed' && !$booking->checked_out_at)
        <form method="post" action="{{ route('admin.bookings.checkin', $booking) }}">@csrf<button>تسجيل دخول الضيف (يرسل رسالة الترحيب)</button></form>
      @else — @endif</div>
    <div><span class="muted">الدخول المسبق (من جوال الضيف)</span><br>
      @if($booking->precheckin_at) ✓ {{ $booking->precheckin_at->format('Y-m-d H:i') }} · {{ \App\Http\Controllers\GuestController::ID_TYPES[$booking->id_type] ?? $booking->id_type }} <span dir="ltr">{{ $booking->id_number }}</span>
        @if($booking->arrival_time)<br>يصل تقريباً: {{ $booking->arrival_time }}@endif
        @if($booking->id_file && auth()->user()->hasPermission('bookings.manage'))<br><a href="{{ route('admin.bookings.id', $booking) }}" target="_blank">عرض صورة الهوية</a> <span class="muted">(تُحذف تلقائياً بعد {{ \App\Models\Setting::get('id_keep_days') }} يوماً من المغادرة)</span>@endif
      @else <span class="muted">لم يسجّل بعد</span>@endif</div>
    <div><span class="muted">صفحة الضيف</span><br><a href="{{ $booking->guestUrl() }}" target="_blank">فتح صفحة الخدمات</a> · <a href="{{ $booking->guestUrl('precheckin') }}" target="_blank">الدخول المسبق</a></div>
    <div><span class="muted">التقييم</span><br>@if($booking->review){{ str_repeat('★', $booking->review->rating) }}{{ str_repeat('☆', 5 - $booking->review->rating) }} {{ $booking->review->comment }}@else<span class="muted">لم يقيّم بعد</span>@endif</div>
  </div>
  <h4>إضافات على فاتورة الغرفة</h4>
  <table><tr><th>البند</th><th>المبلغ</th><th>بواسطة</th><th>الوقت</th></tr>
    @forelse($booking->charges as $c)<tr><td>{{ $c->description }}</td><td>{{ number_format($c->amount) }}</td><td>{{ $c->user?->name ?? '—' }}</td><td>{{ $c->created_at->format('m-d H:i') }}</td></tr>
    @empty<tr><td colspan="4" class="muted">لا توجد إضافات. طلبات خدمة الغرف تُضاف هنا تلقائياً عند التوصيل.</td></tr>@endforelse
  </table>
  @if(auth()->user()->hasPermission('bookings.manage') && $booking->status->value === 'confirmed')
  <form method="post" action="{{ route('admin.bookings.charge', $booking) }}" class="row" style="margin-top:10px">@csrf
    <div><label>بند إضافي (ميني بار، غسيل...)</label><input name="description" required maxlength="150"></div>
    <div><label>المبلغ</label><input type="number" name="amount" min="1" required></div>
    <div style="flex:0"><button class="secondary">إضافة للفاتورة</button></div>
  </form>
  @endif
</div>

<div class="card">
  <h3 style="margin-top:0">الغرف والتجهيز</h3>
  @php($free = $booking->facility->rooms()->exists() ? app(\App\Services\HousekeepingService::class)->freeRooms($booking) : collect())
  @if($booking->facility->rooms()->exists())
    <p>الغرف المحجوزة لهذا الضيف:
      @forelse($booking->rooms as $r)<span class="badge confirmed">{{ $r->number }} · {{ \App\Models\Room::STATUSES[$r->status] }}</span> @empty<span class="muted">لم تُحدد بعد (تُحدد تلقائياً عند التأكيد)</span>@endforelse
    </p>
    @if(auth()->user()->hasPermission('bookings.manage') && in_array($booking->status->value, \App\Enums\BookingStatus::holding()) && !$booking->checked_out_at)
    <form method="post" action="{{ route('admin.bookings.rooms', $booking) }}" class="row">@csrf
      <div><label>تغيير الغرف (حتى {{ $booking->quantity }})</label>
        <select name="rooms[]" multiple size="4">@foreach($booking->rooms->merge($free)->unique('id')->sortBy('number') as $r)<option value="{{ $r->id }}" @selected($booking->rooms->contains($r))>{{ $r->number }} ({{ \App\Models\Room::STATUSES[$r->status] }})</option>@endforeach</select></div>
      <div style="flex:0"><button class="secondary">حفظ الغرف</button></div>
    </form>
    @endif
  @else
    <p class="muted">هذا المرفق بلا أرقام غرف، تصل للطاقم مهمة تجهيز عامة. أضف الأرقام من صفحة «الغرف».</p>
  @endif
  @if($booking->tasks->isNotEmpty())
  <table style="margin-top:10px"><tr><th>المهمة</th><th>اليوم</th><th>الحالة</th><th>المنفّذ</th></tr>
    @foreach($booking->tasks as $t)<tr><td>{{ $t->title }}</td><td>{{ $t->due_date->format('m-d') }}</td><td>{{ \App\Models\StaffTask::STATUSES[$t->status] }}</td><td>{{ $t->doneBy?->name ?? $t->assignee?->name ?? '—' }}</td></tr>@endforeach
  </table>
  @endif
  @if(auth()->user()->hasPermission('bookings.manage') && $booking->status->value === 'confirmed' && !$booking->checked_out_at)
  <form method="post" action="{{ route('admin.bookings.checkout', $booking) }}" style="margin-top:10px">@csrf<button class="secondary">تسجيل خروج الضيف الآن (يرسل مهمة التنظيف)</button></form>
  @elseif($booking->checked_out_at)
  <p class="muted">خرج الضيف {{ $booking->checked_out_at->format('Y-m-d H:i') }}.</p>
  @endif
</div>

@if(auth()->user()->hasPermission('bookings.manage'))
<div class="card">
  <h3>الإدخال في eZee FrontDesk</h3>
  <p class="muted">انسخ البيانات أعلاه إلى eZee، ثم اكتب رقم الحجز الذي يعطيه eZee ليرتبط الحجزان.</p>
  <form method="post" action="{{ route('admin.bookings.ezee', $booking) }}" class="row">@csrf
    <div><label>رقم حجز eZee</label><input name="ezee_reservation_no" value="{{ $booking->ezee_reservation_no }}" required></div>
    <div style="flex:0"><button>حفظ</button></div>
  </form>
  @if(in_array($booking->status->value, \App\Enums\BookingStatus::holding()) && $booking->remaining() > 0)
  <form method="post" action="{{ route('admin.bookings.cash', $booking) }}" style="margin-top:12px" class="row">@csrf
    <div><label>تسجيل دفعة نقدية في الاستقبال (المتبقي {{ number_format($booking->remaining()) }} ريال)</label><input type="number" name="amount" min="1" max="{{ $booking->remaining() }}" value="{{ $booking->remaining() }}" required></div>
    <div style="flex:0"><button>تسجيل الدفعة</button></div>
  </form>
  @endif
  @if(in_array($booking->status->value, \App\Enums\BookingStatus::holding()))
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
