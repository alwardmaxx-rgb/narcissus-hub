import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';

import '../core/models.dart';
import '../core/state.dart';
import '../ui/widgets.dart';
import 'account.dart';
import 'home.dart';
import 'sections.dart';

/// Home, the employee's own sections, and the account. More than three sections: the rest go under «المزيد».
class Shell extends ConsumerStatefulWidget {
  const Shell({super.key});
  @override
  ConsumerState<Shell> createState() => _ShellState();
}

class _ShellState extends ConsumerState<Shell> {
  static const _inBar = 3;
  final _visited = <int>{0};
  bool _onLast = false;

  @override
  Widget build(BuildContext context) {
    final user = ref.watch(userProvider);
    final home = ref.watch(homeProvider);
    final sections = user?.sections ?? const <Section>[];
    final bar = sections.take(_inBar).toList();
    final extra = sections.skip(_inBar).toList();
    final open = ref.watch(sectionProvider);

    // A section kept under «المزيد» opens as its own page (e.g. from a notification).
    ref.listen(sectionProvider, (_, section) {
      if (section != null && extra.contains(section)) {
        ref.read(sectionProvider.notifier).set(null);
        Navigator.of(context).push(MaterialPageRoute<void>(builder: (_) => section.page()));
      }
      if (_onLast) setState(() => _onLast = false);
    });

    final last = bar.length + 1;
    final index = _onLast ? last : (open == null ? 0 : bar.indexOf(open) + 1);
    _visited.add(index);

    void select(int i) {
      HapticFeedback.selectionClick();
      ref.read(sectionProvider.notifier).set(i == 0 || i == last ? null : bar[i - 1]);
      setState(() => _onLast = i == last);
    }

    Widget badge(int count, IconData icon) => Badge(isLabelVisible: count > 0, label: Text('$count'), backgroundColor: const Color(0xFFB42318), textColor: Colors.white, child: Icon(icon));
    final extraWaiting = extra.fold(0, (sum, s) => sum + (home?.waiting(s) ?? 0));

    return PopScope(
      canPop: index == 0,
      onPopInvokedWithResult: (didPop, _) {
        if (!didPop) select(0);
      },
      child: Scaffold(
        body: IndexedStack(index: index, children: [
          const HomePage(),
          for (final (i, s) in bar.indexed) _visited.contains(i + 1) ? KeyedSubtree(key: ValueKey(s), child: s.page()) : const SizedBox(),
          _visited.contains(last) ? AccountPage(extra: extra) : const SizedBox(),
        ]),
        bottomNavigationBar: DecoratedBox(
          decoration: BoxDecoration(border: Border(top: BorderSide(color: context.colors.outlineVariant))),
          child: NavigationBar(
            selectedIndex: index,
            onDestinationSelected: select,
            destinations: [
              const NavigationDestination(icon: Icon(Icons.home_rounded), label: 'الرئيسية'),
              for (final s in bar) NavigationDestination(icon: badge(home?.waiting(s) ?? 0, s.icon), label: s.label),
              extra.isEmpty
                  ? const NavigationDestination(icon: Icon(Icons.person_rounded), label: 'حسابي')
                  : NavigationDestination(icon: badge(extraWaiting, Icons.grid_view_rounded), label: 'المزيد'),
            ],
          ),
        ),
      ),
    );
  }
}
