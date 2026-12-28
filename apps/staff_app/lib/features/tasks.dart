import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';

import '../core/format.dart';
import '../core/models.dart';
import '../core/state.dart';
import '../ui/widgets.dart';

class TasksPage extends ConsumerStatefulWidget {
  const TasksPage({super.key});
  @override
  ConsumerState<TasksPage> createState() => _TasksPageState();
}

class _TasksPageState extends ConsumerState<TasksPage> {
  String _day = 'today';

  @override
  Widget build(BuildContext context) {
    final path = '/tasks?day=$_day';
    final loaded = ref.watch(resourceProvider(path)).value;
    final canAssign = ref.watch(userProvider)?.can('tasks.assign') ?? false;
    return Scaffold(
      appBar: AppBar(title: const Text('المهام')),
      floatingActionButton: !canAssign || loaded == null
          ? null
          : FloatingActionButton.extended(
              heroTag: 'task',
              backgroundColor: Brand.brass,
              foregroundColor: Brand.ink,
              icon: const Icon(Icons.add_rounded),
              label: const Text('مهمة جديدة'),
              onPressed: () => showSheet<void>(context,
                  title: 'مهمة جديدة', builder: (_) => _NewTask(workers: parseList(loaded.json, 'workers', Named.new), rooms: parseList(loaded.json, 'rooms', Named.new)))),
      body: Column(children: [
        const SizedBox(height: 10),
        FilterTabs(value: _day, options: const {'today': 'اليوم', 'upcoming': 'القادمة', 'done': 'أُنجزت اليوم'}, onChanged: (v) => setState(() => _day = v)),
        Expanded(
          child: ResourceList(
            key: ValueKey(_day),
            path: path,
            padding: pagePadding.copyWith(bottom: canAssign ? 96 : null),
            builder: (context, json) {
              final tasks = parseList(json, 'tasks', StaffTask.new);
              final workers = parseList(json, 'workers', Named.new);
              if (tasks.isEmpty) {
                return [
                  EmptyState(
                      icon: Icons.checklist_rounded,
                      title: switch (_day) { 'today' => 'لا توجد مهام اليوم', 'upcoming' => 'لا توجد مهام قادمة', _ => 'لم تُنجز مهام بعد اليوم' })
                ];
              }
              return spaced([for (final t in tasks) _TaskCard(t, workers: workers, key: ValueKey(t.id))]);
            },
          ),
        ),
      ]),
    );
  }
}

class _TaskCard extends ConsumerWidget {
  const _TaskCard(this.t, {super.key, required this.workers});
  final StaffTask t;
  final List<Named> workers;

  Future<void> _assign(BuildContext context, WidgetRef ref) async {
    final choice = await showSheet<int>(context,
        title: 'إسناد المهمة إلى',
        builder: (context) => RadioGroup<int>(
              groupValue: t.assigneeId ?? 0,
              onChanged: (v) => Navigator.pop(context, v),
              child: Column(children: [
                const RadioListTile(value: 0, title: Text('أي عامل متاح')),
                for (final w in workers) RadioListTile(value: w.id, title: Text(w.name)),
              ]),
            ));
    if (choice != null && context.mounted) await act(context, ref, '/tasks/${t.id}/assign', {'assigned_to': choice == 0 ? null : choice});
  }

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final (label, tone) = t.late
        ? ('متأخرة', context.tones.bad)
        : (t.statusLabel, switch (t.status) { 'open' => context.tones.wait, 'in_progress' => context.tones.work, _ => context.tones.good });
    return AppCard(
      highlight: t.late,
      dim: !t.open,
      child: Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
        Row(crossAxisAlignment: CrossAxisAlignment.start, children: [
          KeyTag(
              number: t.room,
              caption: t.room == null ? 'مهمة' : 'غرفة',
              icon: switch (t.type) { 'clean' => Icons.cleaning_services_rounded, 'prepare' => Icons.king_bed_rounded, _ => Icons.assignment_rounded }),
          const SizedBox(width: 12),
          Expanded(
            child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
              Text(t.title, style: context.text.titleMedium),
              MetaLine([t.typeLabel, t.doneAt != null ? clock(t.doneAt!) : relativeDay(t.due)]),
              if (t.arrival != null) MetaLine(['الوصول ${relativeDay(t.arrival!)}', if (t.guests != null) people(t.guests!)]),
            ]),
          ),
          StatusChip(label, tone),
        ]),
        if (t.notes != null) Padding(padding: const EdgeInsets.only(top: 10), child: NoteBox(t.notes!)),
        if (t.open && workers.isNotEmpty)
          Align(
            alignment: AlignmentDirectional.centerStart,
            child: TextButton.icon(
                onPressed: () => _assign(context, ref), icon: const Icon(Icons.person_add_alt_1_rounded, size: 19), label: Text(t.assignee ?? 'إسناد لعامل')),
          )
        else if (t.assignee != null)
          Padding(padding: const EdgeInsets.only(top: 6), child: MetaLine(['مسندة لـ ${t.assignee}'])),
        if (t.open) ...[
          const SizedBox(height: 10),
          Row(children: [
            if (t.status == 'open') ...[
              Expanded(child: ActionButton(label: 'بدأت', onPressed: () => act(context, ref, '/tasks/${t.id}/start'))),
              const SizedBox(width: 10),
            ],
            Expanded(
              child: ActionButton(
                  label: t.room != null && t.type != 'other' ? 'الغرفة جاهزة' : 'تمّت',
                  icon: Icons.check_rounded,
                  outlined: t.status == 'open',
                  color: context.tones.good,
                  onPressed: () => act(context, ref, '/tasks/${t.id}/done')),
            ),
          ]),
        ],
      ]),
    );
  }
}

class _NewTask extends ConsumerStatefulWidget {
  const _NewTask({required this.workers, required this.rooms});
  final List<Named> workers, rooms;
  @override
  ConsumerState<_NewTask> createState() => _NewTaskState();
}

class _NewTaskState extends ConsumerState<_NewTask> {
  final _title = TextEditingController();
  int? _room, _worker;
  bool _tomorrow = false;
  String? _error;

  @override
  void dispose() {
    _title.dispose();
    super.dispose();
  }

  Future<void> _save() async {
    if (_title.text.trim().isEmpty) {
      setState(() => _error = 'اكتب المهمة.');
      return;
    }
    final day = DateTime.now().add(Duration(days: _tomorrow ? 1 : 0));
    final json = await act(context, ref, '/tasks', {'title': _title.text.trim(), 'room_id': _room, 'assigned_to': _worker, 'due_date': isoDate(day)});
    if (json != null && mounted) Navigator.pop(context);
  }

  @override
  Widget build(BuildContext context) => Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
        TextField(
            controller: _title, maxLength: 200, decoration: InputDecoration(labelText: 'المهمة', hintText: 'مثال: تغيير الشراشف', errorText: _error, counterText: '')),
        const SizedBox(height: 12),
        DropdownMenuFormField<int?>(
          expandedInsets: EdgeInsets.zero,
          label: const Text('الغرفة'),
          initialSelection: null,
          menuHeight: 320,
          onSelected: (v) => _room = v,
          dropdownMenuEntries: [const DropdownMenuEntry(value: null, label: 'بدون غرفة'), for (final r in widget.rooms) DropdownMenuEntry(value: r.id, label: r.name)],
        ),
        const SizedBox(height: 12),
        DropdownMenuFormField<int?>(
          expandedInsets: EdgeInsets.zero,
          label: const Text('العامل'),
          initialSelection: null,
          requestFocusOnTap: false,
          onSelected: (v) => _worker = v,
          dropdownMenuEntries: [
            const DropdownMenuEntry(value: null, label: 'أي عامل متاح'),
            for (final w in widget.workers) DropdownMenuEntry(value: w.id, label: w.name),
          ],
        ),
        const SizedBox(height: 14),
        SegmentedButton<bool>(
            showSelectedIcon: false,
            segments: const [ButtonSegment(value: false, label: Text('اليوم')), ButtonSegment(value: true, label: Text('غداً'))],
            selected: {_tomorrow},
            onSelectionChanged: (s) => setState(() => _tomorrow = s.first)),
        const SizedBox(height: 16),
        ActionButton(label: 'إضافة المهمة', onPressed: _save),
      ]);
}
