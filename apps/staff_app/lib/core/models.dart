typedef Json = Map<String, dynamic>;

DateTime? _date(Object? v) => v is String && v.isNotEmpty ? DateTime.tryParse(v) : null;
List<T> _list<T>(Object? v, T Function(Json) f) => [for (final e in (v as List? ?? const [])) f((e as Map).cast<String, dynamic>())];

/// The parts of the hotel an employee may open. The names come from the server.
enum Section { payments, bookings, orders, tasks, requests, rooms, menu }

class StaffUser {
  StaffUser(this.json);
  final Json json;

  int get id => json['id'] as int;
  String get name => json['name'] as String;
  String get email => json['email'] as String;
  String get role => json['role'] as String;
  String get roleLabel => json['role_label'] as String;
  bool can(String ability) => (json['can'] as List).contains(ability);
  List<Section> get sections => [
        for (final key in json['sections'] as List)
          ...Section.values.where((s) => s.name == key),
      ];
}

class WaitingItem {
  WaitingItem(Json j)
      : key = j['key'] as String,
        type = j['type'] as String,
        title = j['title'] as String,
        body = j['body'] as String? ?? '',
        at = _date(j['at']);
  final String key, type, title, body;
  final DateTime? at;

  int get id => int.parse(key.split(':').last);
  Section get section => switch (type) {
        'payment' => Section.payments,
        'order' => Section.orders,
        'request' => Section.requests,
        'task' => Section.tasks,
        _ => Section.bookings,
      };
}

class Stat {
  Stat(Json j)
      : key = j['key'] as String,
        label = j['label'] as String,
        value = j['value'] as int,
        isMoney = j['money'] as bool;
  final String key, label;
  final int value;
  final bool isMoney;
}

class Occupancy {
  Occupancy(Json j)
      : name = j['name'] as String,
        used = j['used'] as int,
        units = j['units'] as int;
  final String name;
  final int used, units;
}

class HomeData {
  HomeData(Json j)
      : user = StaffUser((j['user'] as Map).cast()),
        counts = (j['counts'] as Map).cast<String, int>(),
        items = _list(j['items'], WaitingItem.new),
        stats = _list(j['stats'], Stat.new),
        occupancy = _list(j['occupancy'], Occupancy.new);
  final StaffUser user;
  final Map<String, int> counts;
  final List<WaitingItem> items;
  final List<Stat> stats;
  final List<Occupancy> occupancy;

  int waiting(Section s) => switch (s) {
        Section.payments => counts['payment'],
        Section.orders => counts['order'],
        Section.requests => counts['request'],
        Section.tasks => counts['task'],
        Section.bookings => counts['booking'],
        _ => 0,
      } ?? 0;
}

class RoomRef {
  RoomRef(Json j)
      : id = j['id'] as int,
        number = j['number'] as String,
        status = j['status'] as String?;
  final int id;
  final String number;
  final String? status;
}

class Booking {
  Booking(Json j)
      : code = j['code'] as String,
        guestName = j['guest_name'] as String,
        guestPhone = j['guest_phone'] as String,
        status = j['status'] as String,
        statusLabel = j['status_label'] as String,
        facility = j['facility'] as String,
        quantity = j['quantity'] as int,
        guests = j['guests'] as int,
        nightly = j['nightly'] as bool,
        start = DateTime.parse(j['start_date'] as String),
        end = DateTime.parse(j['end_date'] as String),
        total = j['total'] as int,
        paid = j['amount_paid'] as int,
        ezee = j['ezee'] as String?,
        checkedInAt = _date(j['checked_in_at']),
        checkedOutAt = _date(j['checked_out_at']),
        rooms = _list(j['rooms'], RoomRef.new);
  final String code, guestName, guestPhone, status, statusLabel, facility;
  final int quantity, guests, total, paid;
  final bool nightly;
  final DateTime start, end;
  final String? ezee;
  final DateTime? checkedInAt, checkedOutAt;
  final List<RoomRef> rooms;

  bool get confirmed => status == 'confirmed';
  bool get needsEzee => confirmed && ezee == null;
  int get nightCount => DateTime.utc(end.year, end.month, end.day).difference(DateTime.utc(start.year, start.month, start.day)).inDays;
  String get place => quantity > 1 ? '$facility ×$quantity' : facility;
}

class BookingPayment {
  BookingPayment(Json j)
      : wallet = j['wallet'] as String,
        ref = j['ref'] as String?,
        amount = j['amount'] as int,
        status = j['status'] as String,
        reviewer = j['reviewer'] as String?,
        rejectReason = j['reject_reason'] as String?;
  final String wallet, status;
  final String? ref, reviewer, rejectReason;
  final int amount;
}

class BookingDetail extends Booking {
  BookingDetail(super.j)
      : source = j['source'] as String,
        notes = j['notes'] as String?,
        billTotal = j['bill_total'] as int,
        remaining = j['remaining'] as int,
        dueNow = j['due_now'] as int? ?? 0,
        canConfirm = j['can_confirm'] == true,
        arrivalTime = j['arrival_time'] as String?,
        precheckin = j['precheckin'] as bool,
        live = j['live'] as bool,
        payments = _list(j['payments'], BookingPayment.new),
        charges = _list(j['charges'], (c) => (description: c['description'] as String, amount: c['amount'] as int)),
        freeRooms = _list(j['free_rooms'], RoomRef.new);
  final String source;
  final String? notes, arrivalTime;
  final int billTotal, remaining, dueNow;
  final bool precheckin, live, canConfirm;
  final List<BookingPayment> payments;
  final List<({String description, int amount})> charges;
  final List<RoomRef> freeRooms;
}

class Facility {
  Facility(Json j)
      : id = j['id'] as int,
        name = j['name'] as String,
        price = j['price'] as int,
        priceUnit = j['price_unit'] as String;
  final int id, price;
  final String name, priceUnit;

  bool get nightly => priceUnit == 'night';
  String get unitLabel => switch (priceUnit) { 'night' => 'لليلة', 'day' => 'لليوم', _ => 'للشخص' };
}

class PaymentReview {
  PaymentReview(Json j)
      : id = j['id'] as int,
        wallet = j['wallet'] as String,
        ref = j['ref'] as String,
        payerPhone = j['payer_phone'] as String?,
        amount = j['amount'] as int,
        due = j['due'] as int,
        status = j['status'] as String,
        booking = j['booking'] as String,
        guestName = j['guest_name'] as String,
        facility = j['facility'] as String,
        reviewer = j['reviewer'] as String?,
        rejectReason = j['reject_reason'] as String?,
        at = _date(j['at']),
        reviewedAt = _date(j['reviewed_at']);
  final int id, amount, due;
  final String wallet, ref, status, booking, guestName, facility;
  final String? payerPhone, reviewer, rejectReason;
  final DateTime? at, reviewedAt;
}

class LineItem {
  LineItem(Json j)
      : name = j['name'] as String,
        quantity = (j['quantity'] as num).toInt();
  final String name;
  final int quantity;
}

class FoodOrder {
  FoodOrder(Json j)
      : code = j['code'] as String,
        status = j['status'] as String,
        statusLabel = j['status_label'] as String,
        next = (j['next'] as List).cast<String>(),
        locationType = j['location_type'] as String,
        location = j['location'] as String?,
        guestName = j['guest_name'] as String,
        guestPhone = j['guest_phone'] as String?,
        notes = j['notes'] as String?,
        total = j['total'] as int,
        handler = j['handler'] as String?,
        cancelReason = j['cancel_reason'] as String?,
        at = _date(j['at']),
        items = _list(j['items'], LineItem.new);
  final String code, status, statusLabel, locationType, guestName;
  final String? location, guestPhone, notes, handler, cancelReason;
  final List<String> next;
  final int total;
  final DateTime? at;
  final List<LineItem> items;

  bool get open => next.isNotEmpty;
  int get step => const {'new': 1, 'preparing': 2, 'on_the_way': 3, 'delivered': 4}[status] ?? 0;
}

class RoomRequest {
  RoomRequest(Json j)
      : id = j['id'] as int,
        type = j['type'] as String,
        typeLabel = j['type_label'] as String,
        status = j['status'] as String,
        statusLabel = j['status_label'] as String,
        deskOnly = j['desk_only'] as bool,
        room = j['room'] as String?,
        facility = j['facility'] as String?,
        guestName = j['guest_name'] as String?,
        total = j['total'] as int,
        notes = j['notes'] as String?,
        staffNote = j['staff_note'] as String?,
        handler = j['handler'] as String?,
        at = _date(j['at']),
        items = _list(j['items'], LineItem.new);
  final int id, total;
  final String type, typeLabel, status, statusLabel;
  final bool deskOnly;
  final String? room, facility, guestName, notes, staffNote, handler;
  final DateTime? at;
  final List<LineItem> items;

  bool get open => status == 'new' || status == 'in_progress';
}

class StaffTask {
  StaffTask(Json j)
      : id = j['id'] as int,
        type = j['type'] as String,
        typeLabel = j['type_label'] as String,
        title = j['title'] as String,
        notes = j['notes'] as String?,
        status = j['status'] as String,
        statusLabel = j['status_label'] as String,
        room = j['room'] as String?,
        assigneeId = j['assignee_id'] as int?,
        assignee = j['assignee'] as String?,
        due = DateTime.parse(j['due_date'] as String),
        arrival = _date(j['arrival']),
        guests = j['guests'] as int?,
        doneAt = _date(j['done_at']);
  final int id;
  final String type, typeLabel, title, status, statusLabel;
  final String? notes, room, assignee;
  final int? assigneeId, guests;
  final DateTime due;
  final DateTime? arrival, doneAt;

  bool get open => status == 'open' || status == 'in_progress';
  bool get late {
    final now = DateTime.now();
    return open && due.isBefore(DateTime(now.year, now.month, now.day));
  }
}

class Named {
  Named(Json j)
      : id = j['id'] as int,
        name = (j['name'] ?? j['number']) as String;
  final int id;
  final String name;
}

class BoardRoom {
  BoardRoom(Json j)
      : id = j['id'] as int,
        number = j['number'] as String,
        status = j['status'] as String,
        statusLabel = j['status_label'] as String,
        busyUntil = _date(j['busy_until']),
        nextArrival = _date(j['next_arrival']);
  final int id;
  final String number, status, statusLabel;
  final DateTime? busyUntil, nextArrival;
}

class RoomBoard {
  RoomBoard(Json j)
      : statuses = (j['statuses'] as Map).cast<String, String>(),
        facilities = _list(j['facilities'], (f) => (name: f['name'] as String, rooms: _list(f['rooms'], BoardRoom.new)));
  final Map<String, String> statuses;
  final List<({String name, List<BoardRoom> rooms})> facilities;
}

class MenuEntry {
  MenuEntry(Json j)
      : id = j['id'] as int,
        name = j['name'] as String,
        price = j['price'] as int?,
        available = j['available'] as bool,
        image = j['image'] as String?;
  final int id;
  final String name;
  final int? price;
  final bool available;
  final String? image;
}

class MenuGroup {
  MenuGroup(Json j)
      : name = j['name'] as String,
        items = _list(j['items'], MenuEntry.new);
  final String name;
  final List<MenuEntry> items;
}

List<T> parseList<T>(Json json, String key, T Function(Json) f) => _list(json[key], f);
