import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:material_ui/material_ui.dart';
import 'package:narcissus_staff/core/api.dart';
import 'package:narcissus_staff/core/demo_api.dart';
import 'package:narcissus_staff/core/models.dart';
import 'package:narcissus_staff/core/state.dart';
import 'package:narcissus_staff/main.dart';
import 'package:shared_preferences/shared_preferences.dart';

/// Signs in like the server, then answers with the sample data; can end the session.
class FakeServer implements StaffApi {
  final demo = DemoApi('accountant');
  bool signedOut = false;
  @override
  Future<({String token, StaffUser user})> login(String email, String password, String device) async {
    if (password != 'right') throw const ApiException('البريد أو كلمة المرور غير صحيحة.', status: 422);
    return demo.login(email, password, device);
  }

  @override
  Future<Loaded> get(String path) => signedOut ? throw const ApiException('انتهت جلستك.', status: 401) : demo.get(path);
  @override
  Future<Json> post(String path, [Json body = const {}]) => demo.post(path, body);
  @override
  Future<void> logout() async {}
}

void main() {
  final phoneCalls = <String>[];

  setUp(() {
    SharedPreferences.setMockInitialValues({});
    phoneCalls.clear();
    TestDefaultBinaryMessengerBinding.instance.defaultBinaryMessenger.setMockMethodCallHandler(const MethodChannel('narcissus/staff'), (call) async {
      phoneCalls.add(call.method);
      return switch (call.method) {
        'status' => {'notifications': true, 'battery': true, 'lastCheck': 0, 'lastError': null},
        'device' => 'Test phone',
        _ => null,
      };
    });
  });

  Future<ProviderContainer> start(WidgetTester tester, {StaffApi? server}) async {
    // A small, cheap phone.
    tester.view.physicalSize = const Size(360, 640);
    tester.view.devicePixelRatio = 1;
    addTearDown(tester.view.reset);
    final container = ProviderContainer(retry: (_, _) => null, overrides: [if (server != null) apiFactoryProvider.overrideWithValue((_) => server)]);
    addTearDown(container.dispose);
    await tester.pumpWidget(UncontrolledProviderScope(container: container, child: const StaffAppRoot()));
    await tester.pumpAndSettle();
    return container;
  }

  testWidgets('signing in: a wrong password is explained, a right one opens home and starts the alerts', (tester) async {
    final server = FakeServer();
    final container = await start(tester, server: server);
    await tester.enterText(find.byType(TextField).first, 'A@demo.test');
    await tester.enterText(find.byType(TextField).last, 'wrong');
    await tester.tap(find.text('دخول'));
    await tester.pumpAndSettle();
    expect(find.text('البريد أو كلمة المرور غير صحيحة.'), findsOneWidget);

    await tester.enterText(find.byType(TextField).last, 'right');
    await tester.tap(find.text('دخول'));
    await tester.pumpAndSettle();
    expect(find.text('بانتظارك'), findsOneWidget);
    expect(phoneCalls, containsAll(['signIn', 'askNotifications']));

    // The server ends the session: back to the sign-in screen with the reason, key removed.
    server.signedOut = true;
    await container.read(liveProvider).refreshAll();
    await tester.pumpAndSettle();
    expect(find.text('انتهت جلستك.'), findsOneWidget);
    expect(phoneCalls, contains('signOut'));
  });

  Future<void> press(WidgetTester tester, Finder button) async {
    await tester.ensureVisible(button);
    await tester.pumpAndSettle();
    await tester.tap(button);
  }

  for (final MapEntry(key: role, value: label) in DemoApi.roles.entries) {
    testWidgets('$label: every section opens, also with large text', (tester) async {
      tester.platformDispatcher.textScaleFactorTestValue = 1.3;
      addTearDown(tester.platformDispatcher.clearTextScaleFactorTestValue);
      final container = await start(tester);
      container.read(sessionProvider.notifier).startDemo(role);
      await tester.pumpAndSettle();
      for (final section in container.read(userProvider)!.sections) {
        container.read(sectionProvider.notifier).set(section);
        await tester.pumpAndSettle();
        expect(tester.takeException(), null, reason: section.name);
        Navigator.of(tester.element(find.byType(Scaffold).last)).popUntil((r) => r.isFirst);
        await tester.pumpAndSettle();
      }
    });
  }

  testWidgets('the accountant confirms a payment', (tester) async {
    final container = await start(tester);
    container.read(sessionProvider.notifier).startDemo('accountant');
    container.read(sectionProvider.notifier).set(Section.payments);
    await tester.pumpAndSettle();
    expect(find.text('7729310044'), findsOneWidget);
    await press(tester, find.text('تأكيد').first);
    await tester.pumpAndSettle();
    await tester.tap(find.text('تأكيد الدفعة'));
    await tester.pumpAndSettle();
    expect(find.text('7729310044'), findsNothing);
    expect(find.text('تم تأكيد الدفعة للحجز NRC-4822. الحجز الآن بانتظار تأكيد الاستقبال أو الإدارة.'), findsOneWidget);
  });

  testWidgets('reception takes a booking and checks the guest in', (tester) async {
    final container = await start(tester);
    container.read(sessionProvider.notifier).startDemo('reception');
    container.read(sectionProvider.notifier).set(Section.bookings);
    await tester.pumpAndSettle();
    await tester.tap(find.text('حجز جديد'));
    await tester.pumpAndSettle();
    expect(find.text('متاح'), findsOneWidget);
    await tester.enterText(find.widgetWithText(TextFormField, 'اسم الضيف'), 'ضيف جديد');
    await tester.enterText(find.widgetWithText(TextFormField, 'رقم الجوال'), '٧٧٠٠٠٠١٩٩');
    await press(tester, find.text('عند الوصول'));
    await tester.pumpAndSettle();
    await press(tester, find.text('تأكيد الحجز'));
    await tester.pumpAndSettle();
    expect(find.text('ضيف جديد'), findsOneWidget);
    await press(tester, find.text('تسجيل الدخول'));
    await tester.pumpAndSettle();
    expect(find.text('في الفندق'), findsOneWidget);
  });
}
