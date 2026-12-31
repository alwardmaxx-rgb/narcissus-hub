import 'package:flutter_test/flutter_test.dart';
import 'package:narcissus_staff/core/demo_api.dart';
import 'package:narcissus_staff/core/models.dart';

void main() {
  test('every button works on the sample data', () async {
    final reception = DemoApi('reception');
    Future<BookingDetail> booking(String code) async => BookingDetail((await reception.get('/bookings/$code')).json['booking'] as Json);
    await reception.post('/bookings/NRC-4809/cash', {'amount': 1000});
    await reception.post('/bookings/NRC-4809/charge', {'description': 'غسيل', 'amount': 5000});
    expect((await booking('NRC-4809')).remaining, 4000);
    await reception.post('/bookings/NRC-4809/checkout');
    expect((await booking('NRC-4809')).live, false);
    await reception.post('/bookings/NRC-4821/rooms', {'rooms': [1]});
    await reception.post('/bookings/NRC-4821/ezee', {'ezee_reservation_no': '20950'});
    final linked = await booking('NRC-4821');
    expect((linked.rooms.single.number, linked.needsEzee), ('101', false));
    expect((await booking('NRC-4822')).canConfirm, true);
    await reception.post('/bookings/NRC-4822/confirm');
    final confirmed = await booking('NRC-4822');
    expect((confirmed.status, confirmed.canConfirm), ('confirmed', false));
    await reception.post('/bookings/NRC-4824/cancel', {'reason': 'بطلب الضيف'});
    expect((await booking('NRC-4824')).status, 'cancelled');
    for (final mode in ['hold', 'cash', 'arrival']) {
      final json = await reception.post('/bookings', {
        'facility_id': 1, 'start_date': '2030-01-01', 'end_date': '2030-01-04', 'quantity': 2, 'guests': 4, //
        'guest_name': 'ضيف', 'guest_phone': '770000199', 'source': 'phone', 'payment_mode': mode, if (mode == 'cash') 'cash_amount': 50000,
      });
      expect(BookingDetail(json['booking'] as Json).total, 150000);
    }
    await reception.post('/requests/2', {'status': 'delivered'});
    await reception.post('/orders/M-311', {'status': 'preparing'});
    await reception.post('/rooms/3/status', {'status': 'ready'});

    final accountant = DemoApi('accountant');
    await accountant.post('/payments/1/approve', {'actual_amount': 45000});
    await accountant.post('/payments/2/reject', {'reason': 'المبلغ غير مطابق'});
    expect((await accountant.get('/payments?show=pending')).json['payments'], isEmpty);

    final housekeeping = DemoApi('housekeeping');
    await housekeeping.post('/tasks/2/start');
    await housekeeping.post('/tasks/2/done');
    expect(parseList((await housekeeping.get('/tasks?day=done')).json, 'tasks', StaffTask.new).single.id, 2);

    final restaurant = DemoApi('restaurant');
    await restaurant.post('/menu/1', {'available': false});
    await restaurant.post('/menu/1', {'price': 7000});
    final item = parseList((await restaurant.get('/menu')).json, 'categories', MenuGroup.new).first.items.first;
    expect((item.price, item.available), (7000, false));
  });
}
