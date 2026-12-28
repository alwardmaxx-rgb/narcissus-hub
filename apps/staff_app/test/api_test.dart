import 'dart:convert';

import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';
import 'package:narcissus_staff/core/api.dart';
import 'package:shared_preferences/shared_preferences.dart';

void main() {
  setUp(() => SharedPreferences.setMockInitialValues({}));

  http.Response json(Object body, [int status = 200]) =>
      http.Response.bytes(utf8.encode(jsonEncode(body)), status, headers: {'content-type': 'application/json'});
  HttpStaffApi api(MockClientHandler handler) => HttpStaffApi(token: 'key', baseUrl: 'https://hotel.test', client: MockClient(handler));

  test('sends the key and reads the answer', () async {
    final loaded = await api((r) async {
      expect(r.url.toString(), 'https://hotel.test/api/staff-app/v1/orders?show=open');
      expect(r.headers['Authorization'], 'Bearer key');
      return json({'orders': [], 'today_total': 0});
    }).get('/orders?show=open');
    expect(loaded.stale, false);
    expect(loaded.json['today_total'], 0);
  });

  test('shows the server\'s own words when it refuses', () {
    final refused = api((_) async => json({'message': 'x', 'errors': {'amount': ['أدخل المبلغ.']}}, 422));
    expect(refused.post('/bookings/A/cash'), throwsA(isA<ApiException>().having((e) => e.message, 'message', 'أدخل المبلغ.')));
  });

  test('without a connection the last copy is shown, and is gone after signing out', () async {
    var online = true;
    final client = api((_) async => online ? json({'n': 1}) : throw http.ClientException('down'));
    await client.get('/home');
    online = false;
    final copy = await client.get('/home');
    expect((copy.stale, copy.json['n']), (true, 1));
    await HttpStaffApi.clearCache();
    expect(client.get('/home'), throwsA(isA<ApiException>().having((e) => e.offline, 'offline', true)));
  });

  test('a server error page is not taken for an answer', () {
    expect(api((_) async => http.Response('<html>', 500)).get('/home'), throwsA(isA<ApiException>().having((e) => e.offline, 'offline', false)));
  });
}
