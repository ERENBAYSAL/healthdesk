import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../core/api_client.dart';
import '../../core/errors.dart';
import '../../core/l10n.dart';
import '../../core/providers.dart';
import '../../core/theme.dart';
import '../../widgets/error_banner.dart';
import '../../widgets/ui.dart';
import 'auth_scaffold.dart';
import '../../widgets/password_field.dart';

class LoginScreen extends ConsumerStatefulWidget {
  const LoginScreen({super.key});

  @override
  ConsumerState<LoginScreen> createState() => _LoginScreenState();
}

class _LoginScreenState extends ConsumerState<LoginScreen> {
  final _email = TextEditingController();
  final _password = TextEditingController();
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

    final email = _email.text.trim();
    final password = _password.text;
    if (email.isEmpty || password.isEmpty) return;

    setState(() {
      _busy = true;
      _error = null;
    });

    final api = ref.read(authApiProvider);

    try {
      final result = await api.login(email, password);

      if (result.user.role != 'patient') {
        try {
          await api.logout(token: result.token);
        } catch (_) {
          // Oturum kapatilamasa bile token saklanmadigi icin sorun yok.
        }
        if (!mounted) return;
        setState(() {
          _busy = false;
          _error = context.t('mobile.patients_only');
        });
        return;
      }

      await ref.read(sessionProvider.notifier).signIn(
            token: result.token,
            user: result.user,
            mustChangePassword: result.mustChangePassword,
          );
    } on ApiException catch (e) {
      if (!mounted) return;
      setState(() {
        _busy = false;
        _error = messageFor(context, e);
      });
    }
  }

  @override
  Widget build(BuildContext context) {
    return AuthScaffold(
      title: context.t('auth.login_title'),
      subtitle: context.t('auth.login_desc'),
      doctors: true,
      children: [
        if (_error != null) ErrorBanner(message: _error!),
        TextField(
          controller: _email,
          keyboardType: TextInputType.emailAddress,
          textInputAction: TextInputAction.next,
          autofillHints: const [AutofillHints.email],
          decoration: InputDecoration(labelText: context.t('auth.email')),
        ),
        const SizedBox(height: 14),
        PasswordField(
          controller: _password,
          label: context.t('auth.password'),
          textInputAction: TextInputAction.done,
          onSubmitted: (_) => _submit(),
        ),
        Align(
          alignment: AlignmentDirectional.centerEnd,
          child: TextButton(
            onPressed: _busy ? null : () => context.go('/forgot'),
            child: Text(context.t('auth.forgot_password')),
          ),
        ),
        const SizedBox(height: 8),
        BusyButton(busy: _busy, onPressed: _submit, label: context.t('auth.login_button')),
        const SizedBox(height: 16),
        Wrap(
          alignment: WrapAlignment.center,
          crossAxisAlignment: WrapCrossAlignment.center,
          children: [
            Text(context.t('auth.no_account'), style: TextStyle(color: context.hd.soft)),
            TextButton(
              onPressed: _busy ? null : () => context.go('/register'),
              child: Text(context.t('auth.register_link')),
            ),
          ],
        ),
      ],
    );
  }
}
