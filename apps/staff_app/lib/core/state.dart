import 'dart:async';

import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';
import 'package:shared_preferences/shared_preferences.dart';

import 'api.dart';
import 'config.dart';
import 'demo_api.dart';
import 'models.dart';
import 'native.dart';

final nativeProvider = Provider<Native>((ref) => Native());

/// Overridden in tests.
final apiFactoryProvider = Provider<StaffApi Function(String? token)>((ref) => (token) => HttpStaffApi(token: token));

class Session {
  const Session({required this.api, this.user, this.demo = false});
  final StaffApi api;

  /// Null until the home screen loads it (the phone keeps only the key).
  final StaffUser? user;
  final bool demo;
}

final sessionProvider = AsyncNotifierProvider<SessionNotifier, Session?>(SessionNotifier.new);

/// Shown once on the sign-in screen after the server ended the session.
final signedOutNoticeProvider = NotifierProvider<Holder<String?>, String?>(() => Holder(null));

class Holder<T> extends Notifier<T> {
  Holder(this.initial);
  final T initial;
  @override
  T build() => initial;
  void set(T value) => state = value;
}

class SessionNotifier extends AsyncNotifier<Session?> {
  @override
  Future<Session?> build() async {
    final token = await ref.watch(nativeProvider).token();
    return token == null ? null : Session(api: ref.watch(apiFactoryProvider)(token));
  }

  Future<void> signIn(String email, String password) async {
    final native = ref.read(nativeProvider);
    final make = ref.read(apiFactoryProvider);
    final result = await make(null).login(email.trim(), password, await native.deviceName());
    await native.signIn(result.token, result.user.name, result.user.roleLabel);
    ref.read(signedOutNoticeProvider.notifier).set(null);
    state = AsyncData(Session(api: make(result.token), user: result.user));
    unawaited(native.askNotifications());
  }

  void startDemo(String role) {
    final api = DemoApi(role);
    state = AsyncData(Session(api: api, user: api.user, demo: true));
  }

  Future<void> signOut({String? notice}) async {
    final session = state.value;
    if (session == null) return;
    ref.read(signedOutNoticeProvider.notifier).set(notice);
    state = const AsyncData(null);
    if (session.demo) return;
    await ref.read(nativeProvider).signOut();
    await HttpStaffApi.clearCache();
    if (notice == null) await session.api.logout();
  }
}

final apiProvider = Provider<StaffApi>((ref) {
  final session = ref.watch(sessionProvider).value;
  if (session == null) throw StateError('No session');
  return session.api;
});

/// Every list or page that is open now, so one timer can refresh them all.
final liveProvider = Provider<LivePages>((ref) => LivePages());

class LivePages {
  final _open = <Resource>{};
  Future<void> refreshAll() => Future.wait([for (final r in _open.toList()) r.refresh()]);
}

/// One GET address of the server. Keeps showing what it has while it refreshes, and falls back to
/// the last saved copy when the connection drops.
final resourceProvider =
    AsyncNotifierProvider.autoDispose.family<Resource, Loaded, String>(Resource.new);

class Resource extends AsyncNotifier<Loaded> {
  Resource(this.path);
  final String path;

  @override
  Future<Loaded> build() {
    final live = ref.watch(liveProvider);
    live._open.add(this);
    ref.onDispose(() => live._open.remove(this));
    return _load(ref.watch(apiProvider));
  }

  Future<Loaded> _load(StaffApi api) async {
    try {
      return await api.get(path);
    } on ApiException catch (e) {
      if (e.signedOut) unawaited(Future(() => ref.read(sessionProvider.notifier).signOut(notice: e.message)));
      rethrow;
    }
  }

  Future<void> refresh() async {
    try {
      final loaded = await _load(ref.read(apiProvider));
      if (ref.mounted) state = AsyncData(loaded);
    } on ApiException catch (e, stack) {
      if (!ref.mounted) return;
      final old = state.value;
      state = old == null ? AsyncError(e, stack) : AsyncData(old.asStale());
    }
  }
}

final homeProvider = Provider.autoDispose<HomeData?>((ref) {
  final loaded = ref.watch(resourceProvider('/home')).value;
  return loaded == null ? null : HomeData(loaded.json);
});

final userProvider = Provider.autoDispose<StaffUser?>(
    (ref) => ref.watch(homeProvider)?.user ?? ref.watch(sessionProvider).value?.user);

/// Which section is open; null is the home screen.
final sectionProvider = NotifierProvider<Holder<Section?>, Section?>(() => Holder(null));

final themeModeProvider = NotifierProvider<ThemeModeNotifier, ThemeMode>(ThemeModeNotifier.new);

class ThemeModeNotifier extends Notifier<ThemeMode> {
  @override
  ThemeMode build() {
    SharedPreferences.getInstance().then((p) {
      final saved = ThemeMode.values.asNameMap()[p.getString('theme')];
      if (saved != null && ref.mounted) state = saved;
    });
    return ThemeMode.system;
  }

  Future<void> set(ThemeMode mode) async {
    state = mode;
    await (await SharedPreferences.getInstance()).setString('theme', mode.name);
  }
}

/// The phone's permission to ring. Checked again whenever the app returns to the front.
final alertsProvider = FutureProvider.autoDispose<AlertStatus>((ref) => ref.watch(nativeProvider).status());

/// Refreshes open screens every 30 seconds while the app is in front, and at once when it returns
/// to the front or the phone rings for something new.
class AutoRefresh extends ConsumerStatefulWidget {
  const AutoRefresh({super.key, required this.child});
  final Widget child;
  @override
  ConsumerState<AutoRefresh> createState() => _AutoRefreshState();
}

class _AutoRefreshState extends ConsumerState<AutoRefresh> with WidgetsBindingObserver {
  Timer? _timer;

  void _refresh() {
    ref.invalidate(alertsProvider);
    ref.read(liveProvider).refreshAll();
  }

  void _open(String type) {
    final section = switch (type) {
      'payment' => Section.payments,
      'order' => Section.orders,
      'request' => Section.requests,
      'task' => Section.tasks,
      'booking' => Section.bookings,
      _ => null,
    };
    Navigator.of(context).popUntil((r) => r.isFirst);
    ref.read(sectionProvider.notifier).set(section);
    _refresh();
  }

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addObserver(this);
    _timer = Timer.periodic(Config.refreshEvery, (_) => _refresh());
    final native = ref.read(nativeProvider)..listen(onNew: _refresh, onOpen: _open);
    native.openedFrom().then((type) {
      if (type != null && mounted) _open(type);
    });
  }

  @override
  void didChangeAppLifecycleState(AppLifecycleState state) {
    if (state == AppLifecycleState.resumed) {
      _refresh();
      _timer ??= Timer.periodic(Config.refreshEvery, (_) => _refresh());
    } else if (state == AppLifecycleState.paused) {
      _timer?.cancel();
      _timer = null;
    }
  }

  @override
  void dispose() {
    _timer?.cancel();
    WidgetsBinding.instance.removeObserver(this);
    super.dispose();
  }

  @override
  Widget build(BuildContext context) => widget.child;
}
