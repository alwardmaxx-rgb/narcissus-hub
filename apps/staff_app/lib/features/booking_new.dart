import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';

import '../core/format.dart';
import '../core/models.dart';
import '../core/state.dart';
import '../ui/widgets.dart';

/// A booking taken by phone or at the desk. The price and availability come live from the server.
class NewBookingPage extends ConsumerStatefulWidget {
  const NewBookingPage({super.key});
  @override
  ConsumerState<NewBookingPage> createState() => _NewBookingPageState();
}

class _NewBookingPageState extends ConsumerState<NewBookingPage> {
  final _form = GlobalKey<FormState>();
  final _name = TextEditingController(), _phone = TextEditingController(), _cash = TextEditingController(), _notes = TextEditingController();
  Facility? _facility;
  late DateTime _start, _end;
  int _quantity = 1, _guests = 2;
  String _source = 'phone', _mode = 'hold';

  @override
  void initState() {
    super.initState();
    final now = DateTime.now();
    _start = DateTime(now.year, now.month, now.day);
    _end = DateTime(now.year, now.month, now.day + 1);
  }

  @override
  void dispose() {
    for (final c in [_name, _phone, _cash, _notes]) {
      c.dispose();
    }
    super.dispose();
  }

  Future<void> _pickDates() async {
    final today = DateTime.now();
    final range = await showDateRangePicker(
      context: context,
      firstDate: DateTime(today.year, today.month, today.day),
      lastDate: DateTime(today.year + 1, today.month, today.day),
      initialDateRange: DateTimeRange(start: _start, end: _end),
      helpText: 'الوصول والمغادرة',
      saveText: 'تم',
    );
    if (range == null) return;
    setState(() {
      _start = range.start;
      _end = range.end;
    });
  }

  String _quotePath(Facility f) =>
      '/quote?facility_id=${f.id}&start_date=${isoDate(_start)}&end_date=${isoDate(_end)}&quantity=$_quantity&guests=$_guests';

  Future<void> _save(Facility facility) async {
    if (!_form.currentState!.validate()) return;
    final json = await act(context, ref, '/bookings', {
      'facility_id': facility.id,
      'start_date': isoDate(_start),
      'end_date': isoDate(_end),
      'quantity': _quantity,
      'guests': _guests,
      'guest_name': _name.text.trim(),
      'guest_phone': latinDigits(_phone.text),
      'notes': _notes.text.trim().isEmpty ? null : _notes.text.trim(),
      'source': _source,
      'payment_mode': _mode,
      if (_mode == 'cash') 'cash_amount': parseAmount(_cash.text),
    });
    if (json != null && mounted) Navigator.pop(context, (json['booking'] as Map)['code'] as String);
  }

  @override
  Widget build(BuildContext context) => Scaffold(
        appBar: AppBar(title: const Text('حجز جديد')),
        body: ResourceList(
          path: '/bookings/options',
          builder: (context, json) {
            final facilities = parseList(json, 'facilities', Facility.new);
            if (facilities.isEmpty) return const [EmptyState(icon: Icons.king_bed_rounded, title: 'لا توجد مرافق مفعلة للحجز')];
            final facility = _facility ?? facilities.first;
            return [
              Form(
                key: _form,
                child: Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
                  DropdownMenuFormField<int>(
                    expandedInsets: EdgeInsets.zero,
                    label: const Text('الغرفة أو المرفق'),
                    menuHeight: 380,
                    requestFocusOnTap: false,
                    initialSelection: facility.id,
                    onSelected: (id) => setState(() => _facility = facilities.firstWhere((f) => f.id == id)),
                    dropdownMenuEntries: [
                      for (final f in facilities) DropdownMenuEntry(value: f.id, label: f.name, trailingIcon: Text('${number(f.price)} ${f.unitLabel}', style: context.text.bodySmall)),
                    ],
                  ),
                  const SizedBox(height: 12),
                  AppCard(
                    onTap: _pickDates,
                    child: Row(children: [
                      Expanded(child: _Day('الوصول', _start)),
                      Padding(
                        padding: const EdgeInsets.symmetric(horizontal: 8),
                        child: facility.nightly && _end.isAfter(_start)
                            ? StatusChip(nights(DateTime.utc(_end.year, _end.month, _end.day).difference(DateTime.utc(_start.year, _start.month, _start.day)).inDays), Brand.brass)
                            : const Icon(Icons.calendar_month_rounded, color: Brand.brass),
                      ),
                      Expanded(child: _Day(facility.nightly ? 'المغادرة' : 'حتى', _end)),
                    ]),
                  ),
                  const SizedBox(height: 12),
                  Row(children: [
                    Expanded(child: _Stepper(label: 'العدد', value: _quantity, max: 50, onChanged: (v) => setState(() => _quantity = v))),
                    const SizedBox(width: 10),
                    Expanded(child: _Stepper(label: 'الضيوف', value: _guests, max: 1000, onChanged: (v) => setState(() => _guests = v))),
                  ]),
                  const SizedBox(height: 12),
                  _Quote(_quotePath(facility)),
                  const SectionTitle('الضيف'),
                  TextFormField(
                    controller: _name,
                    textInputAction: TextInputAction.next,
                    decoration: const InputDecoration(labelText: 'اسم الضيف'),
                    validator: (v) => v!.trim().isEmpty ? 'اكتب اسم الضيف.' : null,
                  ),
                  const SizedBox(height: 12),
                  TextFormField(
                    controller: _phone,
                    keyboardType: TextInputType.phone,
                    textDirection: TextDirection.ltr,
                    decoration: const InputDecoration(labelText: 'رقم الجوال', hintText: '7xxxxxxxx'),
                    validator: (v) => RegExp(r'^(\+?967|00967)?0?7\d{8}$').hasMatch(latinDigits(v!).replaceAll(RegExp(r'[\s\-()]'), '')) ? null : 'أدخل رقم جوال يمني يبدأ بـ 7.',
                  ),
                  const SizedBox(height: 12),
                  SegmentedButton<String>(
                    showSelectedIcon: false,
                    segments: const [ButtonSegment(value: 'phone', label: Text('بالهاتف')), ButtonSegment(value: 'walkin', label: Text('في الاستقبال'))],
                    selected: {_source},
                    onSelectionChanged: (s) => setState(() => _source = s.first),
                  ),
                  const SectionTitle('الدفع'),
                  AppCard(
                    padding: const EdgeInsets.symmetric(vertical: 4),
                    child: RadioGroup<String>(
                      groupValue: _mode,
                      onChanged: (v) => setState(() => _mode = v!),
                      child: const Column(children: [
                        RadioListTile(value: 'hold', title: Text('يحوّل لاحقاً'), subtitle: Text('حجز مؤقت، وتصله رسالة بأرقام المحافظ')),
                        RadioListTile(value: 'cash', title: Text('نقداً الآن'), subtitle: Text('يُسجّل المبلغ ويُؤكد الحجز')),
                        RadioListTile(value: 'arrival', title: Text('عند الوصول'), subtitle: Text('يُؤكد الحجز بدون دفع')),
                      ]),
                    ),
                  ),
                  if (_mode == 'cash') ...[
                    const SizedBox(height: 12),
                    TextFormField(
                      controller: _cash,
                      keyboardType: TextInputType.number,
                      decoration: const InputDecoration(labelText: 'المبلغ المستلم', suffixText: 'ريال'),
                      validator: (v) => (parseAmount(v!) ?? 0) > 0 ? null : 'أدخل المبلغ المستلم نقداً.',
                    ),
                  ],
                  const SizedBox(height: 12),
                  TextFormField(controller: _notes, maxLines: 2, maxLength: 1000, decoration: const InputDecoration(labelText: 'ملاحظات (اختياري)', counterText: '')),
                  const SizedBox(height: 18),
                  ActionButton(label: _mode == 'hold' ? 'حفظ الحجز المؤقت' : 'تأكيد الحجز', onPressed: () => _save(facility)),
                ]),
              ),
            ];
          },
        ),
      );
}

class _Day extends StatelessWidget {
  const _Day(this.label, this.date);
  final String label;
  final DateTime date;
  @override
  Widget build(BuildContext context) => Column(children: [
        Text(label, style: context.text.bodySmall),
        FittedBox(child: Text(longDate(date), style: context.text.titleSmall)),
      ]);
}

class _Stepper extends StatelessWidget {
  const _Stepper({required this.label, required this.value, required this.max, required this.onChanged});
  final String label;
  final int value, max;
  final ValueChanged<int> onChanged;
  @override
  Widget build(BuildContext context) => AppCard(
        padding: const EdgeInsets.fromLTRB(4, 8, 4, 4),
        child: Column(children: [
          Text(label, style: context.text.bodySmall),
          Row(mainAxisAlignment: MainAxisAlignment.spaceBetween, children: [
            IconButton(tooltip: 'إنقاص $label', onPressed: value > 1 ? () => onChanged(value - 1) : null, icon: const Icon(Icons.remove_circle_outline_rounded)),
            Text('$value', style: context.text.titleLarge),
            IconButton(tooltip: 'زيادة $label', onPressed: value < max ? () => onChanged(value + 1) : null, icon: const Icon(Icons.add_circle_outline_rounded)),
          ]),
        ]),
      );
}

class _Quote extends ConsumerWidget {
  const _Quote(this.path);
  final String path;
  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final quote = ref.watch(resourceProvider(path));
    final json = quote.value?.json;
    if (json == null) {
      return AppCard(child: Text(quote.hasError ? '${quote.error}' : 'جارٍ حساب السعر…', style: context.text.bodyMedium));
    }
    if (json['available'] != true) return const NoteBox('غير متاح في هذه التواريخ. غيّر التاريخ أو العدد.', icon: Icons.event_busy_rounded);
    return AppCard(
      highlight: true,
      child: Row(children: [
        Icon(Icons.check_circle_rounded, color: context.tones.good),
        const SizedBox(width: 10),
        Expanded(
          child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
            Text('متاح', style: context.text.titleSmall),
            Text('العربون المطلوب ${money(json['due_now'] as int)}', style: context.text.bodySmall),
          ]),
        ),
        Text(money(json['total'] as int), style: context.text.titleLarge),
      ]),
    );
  }
}
