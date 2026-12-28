import 'package:flutter/foundation.dart';
import 'package:flutter/services.dart';
import 'package:shared_preferences/shared_preferences.dart';

class AlertStatus {
  const AlertStatus({required this.supported, this.notifications = false, this.battery = false, this.lastCheck, this.lastError});
  final bool supported, notifications, battery;
  final DateTime? lastCheck;
  final String? lastError;

  bool get ready => supported && notifications && battery;
}

/// The Android side: keeps the sign-in key and rings for new work even when the app is closed
/// (android/app/src/main/kotlin/net/narcissussanaa/staff).
class Native {
  static const _channel = MethodChannel('narcissus/staff');
  static bool get _android => !kIsWeb && defaultTargetPlatform == TargetPlatform.android;

  /// [onNew]: something new arrived. [onOpen]: the employee tapped a notification of this type.
  void listen({required VoidCallback onNew, required void Function(String type) onOpen}) {
    if (!_android) return;
    _channel.setMethodCallHandler((call) async {
      if (call.method == 'new') onNew();
      if (call.method == 'open') onOpen(call.arguments as String);
    });
  }

  Future<String?> token() async =>
      _android ? _channel.invokeMethod<String>('token') : (await SharedPreferences.getInstance()).getString('token');

  Future<void> signIn(String token, String name, String role) async {
    if (_android) return _channel.invokeMethod('signIn', {'token': token, 'name': name, 'role': role});
    await (await SharedPreferences.getInstance()).setString('token', token);
  }

  Future<void> signOut() async {
    if (_android) return _channel.invokeMethod('signOut');
    await (await SharedPreferences.getInstance()).remove('token');
  }

  Future<String> deviceName() async => _android ? await _channel.invokeMethod<String>('device') ?? 'Android' : 'Web';

  /// The notification type the app was opened from, once.
  Future<String?> openedFrom() async => _android ? _channel.invokeMethod<String>('openedFrom') : null;

  Future<AlertStatus> status() async {
    if (!_android) return const AlertStatus(supported: false);
    final m = (await _channel.invokeMapMethod<String, dynamic>('status'))!;
    final last = m['lastCheck'] as int;
    return AlertStatus(
      supported: true,
      notifications: m['notifications'] as bool,
      battery: m['battery'] as bool,
      lastCheck: last == 0 ? null : DateTime.fromMillisecondsSinceEpoch(last),
      lastError: m['lastError'] as String?,
    );
  }

  Future<void> askNotifications() async => _android ? _channel.invokeMethod('askNotifications') : null;
  Future<void> askBattery() async => _android ? _channel.invokeMethod('askBattery') : null;
  Future<void> openSettings() async => _android ? _channel.invokeMethod('openSettings') : null;
  Future<void> testSound() async => _android ? _channel.invokeMethod('testSound') : null;
}
