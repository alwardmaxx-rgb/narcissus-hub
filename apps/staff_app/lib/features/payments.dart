import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';

import '../core/format.dart';
import '../core/models.dart';
import '../ui/widgets.dart';
import 'bookings.dart';

class PaymentsPage extends StatefulWidget {
  const PaymentsPage({super.key});
  @override
  State<PaymentsPage> createState() => _PaymentsPageState();
}

class _PaymentsPageState extends State<PaymentsPage> {
  String _show = 'pending';

  @override
  Widget build(BuildContext context) => Scaffold(
        appBar: AppBar(title: const Text('مراجعة الدفع')),
        body: Column(children: [
          const SizedBox(height: 10),
          FilterTabs(
              value: _show,
              options: const {'pending': 'بانتظار المراجعة', 'verified': 'المؤكدة اليوم', 'rejected': 'المرفوضة اليوم'},
              onChanged: (v) => setState(() => _show = v)),
          Expanded(
            child: ResourceList(
              key: ValueKey(_show),
              path: '/payments?show=$_show',
              builder: (context, json) {
                final payments = parseList(json, 'payments', PaymentReview.new);
                if (payments.isEmpty) {
                  return [
                    _show == 'pending'
                        ? const EmptyState(icon: Icons.task_alt_rounded, title: 'لا توجد دفعات بانتظار المراجعة', hint: 'سيرن الجوال عند وصول دفعة جديدة.')
                        : const EmptyState(icon: Icons.receipt_long_rounded, title: 'لا شيء اليوم'),
                  ];
                }
                return spaced([for (final p in payments) _show == 'pending' ? _Pending(p, key: ValueKey(p.id)) : _Reviewed(p, key: ValueKey(p.id))]);
              },
            ),
          ),
        ]),
      );
}

class _Pending extends ConsumerWidget {
  const _Pending(this.p, {super.key});
  final PaymentReview p;

  Future<void> _approve(BuildContext context, WidgetRef ref) async {
    final amount = await askText(context,
        title: 'المبلغ في كشف ${p.wallet}',
        note: 'طابق رقم العملية ${p.ref} مع الكشف. عدّل المبلغ إن كان الكشف يختلف عمّا كتبه الزائر.',
        hint: 'المبلغ الواصل فعلاً',
        initial: '${p.amount}',
        numeric: true,
        confirm: 'تأكيد الدفعة');
    if (amount != null && context.mounted) {
      await act(context, ref, '/payments/${p.id}/approve', {'actual_amount': int.parse(amount)});
    }
  }

  Future<void> _reject(BuildContext context, WidgetRef ref) async {
    final reason = await askText(context,
        title: 'رفض الدفعة',
        hint: 'السبب (يصل للزائر)',
        confirm: 'رفض وإبلاغ الزائر',
        danger: true,
        suggestions: const ['رقم العملية غير موجود في الكشف', 'المبلغ غير مطابق', 'العملية لم تكتمل']);
    if (reason != null && context.mounted) await act(context, ref, '/payments/${p.id}/reject', {'reason': reason});
  }

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final short = p.amount < p.due;
    return AppCard(
      highlight: true,
      child: Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
        Row(children: [
          Expanded(child: Text(p.wallet, style: context.text.titleLarge)),
          if (p.at != null) StatusChip(ago(p.at!), context.tones.wait, icon: Icons.schedule_rounded),
        ]),
        const SizedBox(height: 10),
        Material(
          color: context.colors.surfaceContainerHighest,
          borderRadius: BorderRadius.circular(12),
          child: InkWell(
            borderRadius: BorderRadius.circular(12),
            onTap: () {
              Clipboard.setData(ClipboardData(text: p.ref));
              showMessage(context, 'نُسخ رقم العملية.');
            },
            child: Padding(
              padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 10),
              child: Row(children: [
                Expanded(
                  child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                    Text('رقم العملية', style: context.text.bodySmall),
                    FittedBox(child: Ltr(p.ref, style: context.text.titleLarge!.copyWith(letterSpacing: 1.2))),
                  ]),
                ),
                const SizedBox(width: 10),
                Icon(Icons.copy_rounded, size: 20, color: context.colors.onSurfaceVariant, semanticLabel: 'نسخ'),
              ]),
            ),
          ),
        ),
        const SizedBox(height: 8),
        FigureRow([
          Figure(label: 'كتبه الزائر', value: number(p.amount), color: short ? context.tones.bad : null),
          Figure(label: 'المطلوب', value: number(p.due)),
        ]),
        if (short)
          Padding(
              padding: const EdgeInsets.only(top: 8),
              child: Text('ناقص ${money(p.due - p.amount)} عن المطلوب.', style: context.text.bodySmall!.copyWith(color: context.tones.bad, fontWeight: FontWeight.w700))),
        const SizedBox(height: 4),
        InkWell(
          onTap: () => openBooking(context, p.booking),
          child: Padding(
            padding: const EdgeInsets.symmetric(vertical: 10),
            child: Row(children: [
              Expanded(child: MetaLine([p.guestName, p.facility, p.booking])),
              const Icon(Icons.chevron_right_rounded),
            ]),
          ),
        ),
        if (p.payerPhone?.isNotEmpty ?? false)
          Padding(
            padding: const EdgeInsets.only(bottom: 10),
            child: Wrap(crossAxisAlignment: WrapCrossAlignment.center, children: [Text('حوّل من: ', style: context.text.bodySmall), Ltr(p.payerPhone!, style: context.text.titleSmall)]),
          ),
        Row(children: [
          Expanded(flex: 2, child: ActionButton(label: 'تأكيد', icon: Icons.check_rounded, color: context.tones.good, onPressed: () => _approve(context, ref))),
          const SizedBox(width: 10),
          Expanded(child: ActionButton(label: 'رفض', outlined: true, color: context.tones.bad, onPressed: () => _reject(context, ref))),
        ]),
      ]),
    );
  }
}

class _Reviewed extends StatelessWidget {
  const _Reviewed(this.p, {super.key});
  final PaymentReview p;

  @override
  Widget build(BuildContext context) {
    final ok = p.status == 'verified';
    return AppCard(
      onTap: () => openBooking(context, p.booking),
      child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
        Row(children: [
          Expanded(child: Text(money(p.amount), style: context.text.titleMedium)),
          StatusChip(ok ? 'مؤكدة' : 'مرفوضة', ok ? context.tones.good : context.tones.bad),
        ]),
        MetaLine([p.wallet, p.guestName, p.booking]),
        MetaLine([if (p.reviewedAt != null) clock(p.reviewedAt!), p.reviewer]),
        if (p.rejectReason != null) Padding(padding: const EdgeInsets.only(top: 8), child: NoteBox(p.rejectReason!)),
      ]),
    );
  }
}
