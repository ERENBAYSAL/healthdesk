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

class RegisterScreen extends ConsumerStatefulWidget {
  const RegisterScreen({super.key});

  @override
  ConsumerState<RegisterScreen> createState() => _RegisterScreenState();
}

class _RegisterScreenState extends ConsumerState<RegisterScreen> {
  final _name = TextEditingController();
  final _email = TextEditingController();
  final _password = TextEditingController();
  final _confirm = TextEditingController();

  bool _accepted = false;
  bool _busy = false;
  String? _error;
  Map<String, List<String>> _fieldErrors = const {};

  @override
  void dispose() {
    _name.dispose();
    _email.dispose();
    _password.dispose();
    _confirm.dispose();
    super.dispose();
  }

  bool get _passwordOk => PasswordRules.satisfied(_password.text);

  String? _fieldError(String field) {
    final list = _fieldErrors[field];
    return (list == null || list.isEmpty) ? null : list.first;
  }

  Future<void> _submit() async {
    if (_busy) return;

    final name = _name.text.trim();
    final email = _email.text.trim();

    if (name.isEmpty || email.isEmpty || !_passwordOk || !_accepted) return;

    if (_password.text != _confirm.text) {
      setState(() {
        _error = context.t('mobile.password_mismatch');
        _fieldErrors = const {};
      });
      return;
    }

    setState(() {
      _busy = true;
      _error = null;
      _fieldErrors = const {};
    });

    try {
      final result = await ref.read(authApiProvider).register(
            name: name,
            email: email,
            password: _password.text,
          );

      if (result.user.role != 'patient') {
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
        _fieldErrors = e.fieldErrors;
        _error = e.fieldErrors.isEmpty ? messageFor(context, e) : null;
      });
    }
  }

  @override
  Widget build(BuildContext context) {
    return AuthScaffold(
      title: context.t('auth.register_title'),
      subtitle: context.t('auth.register_desc'),
      children: [
        if (_error != null) ErrorBanner(message: _error!),
        TextField(
          controller: _name,
          textInputAction: TextInputAction.next,
          textCapitalization: TextCapitalization.words,
          autofillHints: const [AutofillHints.name],
          onChanged: (_) => setState(() {}),
          decoration: InputDecoration(
            labelText: context.t('auth.name'),
            errorText: _fieldError('name'),
          ),
        ),
        const SizedBox(height: 14),
        TextField(
          controller: _email,
          keyboardType: TextInputType.emailAddress,
          textInputAction: TextInputAction.next,
          autofillHints: const [AutofillHints.email],
          onChanged: (_) => setState(() {}),
          decoration: InputDecoration(
            labelText: context.t('auth.email'),
            errorText: _fieldError('email'),
          ),
        ),
        const SizedBox(height: 14),
        PasswordField(
          controller: _password,
          label: context.t('auth.password'),
          textInputAction: TextInputAction.next,
          errorText: _fieldError('password'),
          onChanged: (_) => setState(() {}),
        ),
        const SizedBox(height: 6),
        PasswordRules(_password.text),
        const SizedBox(height: 14),
        PasswordField(
          controller: _confirm,
          label: context.t('auth.password_confirm'),
          textInputAction: TextInputAction.done,
          onSubmitted: (_) => _submit(),
        ),
        const SizedBox(height: 10),
        Row(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Checkbox(
              value: _accepted,
              onChanged: _busy ? null : (value) => setState(() => _accepted = value ?? false),
            ),
            Expanded(
              child: Padding(
                padding: const EdgeInsets.only(top: 12),
                child: Text(context.t('auth.terms_label'), style: const TextStyle(fontSize: 13)),
              ),
            ),
          ],
        ),
        if (_fieldError('terms') != null)
          Padding(
            padding: const EdgeInsets.only(left: 12, bottom: 6),
            child: Text(_fieldError('terms')!, style: TextStyle(color: context.hd.red, fontSize: 13)),
          ),
        const SizedBox(height: 10),
        BusyButton(busy: _busy, onPressed: (!_accepted || !_passwordOk) ? null : _submit, label: context.t('auth.register_button')),
        const SizedBox(height: 16),
        Wrap(
          alignment: WrapAlignment.center,
          crossAxisAlignment: WrapCrossAlignment.center,
          children: [
            Text(context.t('auth.have_account'), style: TextStyle(color: context.hd.soft)),
            TextButton(
              onPressed: _busy ? null : () => context.go('/login'),
              child: Text(context.t('auth.login_link')),
            ),
          ],
        ),
      ],
    );
  }
}
