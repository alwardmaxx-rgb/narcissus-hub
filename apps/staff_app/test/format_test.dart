import 'package:flutter_test/flutter_test.dart';
import 'package:narcissus_staff/core/format.dart';

void main() {
  test('numbers and money', () {
    expect(number(0), '0');
    expect(number(999), '999');
    expect(money(1234567), '1,234,567 ريال');
  });

  test('amounts typed with an Arabic keyboard', () {
    expect(parseAmount('٢٥٬٠٠٠'), 25000);
    expect(parseAmount('25,000 ريال'), 25000);
    expect(parseAmount('۷۵'), 75);
    expect(parseAmount('abc'), null);
  });

  test('Arabic counting', () {
    expect([1, 2, 3, 10, 11].map(nights), ['ليلة', 'ليلتان', '3 ليالٍ', '10 ليالٍ', '11 ليلة']);
  });

  test('days and times', () {
    final now = DateTime(2026, 12, 31, 23, 30);
    expect(relativeDay(DateTime(2026, 12, 31), now: now), 'اليوم');
    expect(relativeDay(DateTime(2027, 1, 1), now: now), 'غداً');
    expect(relativeDay(DateTime(2027, 1, 5), now: now), '5 يناير');
    expect(ago(DateTime(2026, 12, 31, 23, 28), now: now), 'منذ دقيقتين');
    expect(clock(DateTime(2026, 1, 1, 0, 5)), '12:05 ص');
  });

  test('WhatsApp numbers get the Yemen code once', () {
    for (final phone in ['770000101', '0770000101', '+967 770 000 101', '00967770000101']) {
      expect(whatsappNumber(phone), '967770000101');
    }
  });
}
