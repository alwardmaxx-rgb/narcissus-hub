import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';

import '../core/format.dart';
import '../core/models.dart';
import '../core/state.dart';
import '../ui/contact.dart';
import '../ui/widgets.dart';
import 'bookings.dart';
import 'rooms.dart';

class BookingDetailPage extends ConsumerWidget {
  const BookingDetailPage(this.code, {super.key});
  final String code;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final manage = ref.watch(userProvider)?.can('bookings.manage') ?? false;
    return Scaffold(
      appBar: AppBar(title: Text('الحجز $code')),
      body: ResourceList(
        path: '/bookings/$code',
        builder: (context, json) => _content(context, ref, BookingDetail((json['booking'] as Map).cast()), manage),
      ),
    );
  }

  List<Widget> _content(BuildContext context, WidgetRef ref, BookingDetail b, bool manage) {
    Future<void> send(String action, [Json body = const {}]) => act(context, ref, '/bookings/$code/$action', body);
    final canAct = manage && b.live;
    final arrived = b.checkedInAt != null;

    return [
      AppCard(
        child: Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
          Row(crossAxisAlignment: CrossAxisAlignment.start, children: [
            Expanded(child: Text(b.guestName, style: context.text.titleLarge)),
            const SizedBox(width: 8),
            StatusChip(bookingState(b), b.checkedOutAt != null ? context.colors.onSurfaceVariant : bookingTone(context, b)),
          ]),
          const SizedBox(height: 10),
          _Line(Icons.king_bed_rounded, b.place),
          _Line(Icons.calendar_month_rounded, stayText(b)),
          _Line(Icons.group_rounded, people(b.guests)),
          if (b.arrivalTime != null) _Line(Icons.schedule_rounded, 'وقت الوصول المتوقع ${b.arrivalTime}'),
          if (b.checkedInAt != null) _Line(Icons.login_rounded, 'دخل ${relativeDay(b.checkedInAt!.toLocal())} ${clock(b.checkedInAt!)}'),
          if (b.checkedOutAt != null) _Line(Icons.logout_rounded, 'خرج ${relativeDay(b.checkedOutAt!.toLocal())} ${clock(b.checkedOutAt!)}'),
          _Line(Icons.input_rounded, b.precheckin ? 'المصدر: ${b.source}. أكمل بيانات الوصول المسبقة.' : 'المصدر: ${b.source}'),
          if (b.notes?.isNotEmpty ?? false) Padding(padding: const EdgeInsets.only(top: 10), child: NoteBox(b.notes!)),
          const SizedBox(height: 12),
          Row(children: [
            Expanded(
                child: OutlinedButton.icon(
                    onPressed: () => callPhone(context, b.guestPhone), icon: const Icon(Icons.call_rounded, size: 19), label: const Text('اتصال'))),
            const SizedBox(width: 10),
            Expanded(
                child: OutlinedButton.icon(
                    onPressed: () => openWhatsApp(context, b.guestPhone), icon: const Icon(Icons.chat_rounded, size: 19), label: const Text('واتساب'))),
          ]),
          const SizedBox(height: 6),
          Center(child: Ltr(b.guestPhone, style: context.text.bodySmall)),
        ]),
      ),
      if (canAct && b.canConfirm) ...[
        const SizedBox(height: 12),
        ActionButton(
          label: 'تأكيد الحجز',
          icon: Icons.check_rounded,
          color: context.tones.good,
          onPressed: () async {
            final yes = await confirmSheet(context,
                title: 'تأكيد حجز ${b.guestName}',
                body: b.paid < b.dueNow ? 'لم يكتمل المبلغ المطلوب (${money(b.dueNow - b.paid)}). ستصل للزائر رسالة التأكيد.' : 'ستصل للزائر رسالة التأكيد.',
                confirm: 'تأكيد الحجز');
            if (yes) await send('confirm');
          },
        ),
      ],
      if (canAct && b.confirmed) ...[
        const SizedBox(height: 12),
        arrived
            ? ActionButton(
                label: 'تسجيل الخروج',
                icon: Icons.logout_rounded,
                onPressed: () async {
                  final yes = await confirmSheet(context,
                      title: 'تسجيل خروج ${b.guestName}',
                      body: b.remaining > 0 ? 'باقٍ على الضيف ${money(b.remaining)}. تأكد من استلامها قبل الخروج.' : 'الحساب مسدد بالكامل. ستصل مهمة التنظيف للطاقم.',
                      confirm: b.remaining > 0 ? 'تسجيل الخروج رغم المتبقي' : 'تسجيل الخروج');
                  if (yes) await send('checkout');
                })
            : ActionButton(label: 'تسجيل الدخول', icon: Icons.login_rounded, color: context.tones.good, onPressed: () => send('checkin')),
      ],
      const SectionTitle('الحساب'),
      AppCard(
        child: Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
          FigureRow([
            Figure(label: 'الإجمالي', value: number(b.billTotal)),
            Figure(label: 'المدفوع', value: number(b.paid)),
            Figure(label: 'المتبقي', value: number(b.remaining), color: b.remaining > 0 ? context.tones.bad : context.tones.good),
          ]),
          if (b.charges.isNotEmpty) ...[
            const SizedBox(height: 12),
            Text('إضافات على الغرفة', style: context.text.bodySmall),
            for (final c in b.charges)
              Padding(
                  padding: const EdgeInsets.only(top: 6),
                  child: Row(children: [Expanded(child: Text(c.description, style: context.text.bodyMedium)), Text(money(c.amount), style: context.text.titleSmall)])),
          ],
          for (final p in b.payments) ...[const Divider(height: 24), _PaymentLine(p)],
          if (canAct) ...[
            const SizedBox(height: 14),
            Row(children: [
              Expanded(
                child: ActionButton(
                    label: 'دفعة نقدية',
                    outlined: true,
                    icon: Icons.payments_rounded,
                    onPressed: () async {
                      final amount = await askText(context,
                          title: 'دفعة نقدية',
                          hint: 'المبلغ المستلم',
                          numeric: true,
                          initial: b.remaining > 0 ? '${b.remaining}' : '',
                          confirm: 'تسجيل الدفعة');
                      if (amount != null && context.mounted) await send('cash', {'amount': int.parse(amount)});
                    }),
              ),
              const SizedBox(width: 10),
              Expanded(
                child: ActionButton(
                    label: 'إضافة مبلغ',
                    outlined: true,
                    icon: Icons.add_rounded,
                    onPressed: () async {
                      final what = await askText(context,
                          title: 'إضافة على فاتورة الغرفة', hint: 'البيان', confirm: 'التالي', suggestions: const ['غسيل ملابس', 'سرير إضافي', 'مشروبات', 'توصيل المطار']);
                      if (what == null || !context.mounted) return;
                      final amount = await askText(context, title: what, hint: 'المبلغ', numeric: true, confirm: 'إضافة للفاتورة');
                      if (amount != null && context.mounted) await send('charge', {'description': what, 'amount': int.parse(amount)});
                    }),
              ),
            ]),
          ],
        ]),
      ),
      if (b.nightly && (b.rooms.isNotEmpty || b.freeRooms.isNotEmpty)) ...[
        const SectionTitle('الغرف'),
        AppCard(
          child: Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
            if (b.rooms.isEmpty)
              Text(b.quantity > 1 ? 'لم تُحدد الغرف بعد (${b.quantity}).' : 'لم تُحدد الغرفة بعد.', style: context.text.bodyMedium)
            else
              Wrap(spacing: 10, runSpacing: 10, children: [for (final r in b.rooms) KeyTag(number: r.number, caption: 'غرفة')]),
            if (canAct && b.freeRooms.isNotEmpty) ...[
              const SizedBox(height: 12),
              ActionButton(
                label: b.rooms.isEmpty ? 'اختيار الغرفة' : 'تغيير الغرفة',
                outlined: true,
                icon: Icons.key_rounded,
                onPressed: () async {
                  final rooms = await showSheet<List<int>>(context, title: 'اختر حتى ${b.quantity}', builder: (_) => _RoomPicker(b));
                  if (rooms != null && context.mounted) await send('rooms', {'rooms': rooms});
                },
              ),
            ],
          ]),
        ),
      ],
      if (b.confirmed) ...[
        const SectionTitle('نظام eZee'),
        AppCard(
          highlight: b.needsEzee && manage,
          child: Row(children: [
            Expanded(
              child: b.ezee == null
                  ? Text('لم يُسجّل الحجز في eZee بعد.', style: context.text.bodyMedium)
                  : Column(crossAxisAlignment: CrossAxisAlignment.start, children: [Text('رقم الحجز في eZee', style: context.text.bodySmall), Ltr(b.ezee!, style: context.text.titleMedium)]),
            ),
            if (manage)
              TextButton(
                child: Text(b.ezee == null ? 'إدخال الرقم' : 'تعديل'),
                onPressed: () async {
                  final no = await askText(context, title: 'رقم الحجز في eZee', hint: 'الرقم', initial: b.ezee ?? '', confirm: 'حفظ');
                  if (no != null && context.mounted) await send('ezee', {'ezee_reservation_no': latinDigits(no)});
                },
              ),
          ]),
        ),
      ],
      if (canAct && !arrived) ...[
        const SizedBox(height: 18),
        TextButton(
          style: TextButton.styleFrom(foregroundColor: context.tones.bad),
          child: const Text('إلغاء الحجز'),
          onPressed: () async {
            final reason = await askText(context,
                title: 'إلغاء حجز ${b.guestName}',
                note: 'تصل للزائر رسالة بالإلغاء والسبب.',
                hint: 'سبب الإلغاء',
                confirm: 'إلغاء الحجز',
                danger: true,
                suggestions: const ['بطلب الضيف', 'لم يصل الضيف', 'حجز مكرر']);
            if (reason != null && context.mounted) await send('cancel', {'reason': reason});
          },
        ),
      ],
    ];
  }
}

class _Line extends StatelessWidget {
  const _Line(this.icon, this.text);
  final IconData icon;
  final String text;
  @override
  Widget build(BuildContext context) => Padding(
        padding: const EdgeInsets.symmetric(vertical: 4),
        child: Row(crossAxisAlignment: CrossAxisAlignment.start, children: [
          Padding(padding: const EdgeInsets.only(top: 1), child: Icon(icon, size: 20, color: Brand.brass)),
          const SizedBox(width: 10),
          Expanded(child: Text(text, style: context.text.bodyMedium)),
        ]),
      );
}

class _PaymentLine extends StatelessWidget {
  const _PaymentLine(this.p);
  final BookingPayment p;
  @override
  Widget build(BuildContext context) {
    final (label, tone) = switch (p.status) {
      'verified' => ('مؤكدة', context.tones.good),
      'rejected' => ('مرفوضة', context.tones.bad),
      _ => ('قيد المراجعة', context.tones.wait),
    };
    return Row(crossAxisAlignment: CrossAxisAlignment.start, children: [
      Expanded(
        child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
          Text(money(p.amount), style: context.text.titleSmall),
          MetaLine([p.wallet, p.ref, p.reviewer]),
          if (p.rejectReason != null) Text(p.rejectReason!, style: context.text.bodySmall!.copyWith(color: context.tones.bad)),
        ]),
      ),
      StatusChip(label, tone),
    ]);
  }
}

class _RoomPicker extends StatefulWidget {
  const _RoomPicker(this.booking);
  final BookingDetail booking;
  @override
  State<_RoomPicker> createState() => _RoomPickerState();
}

class _RoomPickerState extends State<_RoomPicker> {
  late final _chosen = {for (final r in widget.booking.rooms) r.id};

  void _toggle(int id) => setState(() {
        if (_chosen.remove(id)) return;
        // One room: the new choice replaces the old one.
        if (widget.booking.quantity == 1) _chosen.clear();
        if (_chosen.length < widget.booking.quantity) _chosen.add(id);
      });

  @override
  Widget build(BuildContext context) => Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
        Wrap(spacing: 8, runSpacing: 8, children: [
          for (final r in widget.booking.freeRooms)
            Builder(builder: (context) {
              final (icon, tone) = roomLook(context, r.status ?? 'ready');
              return FilterChip(
                avatar: Icon(icon, color: tone, size: 18),
                label: Ltr(r.number),
                selected: _chosen.contains(r.id),
                showCheckmark: false,
                selectedColor: Brand.brass.withValues(alpha: .35),
                side: BorderSide(color: _chosen.contains(r.id) ? Brand.brass : context.colors.outlineVariant, width: _chosen.contains(r.id) ? 2 : 1),
                onSelected: (_) => _toggle(r.id),
              );
            }),
        ]),
        const SizedBox(height: 18),
        FilledButton(onPressed: () => Navigator.pop(context, _chosen.toList()), child: const Text('حفظ')),
      ]);
}
