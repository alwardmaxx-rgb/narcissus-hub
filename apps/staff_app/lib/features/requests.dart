import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';

import '../core/format.dart';
import '../core/models.dart';
import '../ui/widgets.dart';

class RequestsPage extends StatefulWidget {
  const RequestsPage({super.key});
  @override
  State<RequestsPage> createState() => _RequestsPageState();
}

class _RequestsPageState extends State<RequestsPage> {
  String _show = 'open';

  @override
  Widget build(BuildContext context) => Scaffold(
        appBar: AppBar(title: const Text('طلبات الغرف')),
        body: Column(children: [
          const SizedBox(height: 10),
          FilterTabs(value: _show, options: const {'open': 'المفتوحة', 'done': 'المنتهية (آخر يومين)'}, onChanged: (v) => setState(() => _show = v)),
          Expanded(
            child: ResourceList(
              key: ValueKey(_show),
              path: '/requests?show=$_show',
              builder: (context, json) {
                final requests = parseList(json, 'requests', RoomRequest.new);
                if (requests.isEmpty) {
                  return [
                    EmptyState(
                        icon: Icons.room_service_rounded,
                        title: _show == 'open' ? 'لا توجد طلبات مفتوحة' : 'لا توجد طلبات منتهية',
                        hint: _show == 'open' ? 'سيرن الجوال عندما يطلب ضيف من غرفته.' : null)
                  ];
                }
                return spaced([for (final r in requests) _RequestCard(r, key: ValueKey(r.id))]);
              },
            ),
          ),
        ]),
      );
}

class _RequestCard extends ConsumerWidget {
  const _RequestCard(this.r, {super.key});
  final RoomRequest r;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final tone = switch (r.status) {
      'new' => context.tones.wait,
      'in_progress' => context.tones.work,
      'delivered' => context.tones.good,
      _ => context.tones.bad,
    };
    Future<void> send(String status, [String? note]) => act(context, ref, '/requests/${r.id}', {'status': status, 'staff_note': ?note});

    Future<void> refuse() async {
      final note = await askText(context,
          title: r.deskOnly ? 'غير متاح' : 'تعذّر التنفيذ',
          hint: r.deskOnly ? 'السبب (يصل للضيف)' : 'السبب',
          confirm: r.deskOnly ? 'إبلاغ الضيف' : 'تسجيل التعذّر',
          danger: true,
          suggestions: r.deskOnly ? const ['الغرفة محجوزة لضيف آخر', 'لا يوجد توفر'] : const ['غير متوفر الآن', 'الضيف ليس في الغرفة', 'يحتاج فني صيانة']);
      if (note != null && context.mounted) await send('rejected', note);
    }

    return AppCard(
      highlight: r.status == 'new',
      dim: !r.open,
      child: Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
        Row(crossAxisAlignment: CrossAxisAlignment.start, children: [
          KeyTag(number: r.room, caption: r.room == null ? 'طلب' : 'غرفة', icon: Icons.room_service_rounded),
          const SizedBox(width: 12),
          Expanded(
            child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
              Text(r.typeLabel, style: context.text.titleMedium),
              MetaLine([r.guestName, if (r.room == null) r.facility, if (r.at != null) ago(r.at!), r.handler]),
            ]),
          ),
          Flexible(flex: 0, child: StatusChip(r.deskOnly && r.status == 'new' ? 'بانتظارك' : r.statusLabel, tone)),
        ]),
        if (r.items.isNotEmpty) ...[const SizedBox(height: 10), ItemLines(r.items)],
        if (r.notes != null) Padding(padding: const EdgeInsets.only(top: 8), child: NoteBox(r.notes!)),
        if (r.staffNote != null) Padding(padding: const EdgeInsets.only(top: 8), child: NoteBox('ملاحظة الطاقم: ${r.staffNote}', icon: Icons.badge_outlined)),
        if (r.total > 0) ...[
          const SizedBox(height: 10),
          Text(money(r.total), style: context.text.titleMedium),
          if (r.open) Text(r.deskOnly ? 'تُضاف لفاتورة الغرفة عند الموافقة.' : 'تُضاف لفاتورة الغرفة عند التوصيل.', style: context.text.bodySmall),
        ],
        if (r.open) ...[
          const SizedBox(height: 12),
          Row(children: [
            if (r.status == 'new' && !r.deskOnly) ...[
              Expanded(child: ActionButton(label: 'بدء التنفيذ', onPressed: () => send('in_progress'))),
              const SizedBox(width: 10),
            ],
            Expanded(
              child: ActionButton(
                label: r.deskOnly ? 'موافقة' : (r.type == 'maintenance' ? 'تم الإصلاح' : 'تم التوصيل'),
                icon: Icons.check_rounded,
                outlined: r.status == 'new' && !r.deskOnly,
                color: context.tones.good,
                onPressed: () => send('delivered'),
              ),
            ),
          ]),
          TextButton(style: TextButton.styleFrom(foregroundColor: context.tones.bad), onPressed: refuse, child: Text(r.deskOnly ? 'غير متاح' : 'تعذّر التنفيذ')),
        ],
      ]),
    );
  }
}
