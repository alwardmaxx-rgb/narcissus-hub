import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';

import '../core/api.dart';
import '../core/format.dart';
import '../core/models.dart';
import '../core/state.dart';
import 'theme.dart';

export 'theme.dart';

const pagePadding = EdgeInsets.fromLTRB(16, 14, 16, 28);

class AppCard extends StatelessWidget {
  const AppCard({super.key, required this.child, this.onTap, this.highlight = false, this.dim = false, this.padding = const EdgeInsets.all(16)});
  final Widget child;
  final VoidCallback? onTap;

  /// New work: a brass edge.
  final bool highlight, dim;
  final EdgeInsets padding;

  @override
  Widget build(BuildContext context) => Opacity(
        opacity: dim ? .72 : 1,
        child: Material(
          color: context.colors.surface,
          clipBehavior: Clip.antiAlias,
          shape: RoundedRectangleBorder(
            borderRadius: BorderRadius.circular(18),
            side: BorderSide(color: highlight ? Brand.brass : context.colors.outlineVariant, width: highlight ? 1.6 : 1),
          ),
          child: InkWell(onTap: onTap, child: Padding(padding: padding, child: child)),
        ),
      );
}

class StatusChip extends StatelessWidget {
  const StatusChip(this.label, this.color, {super.key, this.icon});
  final String label;
  final Color color;
  final IconData? icon;

  @override
  Widget build(BuildContext context) => Container(
        padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 5),
        decoration: BoxDecoration(color: color.withValues(alpha: context.isDark ? .18 : .1), borderRadius: BorderRadius.circular(99)),
        child: Row(mainAxisSize: MainAxisSize.min, children: [
          if (icon != null) ...[Icon(icon, size: 14, color: color), const SizedBox(width: 4)],
          Flexible(child: Text(label, style: context.text.labelSmall!.copyWith(color: color), overflow: TextOverflow.ellipsis)),
        ]),
      );
}

/// Where the work is: a room number on a key tag, the same on every screen.
class KeyTag extends StatelessWidget {
  const KeyTag({super.key, this.number, required this.caption, this.icon = Icons.meeting_room_rounded, this.size = 58});
  final String? number;
  final String caption;
  final IconData icon;
  final double size;

  @override
  Widget build(BuildContext context) => Container(
        width: size,
        height: size + 4,
        padding: const EdgeInsets.fromLTRB(4, 5, 4, 4),
        decoration: BoxDecoration(color: context.isDark ? const Color(0xFF2A2E2E) : Brand.ink, borderRadius: BorderRadius.circular(14)),
        child: Column(mainAxisAlignment: MainAxisAlignment.spaceBetween, children: [
          Container(width: 16, height: 4, decoration: BoxDecoration(color: Brand.brass, borderRadius: BorderRadius.circular(4))),
          Expanded(
            child: Center(
              child: number == null
                  ? Icon(icon, color: Brand.brassLight, size: 22)
                  : FittedBox(
                      child: Text(number!,
                          textDirection: TextDirection.ltr, style: context.text.titleLarge!.copyWith(color: Brand.brassLight, height: 1.1))),
            ),
          ),
          FittedBox(child: Text(caption, style: context.text.labelSmall!.copyWith(color: Colors.white70, fontSize: 11))),
        ]),
      );
}

class NoteBox extends StatelessWidget {
  const NoteBox(this.text, {super.key, this.icon = Icons.sticky_note_2_outlined});
  final String text;
  final IconData icon;

  @override
  Widget build(BuildContext context) => Container(
        width: double.infinity,
        padding: const EdgeInsets.all(12),
        decoration: BoxDecoration(color: Brand.brass.withValues(alpha: .13), borderRadius: BorderRadius.circular(12)),
        child: Row(crossAxisAlignment: CrossAxisAlignment.start, children: [
          Icon(icon, size: 18, color: Brand.brass),
          const SizedBox(width: 8),
          Expanded(child: Text(text, style: context.text.bodyMedium)),
        ]),
      );
}

class MetaLine extends StatelessWidget {
  const MetaLine(this.parts, {super.key});
  final List<String?> parts;
  @override
  Widget build(BuildContext context) =>
      Text(parts.whereType<String>().where((p) => p.isNotEmpty).join('  ·  '), style: context.text.bodySmall);
}

class SectionTitle extends StatelessWidget {
  const SectionTitle(this.text, {super.key, this.trailing, this.top = 22});
  final double top;
  final String text;
  final Widget? trailing;
  @override
  Widget build(BuildContext context) => Padding(
        padding: EdgeInsets.only(top: top, bottom: 10),
        child: Row(children: [Expanded(child: Text(text, style: context.text.titleMedium)), ?trailing]),
      );
}

class Figure extends StatelessWidget {
  const Figure({super.key, required this.label, required this.value, this.color});
  final String label, value;
  final Color? color;
  @override
  Widget build(BuildContext context) => Container(
        padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 10),
        decoration: BoxDecoration(
            color: color == null ? context.colors.surfaceContainerHighest : color!.withValues(alpha: .12), borderRadius: BorderRadius.circular(12)),
        child: Column(children: [
          Text(label, style: context.text.bodySmall!.copyWith(fontSize: 12.5)),
          FittedBox(child: Text(value, style: context.text.titleMedium!.copyWith(color: color))),
        ]),
      );
}

class FigureRow extends StatelessWidget {
  const FigureRow(this.figures, {super.key});
  final List<Figure> figures;
  @override
  Widget build(BuildContext context) => Row(children: [
        for (final (i, f) in figures.indexed) ...[if (i > 0) const SizedBox(width: 8), Expanded(child: f)],
      ]);
}

/// Tabs at the top of a list.
class FilterTabs<T> extends StatelessWidget {
  const FilterTabs({super.key, required this.value, required this.options, required this.onChanged});
  final T value;
  final Map<T, String> options;
  final ValueChanged<T> onChanged;

  @override
  Widget build(BuildContext context) => SizedBox(
        height: 48,
        child: ListView(
          scrollDirection: Axis.horizontal,
          padding: const EdgeInsets.symmetric(horizontal: 16),
          children: [
            for (final MapEntry(:key, value: label) in options.entries)
              Padding(
                padding: const EdgeInsetsDirectional.only(end: 8),
                child: ChoiceChip(
                  label: Text(label),
                  selected: key == value,
                  showCheckmark: false,
                  onSelected: (_) => onChanged(key),
                  labelStyle: context.text.labelMedium!.copyWith(color: key == value ? context.colors.onPrimary : context.colors.onSurface),
                  selectedColor: context.colors.primary,
                  backgroundColor: context.colors.surface,
                  side: BorderSide(color: key == value ? context.colors.primary : context.colors.outlineVariant),
                  shape: const StadiumBorder(),
                  padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 8),
                ),
              ),
          ],
        ),
      );
}

/// A button that shows progress while its work runs, and cannot be pressed twice.
class ActionButton extends StatefulWidget {
  const ActionButton({super.key, required this.label, required this.onPressed, this.icon, this.color, this.outlined = false});
  final String label;
  final Future<void> Function() onPressed;
  final IconData? icon;
  final Color? color;
  final bool outlined;
  @override
  State<ActionButton> createState() => _ActionButtonState();
}

class _ActionButtonState extends State<ActionButton> {
  bool _busy = false;

  Future<void> _run() async {
    if (_busy) return;
    setState(() => _busy = true);
    try {
      await widget.onPressed();
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final color = widget.color;
    // No spinner behind a sheet that is still asking for the amount or the reason.
    final child = _busy && (ModalRoute.isCurrentOf(context) ?? true)
        ? SizedBox.square(dimension: 20, child: CircularProgressIndicator(strokeWidth: 2.4, color: widget.outlined ? Brand.brass : context.colors.onPrimary))
        : Row(mainAxisSize: MainAxisSize.min, mainAxisAlignment: MainAxisAlignment.center, children: [
            if (widget.icon != null) ...[Icon(widget.icon, size: 20), const SizedBox(width: 7)],
            Flexible(child: Text(widget.label, textAlign: TextAlign.center)),
          ]);
    return widget.outlined
        ? OutlinedButton(
            onPressed: _busy ? () {} : _run,
            style: color == null ? null : OutlinedButton.styleFrom(foregroundColor: color, side: BorderSide(color: color.withValues(alpha: .5))),
            child: child)
        : FilledButton(
            onPressed: _busy ? () {} : _run,
            style: color == null ? null : FilledButton.styleFrom(backgroundColor: color, foregroundColor: context.isDark ? Brand.ink : Colors.white),
            child: child);
  }
}

class EmptyState extends StatelessWidget {
  const EmptyState({super.key, required this.icon, required this.title, this.hint, this.action});
  final IconData icon;
  final String title;
  final String? hint;
  final Widget? action;
  @override
  Widget build(BuildContext context) => Center(
        child: Padding(
          padding: const EdgeInsets.symmetric(horizontal: 32, vertical: 56),
          child: Column(mainAxisSize: MainAxisSize.min, children: [
            Container(
              padding: const EdgeInsets.all(20),
              decoration: BoxDecoration(color: Brand.brass.withValues(alpha: .13), shape: BoxShape.circle),
              child: Icon(icon, size: 34, color: Brand.brass),
            ),
            const SizedBox(height: 16),
            Text(title, style: context.text.titleMedium, textAlign: TextAlign.center),
            if (hint != null) Padding(padding: const EdgeInsets.only(top: 4), child: Text(hint!, style: context.text.bodySmall, textAlign: TextAlign.center)),
            if (action != null) Padding(padding: const EdgeInsets.only(top: 18), child: action),
          ]),
        ),
      );
}

/// Grey shapes in place of the cards while a screen loads for the first time.
class LoadingCards extends StatefulWidget {
  const LoadingCards({super.key});
  @override
  State<LoadingCards> createState() => _LoadingCardsState();
}

class _LoadingCardsState extends State<LoadingCards> with SingleTickerProviderStateMixin {
  late final _pulse = AnimationController(vsync: this, duration: const Duration(milliseconds: 900));

  @override
  void didChangeDependencies() {
    super.didChangeDependencies();
    MediaQuery.disableAnimationsOf(context) ? _pulse.value = 1 : _pulse.repeat(reverse: true);
  }

  @override
  void dispose() {
    _pulse.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    Widget bar(double width) => Container(
        width: width, height: 13, decoration: BoxDecoration(color: context.colors.surfaceContainerHighest, borderRadius: BorderRadius.circular(6)));
    return Semantics(
      label: 'جارٍ التحميل',
      child: FadeTransition(
        opacity: Tween(begin: .45, end: 1.0).animate(_pulse),
        child: Column(children: [
          for (var i = 0; i < 4; i++)
            Padding(
              padding: const EdgeInsets.only(bottom: 12),
              child: AppCard(
                child: Row(children: [
                  Container(
                      width: 58, height: 62, decoration: BoxDecoration(color: context.colors.surfaceContainerHighest, borderRadius: BorderRadius.circular(14))),
                  const SizedBox(width: 14),
                  Column(crossAxisAlignment: CrossAxisAlignment.start, children: [bar(150), const SizedBox(height: 12), bar(95)]),
                ]),
              ),
            ),
        ]),
      ),
    );
  }
}

/// A scrolling screen fed by one server address: loading, error, offline copy, pull to refresh.
class ResourceList extends ConsumerWidget {
  const ResourceList({super.key, required this.path, required this.builder, this.padding = pagePadding, this.header});
  final String path;
  final List<Widget> Function(BuildContext context, Json json) builder;
  final EdgeInsets padding;
  final Widget? header;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final provider = resourceProvider(path);
    final value = ref.watch(provider);
    final loaded = value.value;
    final List<Widget> children;
    if (loaded != null) {
      children = [if (loaded.stale) _OfflineBar(loaded.at), ...builder(context, loaded.json)];
    } else if (value.hasError) {
      final error = value.error;
      children = [
        EmptyState(
          icon: error is ApiException && error.offline ? Icons.wifi_off_rounded : Icons.error_outline_rounded,
          title: error is ApiException ? error.message : 'حدث خطأ غير متوقع.',
          action: ActionButton(label: 'إعادة المحاولة', icon: Icons.refresh_rounded, onPressed: () => ref.read(provider.notifier).refresh()),
        )
      ];
    } else {
      children = const [LoadingCards()];
    }
    return RefreshIndicator(
      onRefresh: () => ref.read(provider.notifier).refresh(),
      child: ListView(
        physics: const AlwaysScrollableScrollPhysics(),
        children: [
          ?header,
          Center(
            child: ConstrainedBox(
              constraints: const BoxConstraints(maxWidth: 720),
              child: Padding(padding: padding, child: Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: children)),
            ),
          ),
        ],
      ),
    );
  }
}

class _OfflineBar extends StatelessWidget {
  const _OfflineBar(this.at);
  final DateTime at;
  @override
  Widget build(BuildContext context) => Padding(
        padding: const EdgeInsets.only(bottom: 12),
        child: NoteBox('بدون اتصال. هذه آخر نسخة محفوظة (${ago(at)}).', icon: Icons.wifi_off_rounded),
      );
}

List<Widget> spaced(Iterable<Widget> cards) => [for (final c in cards) Padding(padding: const EdgeInsets.only(bottom: 12), child: c)];

void showMessage(BuildContext context, String text, {bool error = false}) {
  final messenger = ScaffoldMessenger.of(context)..hideCurrentSnackBar();
  messenger.showSnackBar(SnackBar(
    content: Row(children: [
      Icon(error ? Icons.error_outline_rounded : Icons.check_circle_rounded, color: error ? Tones.dark.bad : Tones.dark.good, size: 22),
      const SizedBox(width: 10),
      Expanded(child: Text(text)),
    ]),
    duration: Duration(seconds: error ? 5 : 3),
  ));
}

/// Sends an action, then refreshes every open screen and says what happened.
/// Returns the server's answer, or null when it was refused.
Future<Json?> act(BuildContext context, WidgetRef ref, String path, [Json body = const {}]) async {
  final live = ref.read(liveProvider);
  final session = ref.read(sessionProvider.notifier);
  try {
    final json = await ref.read(apiProvider).post(path, body);
    HapticFeedback.mediumImpact();
    await live.refreshAll();
    final message = json['message'];
    if (context.mounted && message is String) showMessage(context, message);
    return json;
  } on ApiException catch (e) {
    HapticFeedback.heavyImpact();
    if (e.signedOut) {
      await session.signOut(notice: e.message);
    } else {
      // Someone else may have handled it already: show the current state.
      if (!e.offline) await live.refreshAll();
      if (context.mounted) showMessage(context, e.message, error: true);
    }
    return null;
  }
}

/// A bottom sheet that stays above the keyboard.
Future<T?> showSheet<T>(BuildContext context, {required String title, required WidgetBuilder builder}) => showModalBottomSheet<T>(
      context: context,
      isScrollControlled: true,
      useSafeArea: true,
      builder: (context) => Padding(
        padding: EdgeInsets.fromLTRB(20, 0, 20, 20 + MediaQuery.viewInsetsOf(context).bottom + MediaQuery.viewPaddingOf(context).bottom),
        child: SingleChildScrollView(
          child: Column(mainAxisSize: MainAxisSize.min, crossAxisAlignment: CrossAxisAlignment.stretch, children: [
            Text(title, style: context.text.titleLarge),
            const SizedBox(height: 14),
            builder(context),
          ]),
        ),
      ),
    );

/// Asks for a short text (a reason, a number). Null when closed without sending.
Future<String?> askText(BuildContext context,
        {required String title, required String hint, required String confirm, String? note, String initial = '', bool danger = false, bool required = true, bool numeric = false, List<String> suggestions = const []}) =>
    showSheet<String>(context,
        title: title,
        builder: (_) => _AskText(hint: hint, confirm: confirm, note: note, initial: initial, danger: danger, required: required, numeric: numeric, suggestions: suggestions));

class _AskText extends StatefulWidget {
  const _AskText({required this.hint, required this.confirm, required this.note, required this.initial, required this.danger, required this.required, required this.numeric, required this.suggestions});
  final String hint, confirm, initial;
  final String? note;
  final bool danger, required, numeric;
  final List<String> suggestions;
  @override
  State<_AskText> createState() => _AskTextState();
}

class _AskTextState extends State<_AskText> {
  late final _text = TextEditingController(text: widget.initial);
  String? _error;

  @override
  void dispose() {
    _text.dispose();
    super.dispose();
  }

  void _submit() {
    final value = _text.text.trim();
    if (widget.numeric && (parseAmount(value) ?? 0) <= 0) {
      setState(() => _error = 'اكتب مبلغاً صحيحاً.');
    } else if (widget.required && value.isEmpty) {
      setState(() => _error = 'هذا الحقل مطلوب.');
    } else {
      Navigator.pop(context, widget.numeric ? '${parseAmount(value)}' : value);
    }
  }

  @override
  Widget build(BuildContext context) => Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
        if (widget.note != null) Padding(padding: const EdgeInsets.only(bottom: 12), child: Text(widget.note!, style: context.text.bodyMedium)),
        if (widget.suggestions.isNotEmpty)
          Padding(
            padding: const EdgeInsets.only(bottom: 12),
            child: Wrap(spacing: 8, runSpacing: 4, children: [
              for (final s in widget.suggestions) ActionChip(label: Text(s), onPressed: () => setState(() => _text.text = s)),
            ]),
          ),
        TextField(
          controller: _text,
          autofocus: widget.suggestions.isEmpty,
          maxLength: widget.numeric ? 10 : 200,
          keyboardType: widget.numeric ? TextInputType.number : TextInputType.text,
          textInputAction: TextInputAction.done,
          onSubmitted: (_) => _submit(),
          decoration: InputDecoration(labelText: widget.hint, errorText: _error, counterText: '', suffixText: widget.numeric ? 'ريال' : null),
        ),
        const SizedBox(height: 14),
        FilledButton(
          onPressed: _submit,
          style: widget.danger ? FilledButton.styleFrom(backgroundColor: context.tones.bad, foregroundColor: context.isDark ? Brand.ink : Colors.white) : null,
          child: Text(widget.confirm),
        ),
      ]);
}

Future<bool> confirmSheet(BuildContext context, {required String title, required String body, required String confirm}) async =>
    await showSheet<bool>(context,
        title: title,
        builder: (context) => Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
              Text(body, style: context.text.bodyLarge),
              const SizedBox(height: 18),
              FilledButton(onPressed: () => Navigator.pop(context, true), child: Text(confirm)),
              const SizedBox(height: 6),
              TextButton(onPressed: () => Navigator.pop(context, false), child: const Text('رجوع')),
            ])) ??
    false;

/// Numbers and codes always read left to right.
class Ltr extends StatelessWidget {
  const Ltr(this.text, {super.key, this.style});
  final String text;
  final TextStyle? style;
  @override
  Widget build(BuildContext context) => Text(text, textDirection: TextDirection.ltr, style: style);
}

class ItemLines extends StatelessWidget {
  const ItemLines(this.items, {super.key});
  final List<LineItem> items;
  @override
  Widget build(BuildContext context) => Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
        for (final i in items)
          Padding(
            padding: const EdgeInsets.symmetric(vertical: 3),
            child: Row(crossAxisAlignment: CrossAxisAlignment.start, children: [
              SizedBox(width: 34, child: Text('${i.quantity}×', style: context.text.titleSmall!.copyWith(color: Brand.brass))),
              Expanded(child: Text(i.name, style: context.text.bodyLarge)),
            ]),
          ),
      ]);
}
