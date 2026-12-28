const _months = ['يناير', 'فبراير', 'مارس', 'أبريل', 'مايو', 'يونيو', 'يوليو', 'أغسطس', 'سبتمبر', 'أكتوبر', 'نوفمبر', 'ديسمبر'];
const _weekdays = ['الاثنين', 'الثلاثاء', 'الأربعاء', 'الخميس', 'الجمعة', 'السبت', 'الأحد'];

/// 12500 -> "12,500"
String number(int value) =>
    value.toString().replaceAllMapped(RegExp(r'(\d)(?=(\d{3})+$)'), (m) => '${m[1]},');

String money(int value) => '${number(value)} ريال';

String _two(int n) => n.toString().padLeft(2, '0');

/// The date part as the server expects it: 2026-12-28
String isoDate(DateTime d) => '${d.year}-${_two(d.month)}-${_two(d.day)}';

String longDate(DateTime d) => '${_weekdays[d.weekday - 1]} ${d.day} ${_months[d.month - 1]}';

String shortDate(DateTime d) => '${d.day} ${_months[d.month - 1]}';

/// اليوم / غداً / أمس / 3 يناير
String relativeDay(DateTime d, {DateTime? now}) {
  final today = now ?? DateTime.now();
  final days = DateTime.utc(d.year, d.month, d.day).difference(DateTime.utc(today.year, today.month, today.day)).inDays;
  return switch (days) { 0 => 'اليوم', 1 => 'غداً', -1 => 'أمس', _ => shortDate(d) };
}

String clock(DateTime d) {
  final local = d.toLocal();
  final hour = local.hour % 12 == 0 ? 12 : local.hour % 12;
  return '$hour:${_two(local.minute)} ${local.hour < 12 ? 'ص' : 'م'}';
}

/// Arabic counting: one, two, 3-10 plural, 11+ singular.
String counted(int n, {required String one, required String two, required String few, required String many}) => switch (n) {
      1 => one,
      2 => two,
      >= 3 && <= 10 => '$n $few',
      _ => '$n $many',
    };

String nights(int n) => counted(n, one: 'ليلة', two: 'ليلتان', few: 'ليالٍ', many: 'ليلة');

String people(int n) => counted(n, one: 'شخص', two: 'شخصان', few: 'أشخاص', many: 'شخصاً');

String ago(DateTime at, {DateTime? now}) {
  final diff = (now ?? DateTime.now()).difference(at);
  if (diff.inMinutes < 1) return 'الآن';
  if (diff.inMinutes < 60) {
    return 'منذ ${counted(diff.inMinutes, one: 'دقيقة', two: 'دقيقتين', few: 'دقائق', many: 'دقيقة')}';
  }
  if (diff.inHours < 24) {
    return 'منذ ${counted(diff.inHours, one: 'ساعة', two: 'ساعتين', few: 'ساعات', many: 'ساعة')}';
  }
  return 'منذ ${counted(diff.inDays, one: 'يوم', two: 'يومين', few: 'أيام', many: 'يوماً')}';
}

/// Yemeni mobile number in the international form WhatsApp needs.
String whatsappNumber(String phone) {
  var digits = phone.replaceAll(RegExp(r'\D'), '');
  if (digits.startsWith('00')) digits = digits.substring(2);
  if (digits.startsWith('967')) return digits;
  if (digits.startsWith('0')) digits = digits.substring(1);
  return '967$digits';
}

/// Digits typed with an Arabic keyboard (٠-٩) become 0-9.
String latinDigits(String text) => text.replaceAllMapped(
    RegExp('[٠-٩۰-۹]'), (m) => ((m[0]!.codeUnitAt(0) - (m[0]!.codeUnitAt(0) >= 0x6F0 ? 0x6F0 : 0x660))).toString());

int? parseAmount(String text) => int.tryParse(latinDigits(text).replaceAll(RegExp(r'[^\d]'), ''));
