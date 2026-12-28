import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';

import '../core/format.dart';
import '../core/models.dart';
import '../core/state.dart';
import '../ui/widgets.dart';
import 'bookings.dart';
import 'sections.dart';

class HomePage extends ConsumerWidget {
  const HomePage({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final user = ref.watch(userProvider);
    void open(Section s) => ref.read(sectionProvider.notifier).set(s);

    return AnnotatedRegion(
      value: SystemUiOverlayStyle.light,
      child: Column(children: [
        Container(
          width: double.infinity,
          color: Brand.ink,
          child: SafeArea(
            bottom: false,
            child: Stack(children: [
              PositionedDirectional(
                  end: -18, bottom: -14, child: Opacity(opacity: .16, child: Image.asset('assets/img/mark-light.png', width: 190, excludeFromSemantics: true))),
              Padding(
                padding: const EdgeInsets.fromLTRB(20, 18, 20, 20),
                child: SizedBox(
                  width: double.infinity,
                  child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                    Text(longDate(DateTime.now()), style: context.text.bodySmall!.copyWith(color: Brand.brassLight)),
                    const SizedBox(height: 2),
                    Text(user == null ? 'طاقم نارسس' : 'أهلاً، ${user.name}', style: context.text.headlineSmall!.copyWith(color: Colors.white)),
                    Text(user?.roleLabel ?? '', style: context.text.bodyMedium!.copyWith(color: Colors.white70)),
                  ]),
                ),
              ),
            ]),
          ),
        ),
        Expanded(
          child: MediaQuery.removePadding(context: context, removeTop: true, child: ResourceList(
            path: '/home',
            builder: (context, json) {
              final home = HomeData(json);
              return [
                if (ref.watch(sessionProvider).value?.demo ?? false)
                  const Padding(padding: EdgeInsets.only(bottom: 12), child: NoteBox('وضع التجربة: البيانات وهمية ولا يُرسل شيء للفندق.', icon: Icons.science_outlined)),
                if (ref.watch(alertsProvider).value case final alerts? when alerts.supported && !alerts.ready && !(ref.watch(sessionProvider).value?.demo ?? false))
                  Padding(
                    padding: const EdgeInsets.only(bottom: 12),
                    child: AppCard(
                      highlight: true,
                      onTap: alerts.notifications ? ref.read(nativeProvider).askBattery : ref.read(nativeProvider).askNotifications,
                      child: Row(children: [
                        Icon(Icons.notifications_off_rounded, color: context.tones.bad),
                        const SizedBox(width: 12),
                        Expanded(child: Text('التنبيهات قد لا تصلك على هذا الجوال. اضغط للسماح بها.', style: context.text.titleSmall)),
                      ]),
                    ),
                  ),
                SectionTitle('بانتظارك', top: 4, trailing: home.items.isEmpty ? null : StatusChip('${home.items.length}', context.tones.wait)),
                if (home.items.isEmpty)
                  AppCard(
                    child: Row(children: [
                      Icon(Icons.task_alt_rounded, color: context.tones.good, size: 26),
                      const SizedBox(width: 12),
                      Expanded(child: Text('لا شيء ينتظرك الآن. سيرن الجوال عند وصول جديد.', style: context.text.bodyMedium)),
                    ]),
                  )
                else
                  AppCard(
                    padding: EdgeInsets.zero,
                    child: Column(children: [
                      for (final (i, item) in home.items.take(8).indexed) ...[
                        if (i > 0) const Divider(indent: 66),
                        _Waiting(item, onTap: () => open(item.section)),
                      ],
                    ]),
                  ),
                if (home.stats.isNotEmpty) ...[const SectionTitle('أرقام اليوم'), _Stats(home.stats)],
                if (home.occupancy.isNotEmpty) ...[const SectionTitle('الإشغال اليوم'), _OccupancyCard(home.occupancy)],
                if (home.user.can('bookings.manage')) ...[
                  const SizedBox(height: 18),
                  OutlinedButton.icon(
                      onPressed: () => openNewBooking(context), icon: const Icon(Icons.add_rounded), label: const Text('حجز جديد من الهاتف أو الاستقبال')),
                ],
              ];
            },
          )),
        ),
      ]),
    );
  }
}

class _Stats extends StatelessWidget {
  const _Stats(this.stats);
  final List<Stat> stats;

  @override
  Widget build(BuildContext context) {
    // The two numbers this role cares about most are first; money gets the wide tiles.
    return LayoutBuilder(builder: (context, box) {
      const gap = 10.0;
      final half = (box.maxWidth - gap) / 2;
      return Wrap(spacing: gap, runSpacing: gap, children: [
        for (final (i, s) in stats.indexed)
          SizedBox(
            width: stats.length.isOdd && i == stats.length - 1 ? box.maxWidth : half,
            child: AppCard(
              padding: const EdgeInsets.fromLTRB(14, 12, 14, 10),
              child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                Text(s.label, style: context.text.bodySmall, maxLines: 1, overflow: TextOverflow.ellipsis),
                FittedBox(
                  alignment: AlignmentDirectional.centerStart,
                  fit: BoxFit.scaleDown,
                  child: Text.rich(TextSpan(children: [
                    TextSpan(text: number(s.value), style: context.text.headlineSmall),
                    if (s.isMoney) TextSpan(text: '  ريال', style: context.text.bodySmall),
                  ])),
                ),
              ]),
            ),
          ),
      ]);
    });
  }
}

class _Waiting extends StatelessWidget {
  const _Waiting(this.item, {required this.onTap});
  final WaitingItem item;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) => InkWell(
        onTap: onTap,
        child: Padding(
          padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 12),
          child: Row(children: [
            Container(
                width: 40,
                height: 40,
                decoration: BoxDecoration(color: Brand.brass.withValues(alpha: .16), borderRadius: BorderRadius.circular(12)),
                child: Icon(item.section.icon, size: 21, color: context.isDark ? Brand.brassLight : const Color(0xFF7D5F28))),
            const SizedBox(width: 12),
            Expanded(
              child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                Text(item.title, style: context.text.titleSmall),
                Text(item.body, style: context.text.bodySmall, maxLines: 2, overflow: TextOverflow.ellipsis),
              ]),
            ),
            const SizedBox(width: 8),
            if (item.at != null) Text(ago(item.at!), style: context.text.bodySmall!.copyWith(fontSize: 12)),
          ]),
        ),
      );
}

class _OccupancyCard extends StatelessWidget {
  const _OccupancyCard(this.rows);
  final List<Occupancy> rows;

  @override
  Widget build(BuildContext context) => AppCard(
        child: Column(children: [
          for (final (i, r) in rows.indexed)
            Padding(
              padding: EdgeInsets.only(top: i == 0 ? 0 : 14),
              child: Column(children: [
                Row(children: [
                  Expanded(child: Text(r.name, style: context.text.titleSmall)),
                  Text('${r.used} من ${r.units}', style: context.text.bodySmall),
                ]),
                const SizedBox(height: 6),
                ClipRRect(
                  borderRadius: BorderRadius.circular(6),
                  child: LinearProgressIndicator(
                      value: r.units == 0 ? 0 : (r.used / r.units).clamp(0, 1).toDouble(), minHeight: 8, color: Brand.brass, backgroundColor: context.colors.surfaceContainerHighest),
                ),
              ]),
            ),
        ]),
      );
}
