import 'dart:math';

import 'api.dart';
import 'format.dart';
import 'models.dart';

/// Sample data on the phone, in the shapes the server sends. Buttons work, nothing leaves the phone.
class DemoApi implements StaffApi {
  DemoApi(this.role);
  final String role;

  static const roles = {
    'accountant': 'المحاسب',
    'reception': 'الاستقبال',
    'restaurant': 'المطعم والكافيتريا',
    'housekeeping': 'عامل نظافة',
    'room_service': 'خدمة الغرف',
  };
  static const _names = {
    'accountant': 'أمين الشامي',
    'reception': 'سارة العمري',
    'restaurant': 'نبيل الحداد',
    'housekeeping': 'صالح الريمي',
    'room_service': 'ماجد القاضي',
  };
  static const _sections = {
    'accountant': ['payments', 'bookings'],
    'reception': ['bookings', 'orders', 'requests', 'rooms'],
    'restaurant': ['orders', 'menu'],
    'housekeeping': ['tasks', 'requests', 'rooms'],
    'room_service': ['requests'],
  };
  static const _can = {
    'accountant': ['payments.review'],
    'reception': ['bookings.manage', 'orders.manage', 'requests.handle', 'staff.app', 'tasks.assign'],
    'restaurant': ['orders.manage', 'menu.manage'],
    'housekeeping': ['staff.app', 'requests.handle'],
    'room_service': ['requests.handle'],
  };
  static const _roomStatuses = {'ready': 'جاهزة', 'dirty': 'تحتاج تنظيف', 'cleaning': 'قيد التنظيف', 'maintenance': 'صيانة'};
  static const _orderLabels = {'new': 'جديد', 'preparing': 'قيد التحضير', 'on_the_way': 'في الطريق إليك', 'delivered': 'تم التسليم', 'cancelled': 'ملغي'};
  static const _orderNext = {
    'new': ['preparing', 'cancelled'],
    'preparing': ['on_the_way', 'delivered', 'cancelled'],
    'on_the_way': ['delivered'],
    'delivered': <String>[],
    'cancelled': <String>[],
  };

  StaffUser get user => StaffUser(_user);
  Json get _user => {
        'id': 1,
        'name': _names[role],
        'email': '$role@demo.test',
        'role': role,
        'role_label': roles[role],
        'sections': _sections[role],
        'can': _can[role],
      };
  bool _may(String ability) => _can[role]!.contains(ability);

  static String _day(int offset) {
    final now = DateTime.now();
    return isoDate(DateTime(now.year, now.month, now.day + offset));
  }

  static String _ago(int minutes) => DateTime.now().subtract(Duration(minutes: minutes)).toIso8601String();
  static String get _now => DateTime.now().toIso8601String();

  late final List<Json> _facilities = [
    _facility(1, 'غرفة مزدوجة', 25000, 'night', 12),
    _facility(2, 'جناح ملكي', 60000, 'night', 4),
    _facility(3, 'شقة عائلية', 45000, 'night', 6),
    _facility(4, 'قاعة الأفراح', 400000, 'day', 1),
    _facility(5, 'المسبح', 3000, 'person', 60),
  ];
  static Json _facility(int id, String name, int price, String unit, int units) => {'id': id, 'name': name, 'price': price, 'price_unit': unit, 'units': units};

  late final List<Json> _rooms = [
    for (final (i, (number, facility, status, until, next)) in [
      ('101', 1, 'ready', null, 0),
      ('102', 1, 'ready', 2, null),
      ('103', 1, 'dirty', null, 1),
      ('104', 1, 'cleaning', null, null),
      ('105', 1, 'ready', 1, 3),
      ('106', 1, 'ready', null, null),
      ('201', 2, 'ready', 3, null),
      ('202', 2, 'ready', null, 2),
      ('301', 3, 'ready', 0, null),
      ('302', 3, 'maintenance', null, null),
    ].indexed)
      {
        'id': i + 1,
        'number': number,
        'facility_id': facility,
        'status': status,
        'busy_until': until == null ? null : _day(until),
        'next_arrival': next == null || next == 0 ? null : _day(next),
      },
  ];

  late final List<Json> _bookings = [
    _booking('NRC-4821', 'خالد المقطري', '770000101', 1, 0, 2, paid: 25000, payment: 'جوالي', ref: '5582017', time: '4:00 م'),
    _booking('NRC-4818', 'أم عبدالله الصنعاني', '770000102', 2, 0, 3, paid: 180000, payment: 'كريمي', ref: '88104562', ezee: '20931'),
    _booking('NRC-4822', 'ياسر الحكيمي', '770000103', 3, 2, 4, status: 'under_review', payment: 'ون كاش', ref: '7729310044', amount: 45000),
    _booking('NRC-4823', 'منى الأهدل', '770000104', 1, 1, 2, status: 'under_review', payment: 'جوالي', ref: '5582196', amount: 20000),
    _booking('NRC-4809', 'فهد باوزير', '770000105', 3, -3, 0, paid: 135000, payment: 'كريمي', ref: '88103377', ezee: '20917', inRoom: ['301']),
    _booking('NRC-4812', 'رنا الإرياني', '770000106', 1, -1, 2, paid: 50000, payment: 'جوالي', ref: '5581888', ezee: '20922', inRoom: ['102']),
    _booking('NRC-4824', 'عائلة الكبسي', '770000107', 4, 9, 9, status: 'pending_payment'),
  ];

  Json _booking(String code, String name, String phone, int facility, int from, int to,
      {String status = 'confirmed', int paid = 0, int? amount, String? payment, String? ref, String? ezee, String? time, List<String> inRoom = const []}) {
    final f = _facilities[facility - 1];
    return {
      'code': code,
      'guest_name': name,
      'guest_phone': phone,
      'status': status,
      'status_label': _bookingLabel(status),
      'facility': f['name'],
      'facility_id': facility,
      'quantity': 1,
      'guests': facility == 4 ? 250 : 2,
      'nightly': f['price_unit'] == 'night',
      'start_date': _day(from),
      'end_date': _day(to),
      'total': (f['price'] as int) * max(1, to - from),
      'amount_paid': paid,
      'ezee': ezee,
      'checked_in_at': inRoom.isEmpty ? null : _ago(60 * 24 * -from),
      'checked_out_at': null,
      'rooms': [for (final r in _rooms) if (inRoom.contains(r['number'])) r],
      'source': 'الموقع',
      'notes': null,
      'arrival_time': time,
      'precheckin': time != null,
      'payments': [
        if (payment != null)
          {'wallet': payment, 'ref': ref, 'amount': amount ?? paid, 'status': status == 'confirmed' ? 'verified' : 'submitted', 'reviewer': status == 'confirmed' ? 'أمين الشامي' : null, 'reject_reason': null},
      ],
      'charges': <Json>[],
    };
  }

  static String _bookingLabel(String s) => const {'confirmed': 'مؤكد', 'pending_payment': 'بانتظار الدفع', 'under_review': 'بانتظار مراجعة الدفع', 'awaiting_confirmation': 'بانتظار التأكيد', 'cancelled': 'ملغي'}[s]!;

  late final List<Json> _payments = [
    _payment(1, 'ون كاش', '7729310044', 'NRC-4822', 45000, 45000, 4),
    _payment(2, 'جوالي', '5582196', 'NRC-4823', 20000, 25000, 17),
    _payment(3, 'كريمي', '88104562', 'NRC-4818', 180000, 0, 130, done: true),
    _payment(4, 'جوالي', '5582017', 'NRC-4821', 25000, 0, 190, done: true),
  ];
  Json _payment(int id, String wallet, String ref, String code, int amount, int due, int minutes, {bool done = false}) {
    final b = _find(_bookings, 'code', code);
    return {
      'id': id, 'wallet': wallet, 'ref': ref, 'payer_phone': b['guest_phone'], 'amount': amount, 'due': due,
      'status': done ? 'verified' : 'submitted', 'booking': code, 'guest_name': b['guest_name'], 'facility': b['facility'],
      'reviewer': done ? 'أمين الشامي' : null, 'reject_reason': null, 'at': _ago(minutes), 'reviewed_at': done ? _ago(minutes - 15) : null, //
    };
  }

  late final List<Json> _orders = [
    _order('M-311', 'new', 'room', '201', 'أم عبدالله', 2, [('بيتزا دجاج كبير', 1, 6500), ('شاورما صحن', 2, 3000)], notes: 'بدون بصل لو سمحتم'),
    _order('M-310', 'preparing', 'table', '7', 'أحمد', 11, [('فاهيتا', 2, 5500), ('تشيز كيك', 1, 2500)], handler: 'نبيل الحداد'),
    _order('M-309', 'on_the_way', 'room', '102', 'رنا الإرياني', 24, [('كلوب ساندويتش', 1, 4000)], handler: 'نبيل الحداد'),
    _order('M-308', 'delivered', 'room', '301', 'فهد باوزير', 95, [('بروست 4 قطع', 2, 4500), ('برجر لحم', 1, 3500)], handler: 'نبيل الحداد'),
  ];
  Json _order(String code, String status, String type, String? where, String guest, int minutes, List<(String, int, int)> items, {String? notes, String? handler}) => {
        'code': code, 'status': status, 'location_type': type, 'location': where, 'guest_name': guest, 'guest_phone': '770000120', 'notes': notes,
        'total': items.fold<int>(0, (sum, i) => sum + i.$2 * i.$3), 'handler': handler, 'cancel_reason': null, 'at': _ago(minutes),
        'items': [for (final (name, quantity, _) in items) {'name': name, 'quantity': quantity}], //
      };

  late final List<Json> _requests = [
    _request(1, 'housekeeping', 'مناشف وتنظيف', 'new', '102', 'رنا الإرياني', 3, items: [('مناشف إضافية', 2)]),
    _request(2, 'late_checkout', 'تأخير المغادرة', 'new', '301', 'فهد باوزير', 9, notes: 'حتى الساعة 4 عصراً', total: 10000),
    _request(3, 'maintenance', 'صيانة', 'in_progress', '105', 'علي النهاري', 26, notes: 'المكيف لا يبرّد', handler: 'ماجد القاضي'),
    _request(4, 'housekeeping', 'مناشف وتنظيف', 'delivered', '201', 'أم عبدالله الصنعاني', 140, items: [('تنظيف الغرفة', 1)], handler: 'صالح الريمي'),
  ];
  Json _request(int id, String type, String label, String status, String room, String guest, int minutes,
          {List<(String, int)> items = const [], String? notes, String? handler, int total = 0}) =>
      {
        'id': id, 'type': type, 'type_label': label, 'status': status, 'desk_only': type == 'extend' || type == 'late_checkout', 'room': room,
        'facility': null, 'guest_name': guest, 'items': [for (final (name, quantity) in items) {'name': name, 'quantity': quantity}],
        'total': total, 'notes': notes, 'staff_note': null, 'handler': handler, 'at': _ago(minutes), //
      };
  static String _requestLabel(Json r) => switch (r['status']) {
        'new' => 'تم الاستلام',
        'in_progress' => 'قيد التنفيذ',
        'delivered' => r['desk_only'] == true ? 'تمت الموافقة' : (r['type'] == 'maintenance' ? 'تم الإصلاح' : 'تم التوصيل'),
        _ => r['desk_only'] == true ? 'غير متاح' : 'تعذّر التنفيذ',
      };

  late final List<Json> _tasks = [
    _task(1, 'prepare', 'تجهيز الغرفة 101', '101', 0, arrival: 0, guests: 2),
    _task(2, 'clean', 'تنظيف بعد المغادرة', '103', 0),
    _task(3, 'clean', 'تنظيف بعد المغادرة', '104', 0, status: 'in_progress'),
    _task(4, 'other', 'تبديل ورد الاستقبال', null, -1),
    _task(5, 'prepare', 'تجهيز الجناح 202', '202', 2, arrival: 2, guests: 4),
  ];
  Json _task(int id, String type, String title, String? room, int due, {String status = 'open', int? arrival, int? guests}) => {
        'id': id, 'type': type, 'type_label': const {'prepare': 'تجهيز لضيف قادم', 'clean': 'تنظيف بعد الخروج', 'other': 'مهمة'}[type], 'title': title,
        'notes': null, 'status': status, 'room': room, 'assignee_id': null, 'assignee': status == 'open' ? null : 'صالح الريمي', 'due_date': _day(due),
        'arrival': arrival == null ? null : _day(arrival), 'guests': guests, 'done_at': null, //
      };

  late final List<Json> _menu = [
    _group('الوجبات الرئيسية', [
      ('بيتزا دجاج كبير', 6500, 'chicken-pizza-l'),
      ('فاهيتا', 5500, 'fajita'),
      ('بروست 4 قطع', 4500, 'broast-4-pcs'),
      ('شاورما صحن', 3000, 'shawarma-plate'),
    ], 1),
    _group('الساندويتشات', [('برجر لحم', 3500, 'beef-burger'), ('كلوب ساندويتش', 4000, 'club-sandwich'), ('تورتيلا', 2800, 'tortilla')], 10),
    _group('الحلويات', [('تشيز كيك', 2500, 'cheesecake')], 20),
  ];
  static Json _group(String name, List<(String, int, String)> items, int from) => {
        'name': name,
        'items': [
          for (final (i, (n, price, image)) in items.indexed) <String, dynamic>{'id': from + i, 'name': n, 'price': price, 'available': n != 'تورتيلا', 'image': 'assets/demo/$image.jpg'},
        ],
      };

  static Json _find(List<Json> list, String key, Object value) => list.firstWhere((e) => e[key] == value);
  static Never _refuse(String message) => throw ApiException(message, status: 422);

  @override
  Future<({String token, StaffUser user})> login(String email, String password, String device) async => (token: 'demo', user: user);

  @override
  Future<void> logout() async {}

  @override
  Future<Loaded> get(String path) async {
    final uri = Uri.parse(path);
    final q = uri.queryParameters;
    final json = switch (uri.pathSegments) {
      ['home'] => _home(),
      ['bookings', 'options'] => {'facilities': _facilities},
      ['bookings', final code] => {'booking': _detail(_find(_bookings, 'code', code))},
      ['bookings'] => _bookingList(q),
      ['quote'] => _quote(int.parse(q['facility_id']!), q['start_date']!, q['end_date']!, int.parse(q['quantity']!), int.parse(q['guests']!)),
      ['payments'] => {'payments': _payments.where((p) => p['status'] == (q['show'] == 'pending' ? 'submitted' : q['show'])).toList(), 'pending': 0},
      ['orders'] => {
          'orders': [
            for (final o in _orders)
              if (q['show'] != 'open' || _orderNext[o['status']]!.isNotEmpty) {...o, 'status_label': _orderLabels[o['status']], 'next': _orderNext[o['status']]},
          ],
          'today_total': _delivered,
        },
      ['menu'] => {'categories': _menu},
      ['requests'] => {
          'requests': [
            for (final r in _visibleRequests)
              if ((q['show'] == 'open') == _openRequest(r)) {...r, 'status_label': _requestLabel(r)},
          ],
        },
      ['tasks'] => {
          'tasks': [
            for (final t in _tasks)
              if (switch (q['day']) {
                'done' => t['status'] == 'done',
                'upcoming' => t['status'] != 'done' && (t['due_date'] as String).compareTo(_day(0)) > 0,
                _ => t['status'] != 'done' && (t['due_date'] as String).compareTo(_day(0)) <= 0,
              })
                {...t, 'status_label': const {'open': 'جديدة', 'in_progress': 'قيد التنفيذ', 'done': 'منجزة'}[t['status']]},
          ],
          'workers': [],
          'rooms': [],
        },
      ['rooms'] => {
          'statuses': _roomStatuses,
          'facilities': [
            for (final f in _facilities.take(3))
              {
                'name': f['name'],
                'rooms': [for (final r in _rooms) if (r['facility_id'] == f['id']) {...r, 'status_label': _roomStatuses[r['status']]}],
              },
          ],
        },
      _ => _refuse('غير موجود في وضع التجربة.'),
    };
    return Loaded(json, DateTime.now());
  }

  static bool _openRequest(Json r) => r['status'] == 'new' || r['status'] == 'in_progress';
  Iterable<Json> get _visibleRequests => _requests.where((r) => _may('bookings.manage') || r['desk_only'] != true);
  int get _delivered => _orders.where((o) => o['status'] == 'delivered').fold(0, (sum, o) => sum + (o['total'] as int));

  Json _home() {
    final sections = _sections[role]!;
    final items = <Json>[
      if (_may('payments.review'))
        for (final p in _payments)
          if (p['status'] == 'submitted')
            {'key': 'payment:${p['id']}', 'type': 'payment', 'title': 'دفعة جديدة للمراجعة', 'body': '${p['wallet']} · ${money(p['amount'] as int)} · حجز ${p['booking']}', 'at': p['at']},
      if (_may('orders.manage'))
        for (final (i, o) in _orders.indexed)
          if (o['status'] == 'new')
            {
              'key': 'order:$i',
              'type': 'order',
              'title': 'طلب جديد · غرفة ${o['location']}',
              'body': [for (final l in o['items'] as List) '${l['quantity']}× ${l['name']}'].join('، '),
              'at': o['at'],
            },
      if (_may('requests.handle'))
        for (final r in _visibleRequests)
          if (r['status'] == 'new')
            {
              'key': 'request:${r['id']}',
              'type': 'request',
              'title': 'غرفة ${r['room']}: ${r['type_label']}',
              'body': r['notes'] ?? [for (final l in r['items'] as List) '${l['quantity']}× ${l['name']}'].join('، '),
              'at': r['at'],
            },
      if (sections.contains('tasks'))
        for (final t in _tasks)
          if (t['status'] == 'open' && (t['due_date'] as String).compareTo(_day(1)) <= 0) {'key': 'task:${t['id']}', 'type': 'task', 'title': 'مهمة جديدة', 'body': t['title'], 'at': null},
      if (_may('bookings.manage'))
        for (final (i, b) in _bookings.indexed)
          if (b['status'] == 'confirmed' && b['ezee'] == null)
            {'key': 'booking:$i', 'type': 'booking', 'title': 'حجز مؤكد · ${b['code']}', 'body': '${b['guest_name']} · ${b['facility']} (بانتظار eZee)', 'at': _ago(35)},
    ];
    final counts = <String, int>{};
    for (final i in items) {
      counts.update(i['type'] as String, (n) => n + 1, ifAbsent: () => 1);
    }
    Json stat(String key, String label, int value, [bool isMoney = false]) => {'key': key, 'label': label, 'value': value, 'money': isMoney};
    final verified = _payments.where((p) => p['status'] == 'verified').fold(0, (sum, p) => sum + (p['amount'] as int));
    bool confirmed(Json b) => b['status'] == 'confirmed';
    return {
      'user': _user,
      'counts': counts,
      'items': items,
      'stats': [
        if (_may('payments.review')) ...[stat('revenue_today', 'مقبوضات اليوم', verified, true), stat('revenue_month', 'مقبوضات الشهر', 3840000 + verified, true)],
        if (_may('bookings.manage')) ...[
          stat('arrivals', 'وصول اليوم', _bookings.where((b) => confirmed(b) && b['start_date'] == _day(0)).length),
          stat('departures', 'مغادرة اليوم', _bookings.where((b) => confirmed(b) && b['end_date'] == _day(0) && b['checked_out_at'] == null).length),
        ],
        if (_may('orders.manage')) ...[
          stat('orders_open', 'طلبات مفتوحة', _orders.where((o) => _orderNext[o['status']]!.isNotEmpty).length),
          stat('orders_total', 'مبيعات المطعم اليوم', _delivered, true),
        ],
        if (sections.contains('tasks')) ...[
          stat('tasks_open', 'مهام اليوم', _tasks.where((t) => t['status'] != 'done' && (t['due_date'] as String).compareTo(_day(0)) <= 0).length),
          stat('tasks_done', 'أُنجزت اليوم', _tasks.where((t) => t['status'] == 'done').length),
        ],
        if (_may('requests.handle')) stat('requests_open', 'طلبات غرف مفتوحة', _visibleRequests.where(_openRequest).length),
        if (_may('staff.app')) stat('rooms_dirty', 'غرف تحتاج تنظيف', _rooms.where((r) => r['status'] == 'dirty' || r['status'] == 'cleaning').length),
      ],
      'occupancy': _may('bookings.manage')
          ? [
              for (final (name, used, units) in const [('غرفة مزدوجة', 9, 12), ('جناح ملكي', 2, 4), ('شقة عائلية', 4, 6)]) {'name': name, 'used': used, 'units': units},
            ]
          : [],
    };
  }

  Json _bookingList(Map<String, String> q) {
    final term = q['q'] ?? '';
    final list = _bookings.where((b) {
      if (term.isNotEmpty) return [b['code'], b['guest_name'], b['guest_phone']].any((v) => (v as String).toLowerCase().contains(term.toLowerCase()));
      return switch (q['tab']) {
        'arrive' => b['status'] == 'confirmed' && b['start_date'] == _day(0),
        'leave' => b['status'] == 'confirmed' && b['end_date'] == _day(0) && b['checked_out_at'] == null,
        'ezee' => b['status'] == 'confirmed' && b['ezee'] == null,
        _ => true,
      };
    }).toList();
    return {'bookings': list, 'page': 1, 'more': false, 'total': list.length};
  }

  Json _detail(Json b) {
    final live = b['status'] != 'cancelled' && b['checked_out_at'] == null;
    final bill = (b['total'] as int) + (b['charges'] as List).fold<int>(0, (sum, c) => sum + (c['amount'] as int));
    return {
      ...b,
      'bill_total': bill,
      'remaining': max(0, bill - (b['amount_paid'] as int)),
      'live': live,
      'due_now': (b['total'] as int) ~/ 2,
      'can_confirm': live && b['status'] != 'confirmed',
      'free_rooms': live && _may('bookings.manage')
          ? [for (final r in _rooms) if (r['facility_id'] == b['facility_id'] && (r['busy_until'] == null || (b['rooms'] as List).contains(r))) r]
          : [],
    };
  }

  Json _quote(int facility, String start, String end, int quantity, int guests) {
    final f = _find(_facilities, 'id', facility);
    final days = max(1, DateTime.parse(end).difference(DateTime.parse(start)).inHours ~/ 23);
    final total = (f['price'] as int) * (f['price_unit'] == 'person' ? guests : days * quantity);
    return {'available': quantity <= (f['units'] as int), 'total': total, 'due_now': total ~/ 2};
  }

  @override
  Future<Json> post(String path, [Json body = const {}]) async {
    // Long enough to see the button working.
    await Future<void>.delayed(const Duration(milliseconds: 250));
    switch (path.substring(1).split('/')) {
      case ['payments', final id, final action]:
        final p = _find(_payments, 'id', int.parse(id));
        final b = _find(_bookings, 'code', p['booking'] as String);
        final line = (b['payments'] as List).last as Json;
        p.addAll({'status': action == 'approve' ? 'verified' : 'rejected', 'reviewer': _names[role], 'reviewed_at': _now, 'reject_reason': body['reason']});
        if (action == 'reject') {
          line.addAll({'status': 'rejected', 'reject_reason': body['reason']});
          b.addAll({'status': 'pending_payment', 'status_label': _bookingLabel('pending_payment')});
          return {'message': 'تم رفض الدفعة وإبلاغ الزائر.'};
        }
        final amount = body['actual_amount'] as int;
        p['amount'] = amount;
        line.addAll({'status': 'verified', 'amount': amount, 'reviewer': _names[role]});
        b['amount_paid'] = (b['amount_paid'] as int) + amount;
        if (amount < (p['due'] as int)) return {'message': 'تم تأكيد الدفعة للحجز ${b['code']}.'};
        b.addAll({'status': 'awaiting_confirmation', 'status_label': _bookingLabel('awaiting_confirmation')});
        return {'message': 'تم تأكيد الدفعة للحجز ${b['code']}. الحجز الآن بانتظار تأكيد الاستقبال أو الإدارة.'};

      case ['orders', final code]:
        final o = _find(_orders, 'code', code);
        if (!_orderNext[o['status']]!.contains(body['status'])) _refuse('تغيّرت حالة الطلب.');
        o.addAll({'status': body['status'], 'handler': _names[role], 'cancel_reason': body['reason']});
        return {'message': 'الطلب $code: ${_orderLabels[body['status']]}.'};

      case ['menu', final id]:
        final item = _menu.expand((g) => (g['items'] as List).cast<Json>()).firstWhere((i) => i['id'] == int.parse(id))..addAll(body);
        return {'message': '${item['name']}: تم الحفظ.'};

      case ['requests', final id]:
        final r = _find(_requests, 'id', int.parse(id))..addAll({...body, 'handler': _names[role]});
        return {'message': 'تم تحديث الطلب: ${_requestLabel(r)}'};

      case ['tasks', final id, final action]:
        final t = _find(_tasks, 'id', int.parse(id));
        t.addAll({'status': action == 'start' ? 'in_progress' : 'done', 'assignee': _names[role], if (action == 'done') 'done_at': _now});
        if (action == 'done' && t['room'] != null) _find(_rooms, 'number', t['room'] as String)['status'] = 'ready';
        return {'message': action == 'start' ? 'بدأت المهمة.' : 'أُنجزت المهمة.'};

      case ['rooms', final id, 'status']:
        final r = _find(_rooms, 'id', int.parse(id))..addAll(body);
        return {'message': 'الغرفة ${r['number']}: ${_roomStatuses[r['status']]}'};

      case ['bookings']:
        return _book(body);

      case ['bookings', final code, final action]:
        final b = _find(_bookings, 'code', code);
        final message = _change(b, action, body);
        return {'message': message, 'booking': _detail(b)};
    }
    _refuse('هذه الخطوة غير متاحة في وضع التجربة.');
  }

  String _change(Json b, String action, Json body) {
    switch (action) {
      case 'checkin':
        b['checked_in_at'] = _now;
        return 'تم تسجيل الدخول وأُرسلت للضيف رسالة الترحيب.';
      case 'checkout':
        b['checked_out_at'] = _now;
        for (final r in b['rooms'] as List) {
          (r as Json).addAll({'status': 'dirty', 'busy_until': null});
        }
        return 'تم تسجيل الخروج ووصلت مهمة التنظيف للطاقم.';
      case 'ezee':
        b['ezee'] = body['ezee_reservation_no'];
        return 'تم حفظ رقم eZee.';
      case 'cash':
        b['amount_paid'] = (b['amount_paid'] as int) + (body['amount'] as int);
        (b['payments'] as List).add({'wallet': 'نقداً في الاستقبال', 'ref': null, 'amount': body['amount'], 'status': 'verified', 'reviewer': _names[role], 'reject_reason': null});
        if (b['status'] != 'confirmed') b.addAll({'status': 'awaiting_confirmation', 'status_label': _bookingLabel('awaiting_confirmation')});
        return 'تم تسجيل الدفعة النقدية.';
      case 'confirm':
        b.addAll({'status': 'confirmed', 'status_label': _bookingLabel('confirmed')});
        return 'تم تأكيد الحجز وإبلاغ الزائر.';
      case 'charge':
        (b['charges'] as List).add(body);
        return 'أُضيف المبلغ إلى فاتورة الغرفة.';
      case 'rooms':
        b['rooms'] = [for (final r in _rooms) if ((body['rooms'] as List).contains(r['id'])) r];
        return 'تم تحديث الغرف المحجوزة.';
      default:
        b.addAll({'status': 'cancelled', 'status_label': _bookingLabel('cancelled'), 'notes': 'إلغاء: ${body['reason']}'});
        return 'تم إلغاء الحجز وإبلاغ الزائر.';
    }
  }

  Json _book(Json body) {
    final quote = _quote(body['facility_id'] as int, body['start_date'] as String, body['end_date'] as String, body['quantity'] as int, body['guests'] as int);
    if (quote['available'] != true) _refuse('غير متاح في هذه التواريخ.');
    final mode = body['payment_mode'];
    final b = _booking('NRC-${4825 + _bookings.length}', body['guest_name'] as String, body['guest_phone'] as String, body['facility_id'] as int, 0, 0,
        status: mode == 'hold' ? 'pending_payment' : 'confirmed', paid: body['cash_amount'] as int? ?? 0, payment: mode == 'cash' ? 'نقداً في الاستقبال' : null)
      ..addAll({
        'start_date': body['start_date'],
        'end_date': body['end_date'],
        'quantity': body['quantity'],
        'guests': body['guests'],
        'total': quote['total'],
        'notes': body['notes'],
        'source': body['source'] == 'phone' ? 'هاتف' : 'الاستقبال',
      });
    _bookings.insert(0, b);
    return {
      'message': switch (mode) {
        'hold' => 'تم الحجز المؤقت وأُرسلت للزائر رسالة بأرقام المحافظ.',
        'cash' => 'تم الحجز وتسجيل الدفعة النقدية وتأكيده.',
        _ => 'تم تأكيد الحجز، والدفع عند الوصول.',
      },
      'booking': _detail(b),
    };
  }
}
