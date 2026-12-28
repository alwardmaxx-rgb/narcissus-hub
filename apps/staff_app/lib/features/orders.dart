import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';

import '../core/format.dart';
import '../core/models.dart';
import '../ui/contact.dart';
import '../ui/widgets.dart';

class OrdersPage extends StatefulWidget {
  const OrdersPage({super.key});
  @override
  State<OrdersPage> createState() => _OrdersPageState();
}

class _OrdersPageState extends State<OrdersPage> {
  String _show = 'open';

  @override
  Widget build(BuildContext context) => Scaffold(
        appBar: AppBar(title: const Text('طلبات المطعم')),
        body: Column(children: [
          const SizedBox(height: 10),
          FilterTabs(value: _show, options: const {'open': 'المفتوحة', 'today': 'كل طلبات اليوم', 'all': 'الكل'}, onChanged: (v) => setState(() => _show = v)),
          Expanded(
            child: ResourceList(
              key: ValueKey(_show),
              path: '/orders?show=$_show',
              builder: (context, json) {
                final orders = parseList(json, 'orders', FoodOrder.new);
                return [
                  Padding(
                    padding: const EdgeInsets.only(bottom: 12),
                    child: Text('المُسلّم اليوم: ${money(json['today_total'] as int)}', style: context.text.bodySmall),
                  ),
                  if (orders.isEmpty)
                    EmptyState(
                        icon: Icons.restaurant_rounded,
                        title: _show == 'open' ? 'لا توجد طلبات مفتوحة' : 'لا توجد طلبات',
                        hint: _show == 'open' ? 'سيرن الجوال عند وصول طلب جديد.' : null),
                  ...spaced([for (final o in orders) _OrderCard(o, key: ValueKey(o.code))]),
                ];
              },
            ),
          ),
        ]),
      );
}

class _OrderCard extends ConsumerWidget {
  const _OrderCard(this.o, {super.key});
  final FoodOrder o;

  static const _actions = {
    'preparing': ('استلام وبدء التحضير', Icons.soup_kitchen_rounded),
    'on_the_way': ('خرج للتوصيل', Icons.directions_walk_rounded),
    'delivered': ('تم التسليم', Icons.check_rounded),
  };

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final tone = switch (o.status) {
      'new' => context.tones.wait,
      'preparing' => context.tones.work,
      'on_the_way' => context.tones.way,
      'delivered' => context.tones.good,
      _ => context.tones.bad,
    };
    Future<void> move(String status, [String? reason]) => act(context, ref, '/orders/${o.code}', {'status': status, 'reason': ?reason});
    final forward = o.next.where(_actions.containsKey).toList();

    return AppCard(
      highlight: o.status == 'new',
      dim: !o.open,
      child: Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
        Row(crossAxisAlignment: CrossAxisAlignment.start, children: [
          KeyTag(
              number: o.location,
              caption: switch (o.locationType) { 'room' => 'غرفة', 'table' => 'طاولة', _ => 'استلام' },
              icon: Icons.shopping_bag_rounded),
          const SizedBox(width: 12),
          Expanded(
            child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
              Text(o.guestName, style: context.text.titleMedium),
              MetaLine([o.code, if (o.at != null) ago(o.at!), o.handler]),
            ]),
          ),
          StatusChip(o.statusLabel, tone),
        ]),
        if (o.step > 0) ...[
          const SizedBox(height: 12),
          Semantics(
            label: 'الخطوة ${o.step} من 4',
            child: Row(children: [
              for (var i = 1; i <= 4; i++) ...[
                if (i > 1) const SizedBox(width: 5),
                Expanded(
                    child: AnimatedContainer(
                        duration: const Duration(milliseconds: 250),
                        height: 5,
                        decoration: BoxDecoration(color: i <= o.step ? tone : context.colors.surfaceContainerHighest, borderRadius: BorderRadius.circular(5)))),
              ],
            ]),
          ),
        ],
        const SizedBox(height: 12),
        ItemLines(o.items),
        if (o.notes != null) Padding(padding: const EdgeInsets.only(top: 8), child: NoteBox(o.notes!)),
        if (o.cancelReason != null) Padding(padding: const EdgeInsets.only(top: 8), child: NoteBox('سبب الإلغاء: ${o.cancelReason}', icon: Icons.block_rounded)),
        const SizedBox(height: 10),
        Row(children: [
          Expanded(child: Text(money(o.total), style: context.text.titleMedium)),
          if (o.guestPhone != null) CallButton(o.guestPhone!),
        ]),
        if (o.open) ...[
          const SizedBox(height: 10),
          Row(children: [
            for (final (i, status) in forward.indexed) ...[
              if (i > 0) const SizedBox(width: 10),
              Expanded(
                child: ActionButton(
                  label: _actions[status]!.$1,
                  icon: _actions[status]!.$2,
                  outlined: i > 0,
                  color: status == 'delivered' && i == 0 ? context.tones.good : null,
                  onPressed: () => move(status),
                ),
              ),
            ],
          ]),
          if (o.next.contains('cancelled'))
            TextButton(
              style: TextButton.styleFrom(foregroundColor: context.tones.bad),
              onPressed: () async {
                final reason = await askText(context,
                    title: 'إلغاء الطلب ${o.code}',
                    hint: 'سبب الإلغاء (يظهر للضيف)',
                    confirm: 'إلغاء الطلب',
                    danger: true,
                    suggestions: const ['الصنف نفد', 'طلب مكرر', 'ألغاه الضيف', 'المطعم مغلق']);
                if (reason != null && context.mounted) await move('cancelled', reason);
              },
              child: const Text('إلغاء الطلب'),
            ),
        ],
      ]),
    );
  }
}
