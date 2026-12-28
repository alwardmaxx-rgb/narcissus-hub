import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';

import '../core/format.dart';
import '../core/models.dart';
import '../ui/widgets.dart';

class MenuPage extends StatefulWidget {
  const MenuPage({super.key});
  @override
  State<MenuPage> createState() => _MenuPageState();
}

class _MenuPageState extends State<MenuPage> {
  String _query = '';

  @override
  Widget build(BuildContext context) => Scaffold(
        appBar: AppBar(title: const Text('المنيو')),
        body: ResourceList(
          path: '/menu',
          header: Padding(
            padding: const EdgeInsets.fromLTRB(16, 14, 16, 0),
            child: TextField(
                onChanged: (v) => setState(() => _query = v.trim()),
                textInputAction: TextInputAction.search,
                decoration: const InputDecoration(hintText: 'ابحث عن صنف', prefixIcon: Icon(Icons.search_rounded))),
          ),
          padding: const EdgeInsets.fromLTRB(16, 0, 16, 28),
          builder: (context, json) {
            final groups = [
              for (final g in parseList(json, 'categories', MenuGroup.new))
                (name: g.name, items: g.items.where((i) => i.name.contains(_query)).toList()),
            ].where((g) => g.items.isNotEmpty).toList();
            if (groups.isEmpty) return const [EmptyState(icon: Icons.search_off_rounded, title: 'لا يوجد صنف بهذا الاسم')];
            return [
              for (final g in groups) ...[
                SectionTitle(g.name),
                AppCard(
                  padding: EdgeInsets.zero,
                  child: Column(children: [
                    for (final (i, item) in g.items.indexed) ...[if (i > 0) const Divider(indent: 76), _Item(item, key: ValueKey(item.id))],
                  ]),
                ),
              ],
            ];
          },
        ),
      );
}

class _Item extends ConsumerStatefulWidget {
  const _Item(this.item, {super.key});
  final MenuEntry item;
  @override
  ConsumerState<_Item> createState() => _ItemState();
}

class _ItemState extends ConsumerState<_Item> {
  bool? _pending;

  Future<void> _toggle(bool on) async {
    setState(() => _pending = on);
    await act(context, ref, '/menu/${widget.item.id}', {'available': on});
    if (mounted) setState(() => _pending = null);
  }

  Future<void> _price() async {
    final item = widget.item;
    final price = await askText(context, title: item.name, hint: 'السعر', initial: item.price?.toString() ?? '', numeric: true, confirm: 'حفظ السعر');
    if (price != null && mounted) await act(context, ref, '/menu/${item.id}', {'price': int.parse(price)});
  }

  @override
  Widget build(BuildContext context) {
    final item = widget.item;
    final on = _pending ?? item.available;
    final placeholder = Icon(Icons.restaurant_rounded, color: context.colors.onSurfaceVariant, size: 22);
    final image = item.image;
    return InkWell(
      onTap: _price,
      child: Padding(
        padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 9),
        child: Row(children: [
          ClipRRect(
            borderRadius: BorderRadius.circular(12),
            child: Container(
              width: 52,
              height: 52,
              color: context.colors.surfaceContainerHighest,
              child: image == null
                  ? placeholder
                  : image.startsWith('assets/')
                      ? Image.asset(image, fit: BoxFit.cover, excludeFromSemantics: true)
                      : Image.network(image, fit: BoxFit.cover, excludeFromSemantics: true, errorBuilder: (_, _, _) => placeholder),
            ),
          ),
          const SizedBox(width: 12),
          Expanded(
            child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
              Text(item.name, style: context.text.titleSmall!.copyWith(color: on ? null : context.colors.onSurfaceVariant)),
              Text(item.price == null ? 'بدون سعر، لا يمكن طلبه. اضغط لإضافته' : money(item.price!),
                  style: context.text.bodySmall!.copyWith(color: item.price == null ? context.tones.wait : null)),
            ]),
          ),
          Semantics(label: '${item.name} متوفر', child: Switch(value: on, onChanged: _pending == null ? _toggle : null, activeTrackColor: context.tones.good)),
        ]),
      ),
    );
  }
}
