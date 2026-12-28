import 'package:material_ui/material_ui.dart';
import 'package:url_launcher/url_launcher.dart';

import '../core/format.dart';
import 'widgets.dart';

Future<void> _open(BuildContext context, Uri uri) async {
  var ok = false;
  try {
    ok = await launchUrl(uri, mode: LaunchMode.externalApplication);
  } catch (_) {}
  if (!ok && context.mounted) showMessage(context, 'لا يوجد تطبيق لفتح هذا الرقم.', error: true);
}

Future<void> callPhone(BuildContext context, String phone) => _open(context, Uri(scheme: 'tel', path: phone));
Future<void> openWhatsApp(BuildContext context, String phone) => _open(context, Uri.https('wa.me', '/${whatsappNumber(phone)}'));

class CallButton extends StatelessWidget {
  const CallButton(this.phone, {super.key});
  final String phone;
  @override
  Widget build(BuildContext context) => TextButton.icon(
        onPressed: () => callPhone(context, phone),
        icon: const Icon(Icons.call_rounded, size: 19),
        label: Ltr(phone),
      );
}
