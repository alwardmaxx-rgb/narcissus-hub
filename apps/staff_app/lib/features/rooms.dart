import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';

import '../core/format.dart';
import '../core/models.dart';
import '../ui/widgets.dart';

(IconData, Color) roomLook(BuildContext context, String status) => switch (status) {
      'ready' => (Icons.check_circle_rounded, context.tones.good),
      'dirty' => (Icons.cleaning_services_rounded, context.tones.wait),
      'cleaning' => (Icons.autorenew_rounded, context.tones.work),
      _ => (Icons.build_rounded, context.tones.bad),
    };

class RoomsPage extends ConsumerStatefulWidget {
  const RoomsPage({super.key});
  @override
  ConsumerState<RoomsPage> createState() => _RoomsPageState();
}

class _RoomsPageState extends ConsumerState<RoomsPage> {
  String? _filter;

  Future<void> _change(BoardRoom room, Map<String, String> statuses) async {
    final status = await showSheet<String>(context,
        title: 'الغرفة ${room.number}',
        builder: (context) => Column(children: [
              for (final MapEntry(:key, value: label) in statuses.entries)
                Builder(builder: (context) {
                  final (icon, tone) = roomLook(context, key);
                  return ListTile(
                    leading: Icon(icon, color: tone),
                    title: Text(label, style: context.text.titleSmall),
                    trailing: key == room.status ? const Icon(Icons.check_rounded) : null,
                    onTap: () => Navigator.pop(context, key),
                  );
                }),
            ]));
    if (status != null && status != room.status && mounted) await act(context, ref, '/rooms/${room.id}/status', {'status': status});
  }

  @override
  Widget build(BuildContext context) => Scaffold(
        appBar: AppBar(title: const Text('لوحة الغرف')),
        body: ResourceList(
          path: '/rooms',
          builder: (context, json) {
            final board = RoomBoard(json);
            final all = [for (final f in board.facilities) ...f.rooms];
            if (all.isEmpty) {
              return const [EmptyState(icon: Icons.meeting_room_rounded, title: 'لم تُضف أرقام الغرف بعد', hint: 'يضيفها المدير من لوحة الإدارة، صفحة الغرف.')];
            }
            return [
              Row(children: [
                for (final (i, MapEntry(:key, value: label)) in board.statuses.entries.indexed) ...[
                  if (i > 0) const SizedBox(width: 8),
                  Expanded(
                    child: _Count(
                      label: label,
                      count: all.where((r) => r.status == key).length,
                      look: roomLook(context, key),
                      selected: _filter == key,
                      onTap: () => setState(() => _filter = _filter == key ? null : key),
                    ),
                  ),
                ],
              ]),
              for (final f in board.facilities)
                if (f.rooms.where((r) => _filter == null || r.status == _filter).toList() case final rooms when rooms.isNotEmpty) ...[
                  SectionTitle(f.name),
                  GridView(
                    shrinkWrap: true,
                    physics: const NeverScrollableScrollPhysics(),
                    padding: EdgeInsets.zero,
                    gridDelegate: SliverGridDelegateWithMaxCrossAxisExtent(
                        maxCrossAxisExtent: 190, mainAxisExtent: MediaQuery.textScalerOf(context).scale(122), crossAxisSpacing: 10, mainAxisSpacing: 10),
                    children: [for (final r in rooms) _RoomTile(r, onTap: () => _change(r, board.statuses))],
                  ),
                ],
              if (_filter != null && !all.any((r) => r.status == _filter)) const EmptyState(icon: Icons.meeting_room_rounded, title: 'لا توجد غرف بهذه الحالة'),
            ];
          },
        ),
      );
}

class _Count extends StatelessWidget {
  const _Count({required this.label, required this.count, required this.look, required this.selected, required this.onTap});
  final String label;
  final int count;
  final (IconData, Color) look;
  final bool selected;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) => Semantics(
        selected: selected,
        button: true,
        child: Material(
          color: look.$2.withValues(alpha: context.isDark ? .18 : .1),
          clipBehavior: Clip.antiAlias,
          shape: RoundedRectangleBorder(
              borderRadius: BorderRadius.circular(14), side: BorderSide(color: selected ? look.$2 : Colors.transparent, width: 2)),
          child: InkWell(
            onTap: onTap,
            child: Padding(
              padding: const EdgeInsets.symmetric(vertical: 9, horizontal: 4),
              child: Column(children: [
                Text('$count', style: context.text.titleLarge!.copyWith(color: look.$2)),
                FittedBox(child: Text(label, style: context.text.labelSmall!.copyWith(color: look.$2))),
              ]),
            ),
          ),
        ),
      );
}

class _RoomTile extends StatelessWidget {
  const _RoomTile(this.room, {required this.onTap});
  final BoardRoom room;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    final (icon, tone) = roomLook(context, room.status);
    return AppCard(
      onTap: onTap,
      padding: const EdgeInsets.all(12),
      child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
        Row(children: [
          Expanded(child: Align(alignment: AlignmentDirectional.centerStart, child: Ltr(room.number, style: context.text.headlineSmall))),
          Icon(icon, color: tone, size: 22),
        ]),
        Text(room.statusLabel, style: context.text.labelMedium!.copyWith(color: tone)),
        const Spacer(),
        Text(room.busyUntil != null ? 'مشغولة حتى ${shortDate(room.busyUntil!)}' : 'فارغة الآن', style: context.text.bodySmall, maxLines: 1, overflow: TextOverflow.ellipsis),
        if (room.nextArrival != null)
          Text('وصول ${relativeDay(room.nextArrival!)}', style: context.text.bodySmall!.copyWith(fontWeight: FontWeight.w700), maxLines: 1, overflow: TextOverflow.ellipsis),
      ]),
    );
  }
}
