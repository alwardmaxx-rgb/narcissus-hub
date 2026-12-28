import 'package:material_ui/material_ui.dart';

import '../core/models.dart';
import 'bookings.dart';
import 'menu.dart';
import 'orders.dart';
import 'payments.dart';
import 'requests.dart';
import 'rooms.dart';
import 'tasks.dart';

extension SectionUi on Section {
  String get label => switch (this) {
        Section.payments => 'الدفع',
        Section.bookings => 'الحجوزات',
        Section.orders => 'المطعم',
        Section.tasks => 'المهام',
        Section.requests => 'طلبات الغرف',
        Section.rooms => 'الغرف',
        Section.menu => 'المنيو',
      };

  IconData get icon => switch (this) {
        Section.payments => Icons.account_balance_wallet_rounded,
        Section.bookings => Icons.event_available_rounded,
        Section.orders => Icons.restaurant_rounded,
        Section.tasks => Icons.checklist_rounded,
        Section.requests => Icons.room_service_rounded,
        Section.rooms => Icons.meeting_room_rounded,
        Section.menu => Icons.menu_book_rounded,
      };

  Widget page() => switch (this) {
        Section.payments => const PaymentsPage(),
        Section.bookings => const BookingsPage(),
        Section.orders => const OrdersPage(),
        Section.tasks => const TasksPage(),
        Section.requests => const RequestsPage(),
        Section.rooms => const RoomsPage(),
        Section.menu => const MenuPage(),
      };
}
