import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../core/api_client.dart';
import '../../core/errors.dart';
import '../../core/l10n.dart';
import '../../core/providers.dart';
import '../../widgets/error_banner.dart';
import '../../widgets/password_field.dart';
import '../../widgets/ui.dart';
import '../auth/auth_scaffold.dart';
import 'account_providers.dart';

class ChangePasswordScreen extends ConsumerStatefulWidget {
  const ChangePasswordScreen({super.key});

  @override
  ConsumerState<ChangePasswordScreen> createState() => _ChangePasswordScreenState();
}

class _ChangePasswordScreenState extends ConsumerState<ChangePasswordScreen> {
  final _current = TextEditingController();
  final _password = TextEditingController();
  final _confirm = TextEditingController();

  bool _busy = false;
  String? _error;
  Map<String, List<String>> _errors = const {};

  @override
  void dispose() {
    _current.dispose();
    _password.dispose();
    _confirm.dispose();
    super.dispose();
  }

  bool get _passwordOk => PasswordRules.satisfied(_password.text);
  bool get _canSubmit => !_busy && _current.text.isNotEmpty && _passwordOk;

  String? _fieldError(String field) {
    final list = _errors[field];
    return (list == null || list.isEmpty) ? null : list.first;
  }

  Future<void> _submit() async {
    if (!_canSubmit) return;

    if (_password.text != _confirm.text) {
      setState(() {
        _error = context.t('mobile.password_mismatch');
        _errors = const {};
      });
      return;
    }

    final navigator = Navigator.of(context);
    final messenger = ScaffoldMessenger.of(context);
    final session = ref.read(sessionProvider.notifier);
    final doneText = context.t('mobile.pw_changed');

    setState(() {
      _busy = true;
      _error = null;
      _errors = const {};
    });

    try {
      await ref.read(accountApiProvider).changePassword(
            current: _current.text,
            password: _password.text,
            confirmation: _confirm.text,
          );
      if (!mounted) return;
      setState(() => _busy = false);
      session.markPasswordChanged();
      messenger.showSnackBar(SnackBar(content: Text(doneText)));
      await navigator.maybePop();
    } on ApiException catch (e) {
      if (!mounted) return;
      setState(() {
        _busy = false;
        _errors = e.fieldErrors;
        _error = e.fieldErrors.isEmpty ? messageFor(context, e) : null;
      });
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(title: Text(context.t('mobile.pw_change'))),
      body: SingleChildScrollView(
        padding: const EdgeInsets.fromLTRB(20, 8, 20, 28),
        child: Center(
          child: ConstrainedBox(
            constraints: const BoxConstraints(maxWidth: 520),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                if (_error != null) ErrorBanner(message: _error!),
                PasswordField(
                  key: const Key('current'),
                  controller: _current,
                  label: context.t('mobile.pw_current'),
                  textInputAction: TextInputAction.next,
                  errorText: _fieldError('current_password'),
                  onChanged: (_) => setState(() {}),
                ),
                const SizedBox(height: 14),
                PasswordField(
                  key: const Key('new'),
                  controller: _password,
                  label: context.t('auth.new_password'),
                  textInputAction: TextInputAction.next,
                  errorText: _fieldError('password'),
                  onChanged: (_) => setState(() {}),
                ),
                const SizedBox(height: 6),
                PasswordRules(_password.text),
                const SizedBox(height: 14),
                PasswordField(
                  key: const Key('confirm'),
                  controller: _confirm,
                  label: context.t('auth.password_confirm'),
                  textInputAction: TextInputAction.done,
                  onChanged: (_) => setState(() {}),
                  onSubmitted: (_) => _submit(),
                ),
                const SizedBox(height: 24),
                BusyButton(key: const Key('save'), busy: _busy, onPressed: _canSubmit ? _submit : null, label: context.t('account.save')),
              ],
            ),
          ),
        ),
      ),
    );
  }
}
