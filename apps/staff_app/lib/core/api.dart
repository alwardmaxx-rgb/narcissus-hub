import 'dart:async';
import 'dart:convert';

import 'package:http/http.dart' as http;
import 'package:shared_preferences/shared_preferences.dart';

import 'config.dart';
import 'models.dart';

/// A message that can be shown to the employee as it is.
class ApiException implements Exception {
  const ApiException(this.message, {this.status});
  final String message;
  final int? status;

  bool get offline => status == null;
  bool get signedOut => status == 401;

  @override
  String toString() => message;
}

/// What a screen shows: the server's answer, or the last saved copy when there is no connection.
class Loaded {
  const Loaded(this.json, this.at, {this.stale = false});
  final Json json;
  final DateTime at;
  final bool stale;

  Loaded asStale() => Loaded(json, at, stale: true);
}

abstract interface class StaffApi {
  /// Returns the token and the profile.
  Future<({String token, StaffUser user})> login(String email, String password, String device);
  Future<Loaded> get(String path);
  Future<Json> post(String path, [Json body]);
  Future<void> logout();
}

class HttpStaffApi implements StaffApi {
  HttpStaffApi({this.token, http.Client? client, this.baseUrl = Config.baseUrl}) : _client = client ?? http.Client();

  final String? token;
  final String baseUrl;
  final http.Client _client;

  static const _cachePrefix = 'cache:';
  static const _offline = ApiException('لا يوجد اتصال بالإنترنت. تأكد من الشبكة ثم حاول مرة أخرى.');

  Uri _uri(String path) => Uri.parse('$baseUrl/api/staff-app/v1$path');

  Map<String, String> get _headers => {
        'Accept': 'application/json',
        'Content-Type': 'application/json; charset=utf-8',
        if (token != null) 'Authorization': 'Bearer $token',
      };

  Future<Json> _send(Future<http.Response> Function() request) async {
    final http.Response response;
    try {
      response = await request().timeout(const Duration(seconds: 20));
    } on TimeoutException {
      throw _offline;
    } on http.ClientException {
      throw _offline;
    } on Exception {
      // SocketException / HandshakeException live in dart:io, which this file does not import.
      throw ApiException(_offline.message);
    }

    Json body;
    try {
      body = (jsonDecode(utf8.decode(response.bodyBytes)) as Map).cast<String, dynamic>();
    } catch (_) {
      body = const {};
    }
    if (response.statusCode >= 200 && response.statusCode < 300 && body.isNotEmpty) return body;
    throw ApiException(_message(response.statusCode, body), status: response.statusCode);
  }

  static String _message(int status, Json body) {
    final errors = body['errors'];
    if (errors is Map && errors.isNotEmpty) {
      final first = errors.values.first;
      return (first is List ? first.first : first).toString();
    }
    return switch (status) {
      401 => 'انتهت جلستك على هذا الجوال. سجّل الدخول مرة أخرى.',
      404 => 'غير موجود. قد يكون النظام على الموقع يحتاج إلى تحديث.',
      429 => body['message'] as String? ?? 'طلبات كثيرة. انتظر قليلاً ثم حاول.',
      >= 500 => 'الخادم لا يستجيب الآن. حاول بعد قليل.',
      _ => body['message'] as String? ?? 'تعذّر تنفيذ العملية ($status).',
    };
  }

  @override
  Future<({String token, StaffUser user})> login(String email, String password, String device) async {
    final json = await _send(() => _client.post(_uri('/login'),
        headers: _headers, body: jsonEncode({'email': email, 'password': password, 'device': device})));
    return (token: json['token'] as String, user: StaffUser((json['user'] as Map).cast()));
  }

  @override
  Future<Loaded> get(String path) async {
    final cacheable = !path.contains('q=') && path != '/bookings/options' && !path.startsWith('/quote');
    try {
      final json = await _send(() => _client.get(_uri(path), headers: _headers));
      final now = DateTime.now();
      if (cacheable) {
        final prefs = await SharedPreferences.getInstance();
        await prefs.setString('$_cachePrefix$path', jsonEncode({'at': now.toIso8601String(), 'json': json}));
      }
      return Loaded(json, now);
    } on ApiException catch (e) {
      if (!e.offline || !cacheable) rethrow;
      final saved = (await SharedPreferences.getInstance()).getString('$_cachePrefix$path');
      if (saved == null) rethrow;
      final copy = (jsonDecode(saved) as Map).cast<String, dynamic>();
      return Loaded((copy['json'] as Map).cast(), DateTime.parse(copy['at'] as String), stale: true);
    }
  }

  @override
  Future<Json> post(String path, [Json body = const {}]) =>
      _send(() => _client.post(_uri(path), headers: _headers, body: jsonEncode(body)));

  @override
  Future<void> logout() async {
    try {
      await _client
          .post(Uri.parse('$baseUrl/api/staff-app/logout'), headers: _headers)
          .timeout(const Duration(seconds: 8));
    } catch (_) {
      // Signing out on the phone always works; the server key also dies when the password changes.
    }
  }

  /// Guests' details must not stay on the phone after signing out.
  static Future<void> clearCache() async {
    final prefs = await SharedPreferences.getInstance();
    for (final key in prefs.getKeys().where((k) => k.startsWith(_cachePrefix)).toList()) {
      await prefs.remove(key);
    }
  }
}
