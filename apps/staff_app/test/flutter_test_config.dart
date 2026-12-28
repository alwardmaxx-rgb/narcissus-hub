import 'dart:async';

import 'package:flutter/services.dart';
import 'package:flutter_test/flutter_test.dart';

/// Real letters instead of the test font's squares, so text that does not fit is found.
Future<void> testExecutable(FutureOr<void> Function() run) async {
  TestWidgetsFlutterBinding.ensureInitialized();
  final font = FontLoader('Tajawal');
  for (final weight in ['400Regular', '500Medium', '700Bold', '800ExtraBold']) {
    font.addFont(rootBundle.load('assets/fonts/Tajawal_$weight.ttf'));
  }
  await font.load();
  await run();
}
