import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';

import '../core/api.dart';
import '../core/config.dart';
import '../core/demo_api.dart';
import '../core/state.dart';
import '../ui/widgets.dart';

class LoginPage extends ConsumerStatefulWidget {
  const LoginPage({super.key});
  @override
  ConsumerState<LoginPage> createState() => _LoginPageState();
}

class _LoginPageState extends ConsumerState<LoginPage> {
  final _email = TextEditingController();
  final _password = TextEditingController();
  bool _hidden = true;
  bool _busy = false;
  String? _error;

  @override
  void dispose() {
    _email.dispose();
    _password.dispose();
    super.dispose();
  }

  Future<void> _submit() async {
    if (_busy) return;
    if (_email.text.trim().isEmpty || _password.text.isEmpty) {
      setState(() => _error = 'اكتب البريد وكلمة المرور.');
      return;
    }
    setState(() {
      _busy = true;
      _error = null;
    });
    try {
      await ref.read(sessionProvider.notifier).signIn(_email.text, _password.text);
      TextInput.finishAutofillContext();
    } on ApiException catch (e) {
      if (mounted) {
        setState(() {
          _error = e.message;
          _busy = false;
        });
      }
    }
  }

  Future<void> _demo() async {
    final role = await showSheet<String>(context,
        title: 'جرّب التطبيق كأنك',
        builder: (context) => Column(children: [
              for (final MapEntry(key: role, value: label) in DemoApi.roles.entries)
                ListTile(
                  title: Text(label, style: context.text.titleSmall),
                  trailing: const Icon(Icons.chevron_right_rounded),
                  onTap: () => Navigator.pop(context, role),
                ),
            ]));
    if (role != null) ref.read(sessionProvider.notifier).startDemo(role);
  }

  @override
  Widget build(BuildContext context) {
    final notice = _error ?? ref.watch(signedOutNoticeProvider);
    return AnnotatedRegion(
      value: SystemUiOverlayStyle.light,
      child: Scaffold(
        backgroundColor: Brand.ink,
        body: LayoutBuilder(
          builder: (context, box) => SingleChildScrollView(
            child: ConstrainedBox(
              constraints: BoxConstraints(minHeight: box.maxHeight),
              child: IntrinsicHeight(
                child: Column(children: [
                  Expanded(
                    child: SafeArea(
                      bottom: false,
                      child: Padding(
                        padding: const EdgeInsets.symmetric(vertical: 36),
                        child: Column(mainAxisAlignment: MainAxisAlignment.center, children: [
                          Image.asset('assets/img/mark-light.png', width: 170),
                          const SizedBox(height: 22),
                          Text('طاقم نارسس', style: context.text.displaySmall!.copyWith(color: Colors.white)),
                          const SizedBox(height: 4),
                          Text('فندق ومنتجع نارسس، صنعاء', style: context.text.bodyMedium!.copyWith(color: Brand.brassLight)),
                        ]),
                      ),
                    ),
                  ),
                  Container(
                    width: double.infinity,
                    decoration: BoxDecoration(
                        color: Theme.of(context).scaffoldBackgroundColor, borderRadius: const BorderRadius.vertical(top: Radius.circular(28))),
                    padding: EdgeInsets.fromLTRB(22, 26, 22, 18 + MediaQuery.viewPaddingOf(context).bottom),
                    child: Center(
                      child: ConstrainedBox(
                        constraints: const BoxConstraints(maxWidth: 460),
                        child: AutofillGroup(
                          child: Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
                            Text('تسجيل الدخول', style: context.text.headlineSmall),
                            const SizedBox(height: 18),
                            TextField(
                              controller: _email,
                              textDirection: TextDirection.ltr,
                              keyboardType: TextInputType.emailAddress,
                              textInputAction: TextInputAction.next,
                              autocorrect: false,
                              autofillHints: const [AutofillHints.username],
                              decoration: const InputDecoration(labelText: 'البريد', prefixIcon: Icon(Icons.alternate_email_rounded)),
                            ),
                            const SizedBox(height: 12),
                            TextField(
                              controller: _password,
                              obscureText: _hidden,
                              textDirection: TextDirection.ltr,
                              textInputAction: TextInputAction.done,
                              autofillHints: const [AutofillHints.password],
                              onSubmitted: (_) => _submit(),
                              decoration: InputDecoration(
                                labelText: 'كلمة المرور',
                                prefixIcon: const Icon(Icons.lock_outline_rounded),
                                suffixIcon: IconButton(
                                  tooltip: _hidden ? 'إظهار كلمة المرور' : 'إخفاء كلمة المرور',
                                  icon: Icon(_hidden ? Icons.visibility_outlined : Icons.visibility_off_outlined),
                                  onPressed: () => setState(() => _hidden = !_hidden),
                                ),
                              ),
                            ),
                            if (notice != null)
                              Padding(
                                padding: const EdgeInsets.only(top: 12),
                                child: Semantics(
                                    liveRegion: true,
                                    child: Text(notice, style: context.text.bodyMedium!.copyWith(color: context.tones.bad, fontWeight: FontWeight.w700))),
                              ),
                            const SizedBox(height: 18),
                            ActionButton(label: 'دخول', onPressed: _submit),
                            if (Config.demo) ...[
                              const SizedBox(height: 4),
                              TextButton(onPressed: _demo, child: const Text('تجربة بدون حساب')),
                            ],
                            const SizedBox(height: 6),
                            Text('الحساب يضيفه المدير من لوحة الإدارة.', textAlign: TextAlign.center, style: context.text.bodySmall),
                          ]),
                        ),
                      ),
                    ),
                  ),
                ]),
              ),
            ),
          ),
        ),
      ),
    );
  }
}
