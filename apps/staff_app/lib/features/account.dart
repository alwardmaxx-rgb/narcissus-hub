import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';

import '../core/format.dart';
import '../core/models.dart';
import '../core/state.dart';
import '../ui/widgets.dart';
import 'sections.dart';

/// The employee's account, the alerts of this phone, and the sections that do not fit in the bar.
class AccountPage extends ConsumerWidget {
  const AccountPage({super.key, this.extra = const []});
  final List<Section> extra;

  Future<void> _signOut(BuildContext context, WidgetRef ref) async {
    final yes = await confirmSheet(context, title: 'تسجيل الخروج', body: 'ستتوقف التنبيهات على هذا الجوال حتى تسجّل الدخول مرة أخرى.', confirm: 'خروج');
    if (yes) await ref.read(sessionProvider.notifier).signOut();
  }

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final user = ref.watch(userProvider);
    final home = ref.watch(homeProvider);
    final native = ref.read(nativeProvider);
    final alerts = ref.watch(alertsProvider).value;
    final demo = ref.watch(sessionProvider).value?.demo ?? false;

    return Scaffold(
      appBar: AppBar(title: Text(extra.isEmpty ? 'حسابي' : 'المزيد')),
      body: ListView(padding: pagePadding, children: [
        if (extra.isNotEmpty) ...[
          AppCard(
            padding: EdgeInsets.zero,
            child: Column(children: [
              for (final (i, s) in extra.indexed) ...[
                if (i > 0) const Divider(indent: 60),
                ListTile(
                  leading: Icon(s.icon, color: Brand.brass),
                  title: Text(s.label, style: context.text.titleSmall),
                  trailing: Row(mainAxisSize: MainAxisSize.min, children: [
                    if ((home?.waiting(s) ?? 0) > 0) StatusChip('${home!.waiting(s)}', context.tones.wait),
                    const Icon(Icons.chevron_right_rounded),
                  ]),
                  onTap: () => Navigator.push(context, MaterialPageRoute<void>(builder: (_) => s.page())),
                ),
              ],
            ]),
          ),
          const SectionTitle('حسابي'),
        ],
        if (user != null)
          AppCard(
            child: Row(children: [
              CircleAvatar(
                  radius: 27, backgroundColor: Brand.ink, child: Text(user.name.characters.first, style: context.text.titleLarge!.copyWith(color: Brand.brassLight))),
              const SizedBox(width: 14),
              Expanded(
                child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                  Text(user.name, style: context.text.titleMedium),
                  Text(user.roleLabel, style: context.text.bodySmall),
                  Ltr(user.email, style: context.text.bodySmall),
                ]),
              ),
            ]),
          ),
        if (alerts != null && alerts.supported && !demo) ...[
          const SectionTitle('تنبيهات هذا الجوال'),
          AppCard(
            child: Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
              Row(children: [
                Icon(alerts.ready ? Icons.notifications_active_rounded : Icons.notification_important_rounded,
                    color: alerts.ready ? context.tones.good : context.tones.bad),
                const SizedBox(width: 10),
                Expanded(child: Text(alerts.ready ? 'التنبيهات تعمل حتى والتطبيق مغلق' : 'التنبيهات قد لا تصلك', style: context.text.titleSmall)),
              ]),
              const SizedBox(height: 4),
              Text(alerts.lastError ?? (alerts.lastCheck == null ? 'لم يبدأ الفحص بعد.' : 'آخر فحص ${ago(alerts.lastCheck!)}'), style: context.text.bodySmall),
              const SizedBox(height: 12),
              if (!alerts.notifications) ...[
                ActionButton(label: 'السماح بالإشعارات', onPressed: native.askNotifications),
                const SizedBox(height: 8),
              ],
              if (!alerts.battery) ...[
                ActionButton(label: 'السماح بالعمل في الخلفية', onPressed: native.askBattery),
                const SizedBox(height: 8),
              ],
              Row(children: [
                Expanded(child: ActionButton(label: 'تجربة الصوت', outlined: true, onPressed: native.testSound)),
                const SizedBox(width: 10),
                Expanded(child: ActionButton(label: 'الإعدادات', outlined: true, onPressed: native.openSettings)),
              ]),
              const SizedBox(height: 10),
              Text('جوالات شاومي وهواوي وأوبو وفيفو توقف التطبيقات في الخلفية. فعّل لها «التشغيل التلقائي» من إعدادات الجوال.', style: context.text.bodySmall),
            ]),
          ),
        ],
        const SectionTitle('المظهر'),
        SegmentedButton<ThemeMode>(
          showSelectedIcon: false,
          segments: const [
            ButtonSegment(value: ThemeMode.system, label: Text('حسب الجوال')),
            ButtonSegment(value: ThemeMode.light, label: Text('فاتح')),
            ButtonSegment(value: ThemeMode.dark, label: Text('داكن')),
          ],
          selected: {ref.watch(themeModeProvider)},
          onSelectionChanged: (s) => ref.read(themeModeProvider.notifier).set(s.first),
        ),
        const SizedBox(height: 26),
        demo
            ? ActionButton(label: 'إنهاء التجربة', outlined: true, onPressed: () => ref.read(sessionProvider.notifier).signOut())
            : ActionButton(label: 'تسجيل الخروج', outlined: true, color: context.tones.bad, icon: Icons.logout_rounded, onPressed: () => _signOut(context, ref)),
      ]),
    );
  }
}
