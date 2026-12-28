/// Build-time settings: `flutter build apk --dart-define=BASE_URL=https://…`
abstract final class Config {
  static const baseUrl = String.fromEnvironment('BASE_URL', defaultValue: 'https://narcissussanaa.net');

  /// Shows «تجربة بدون حساب» on the sign-in screen (sample data on the phone, nothing is sent).
  static const demo = bool.fromEnvironment('DEMO');

  /// How often open screens refresh by themselves.
  static const refreshEvery = Duration(seconds: 30);
}
