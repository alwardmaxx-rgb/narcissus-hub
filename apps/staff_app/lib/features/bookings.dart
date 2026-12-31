import 'dart:async';

import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';

import '../core/format.dart';
import '../core/models.dart';
import '../core/state.dart';
import '../ui/widgets.dart';
import 'booking_detail.dart';
import 'booking_new.dart';

Future<void> openBooking(BuildContext context, String code) =>
    Navigator.push(context, MaterialPageRoute<void>(builder: (_) => BookingDetailPage(code)));

/// Opens the form, then the new booking.
Future<void> openNewBooking(BuildContext context) async {
  final code = await Navigator.push(context, MaterialPageRoute<String>(builder: (_) => const NewBookingPage(), fullscreenDialog: true));
  if (code != null && context.mounted) await openBooking(context, code);
}

Color bookingTone(BuildContext context, Booking b) => switch (b.status) {
      'confirmed' => context.tones.good,
      'pending_payment' => context.tones.wait,
      'under_review' || 'awaiting_confirmation' => context.tones.work,
      _ => context.tones.bad,
    };

/// Where the stay is now: checked in and checked out matter more than «مؤكد».
String bookingState(Booking b) => b.checkedOutAt != null ? 'غادر' : (b.checkedInAt != null && b.confirmed ? 'في الفندق' : b.statusLabel);

String stayText(Booking b) => b.nightly
    ? '${shortDate(b.start)} إلى ${shortDate(b.end)} (${nights(b.nightCount)})'
    : (b.nightCount == 0 ? longDate(b.start) : '${shortDate(b.start)} إلى ${shortDate(b.end)}');

class BookingsPage extends ConsumerStatefulWidget {
  const BookingsPage({super.key});
  @override
  ConsumerState<BookingsPage> createState() => _BookingsPageState();
}

class _BookingsPageState extends ConsumerState<BookingsPage> {
  final _search = TextEditingController();
  Timer? _wait;
  String _tab = 'all', _query = '';
  int _pages = 1;

  @override
  void dispose() {
    _wait?.cancel();
    _search.dispose();
    super.dispose();
  }

  void _show({String? tab, String? query}) => setState(() {
        _tab = tab ?? _tab;
        _query = query ?? _query;
        _pages = 1;
      });

  void _typed(String text) {
    _wait?.cancel();
    _wait = Timer(const Duration(milliseconds: 400), () {
      if (mounted) _show(query: latinDigits(text.trim()));
    });
  }

  @override
  Widget build(BuildContext context) {
    final manage = ref.watch(userProvider)?.can('bookings.manage') ?? false;
    // A search looks in all bookings, whatever the tab.
    final base = _query.isEmpty ? '/bookings?tab=$_tab' : '/bookings?q=${Uri.encodeQueryComponent(_query)}';
    return Scaffold(
      appBar: AppBar(title: const Text('الحجوزات')),
      floatingActionButton: manage
          ? FloatingActionButton.extended(
              heroTag: 'booking',
              backgroundColor: Brand.brass,
              foregroundColor: Brand.ink,
              icon: const Icon(Icons.add_rounded),
              label: const Text('حجز جديد'),
              onPressed: () => openNewBooking(context))
          : null,
      body: Column(children: [
        Padding(
          padding: const EdgeInsets.fromLTRB(16, 14, 16, 8),
          child: TextField(
            controller: _search,
            onChanged: _typed,
            textInputAction: TextInputAction.search,
            decoration: InputDecoration(
              hintText: 'اسم الضيف أو الجوال أو رقم الحجز',
              prefixIcon: const Icon(Icons.search_rounded),
              suffixIcon: _query.isEmpty
                  ? null
                  : IconButton(
                      tooltip: 'مسح البحث',
                      icon: const Icon(Icons.close_rounded),
                      onPressed: () {
                        _search.clear();
                        _show(query: '');
                      }),
            ),
          ),
        ),
        if (_query.isEmpty)
          FilterTabs(
              value: _tab,
              options: {'all': 'الكل', 'arrive': 'وصول اليوم', 'leave': 'مغادرة اليوم', if (manage) 'ezee': 'بانتظار eZee'},
              onChanged: (v) => _show(tab: v)),
        Expanded(
          child: ResourceList(
            key: ValueKey(base),
            path: base,
            padding: pagePadding.copyWith(bottom: 96),
            builder: (context, json) {
              final bookings = parseList(json, 'bookings', Booking.new);
              if (bookings.isEmpty) {
                return [
                  EmptyState(
                      icon: Icons.event_available_rounded,
                      title: _query.isNotEmpty
                          ? 'لا توجد نتائج للبحث'
                          : switch (_tab) { 'arrive' => 'لا وصول اليوم', 'leave' => 'لا مغادرة اليوم', 'ezee' => 'كل الحجوزات مسجلة في eZee', _ => 'لا توجد حجوزات بعد' })
                ];
              }
              return [
                ...spaced([for (final b in bookings) BookingCard(b, key: ValueKey(b.code))]),
                for (var page = 2; page <= _pages; page++) _MorePage('$base&page=$page', key: ValueKey(page)),
                if ((json['total'] as int) > _pages * 30)
                  Center(child: TextButton(onPressed: () => setState(() => _pages++), child: const Text('عرض حجوزات أقدم'))),
              ];
            },
          ),
        ),
      ]),
    );
  }
}

class _MorePage extends ConsumerWidget {
  const _MorePage(this.path, {super.key});
  final String path;
  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final value = ref.watch(resourceProvider(path));
    if (value.value case final loaded?) {
      return Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: spaced([for (final b in parseList(loaded.json, 'bookings', Booking.new)) BookingCard(b)]));
    }
    return value.hasError
        ? Padding(padding: const EdgeInsets.all(12), child: Text('${value.error}', textAlign: TextAlign.center, style: context.text.bodySmall))
        : const Padding(padding: EdgeInsets.all(16), child: Center(child: CircularProgressIndicator()));
  }
}

class BookingCard extends StatelessWidget {
  const BookingCard(this.b, {super.key});
  final Booking b;

  @override
  Widget build(BuildContext context) => AppCard(
        onTap: () => openBooking(context, b.code),
        dim: b.checkedOutAt != null || b.status == 'cancelled' || b.status == 'expired',
        child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
          Row(crossAxisAlignment: CrossAxisAlignment.start, children: [
            Expanded(child: Text(b.guestName, style: context.text.titleMedium)),
            const SizedBox(width: 8),
            StatusChip(bookingState(b), b.checkedOutAt != null ? context.colors.onSurfaceVariant : bookingTone(context, b)),
          ]),
          const SizedBox(height: 2),
          Text(b.place, style: context.text.bodyMedium),
          Text(stayText(b), style: context.text.bodySmall),
          const SizedBox(height: 10),
          Row(children: [
            Text(money(b.total), style: context.text.titleSmall),
            const SizedBox(width: 12),
            Expanded(
              child: Row(mainAxisAlignment: MainAxisAlignment.end, children: [
                if (b.rooms.isNotEmpty) ...[
                  const Icon(Icons.key_rounded, size: 17, color: Brand.brass),
                  const SizedBox(width: 4),
                  Flexible(child: Ltr(b.rooms.map((r) => r.number).join(', '), style: context.text.titleSmall)),
                  const SizedBox(width: 12),
                ],
                b.needsEzee ? StatusChip('eZee', context.tones.wait, icon: Icons.pending_rounded) : Flexible(child: Ltr(b.code, style: context.text.bodySmall)),
              ]),
            ),
          ]),
        ]),
      );
}
