import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';

import 'core/state.dart';
import 'features/login.dart';
import 'features/shell.dart';
import 'ui/theme.dart';

void main() {
  WidgetsFlutterBinding.ensureInitialized();
  SystemChrome.setPreferredOrientations([DeviceOrientation.portraitUp]);
  // The app shows errors itself and retries on its own timer.
  runApp(ProviderScope(retry: (_, _) => null, child: const StaffAppRoot()));
}

class StaffAppRoot extends ConsumerWidget {
  const StaffAppRoot({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    return MaterialApp(
      title: 'طاقم نارسس',
      debugShowCheckedModeBanner: false,
      theme: buildTheme(Brightness.light),
      darkTheme: buildTheme(Brightness.dark),
      themeMode: ref.watch(themeModeProvider),
      locale: const Locale('ar'),
      supportedLocales: const [Locale('ar')],
      localizationsDelegates: GlobalMaterialLocalizations.delegates,
      home: const _Gate(),
    );
  }
}

class _Gate extends ConsumerWidget {
  const _Gate();

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    // Pages opened on top (a booking, the account) close when the session ends.
    ref.listen(sessionProvider, (before, after) {
      if (before?.value != null && after.value == null) Navigator.of(context).popUntil((r) => r.isFirst);
    });
    final session = ref.watch(sessionProvider);
    if (session.isLoading) {
      return const ColoredBox(color: Brand.ink);
    }
    final current = session.value;
    return current == null ? const LoginPage() : AutoRefresh(child: Shell(key: ObjectKey(current.api)));
  }
}
