import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../core/api_client.dart';
import '../../core/errors.dart';
import '../../core/l10n.dart';
import '../../core/providers.dart';
import '../../widgets/error_banner.dart';
import '../../widgets/ui.dart';
import 'auth_scaffold.dart';

class ForgotScreen extends ConsumerStatefulWidget {
  const ForgotScreen({super.key});

  @override
  ConsumerState<ForgotScreen> createState() => _ForgotScreenState();
}

class _ForgotScreenState extends ConsumerState<ForgotScreen> {
  final _email = TextEditingController();
  bool _busy = false;
  String? _error;
  String? _success;

  @override
  void dispose() {
    _email.dispose();
    super.dispose();
  }

  Future<void> _submit() async {
    if (_busy) return;

    final email = _email.text.trim();
    if (email.isEmpty) return;

    setState(() {
      _busy = true;
      _error = null;
      _success = null;
    });

    try {
      final message = await ref.read(authApiProvider).forgotPassword(email);
      if (!mounted) return;
      setState(() {
        _busy = false;
        _success = message.isNotEmpty ? message : context.t('auth.temp_sent');
      });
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
      title: context.t('auth.forgot_title'),
      subtitle: context.t('auth.forgot_temp_desc'),
      children: [
        if (_error != null) ErrorBanner(message: _error!),
        if (_success != null) ErrorBanner(message: _success!, success: true),
        TextField(
          controller: _email,
          keyboardType: TextInputType.emailAddress,
          textInputAction: TextInputAction.done,
          autofillHints: const [AutofillHints.email],
          onSubmitted: (_) => _submit(),
          decoration: InputDecoration(labelText: context.t('auth.email')),
        ),
        const SizedBox(height: 16),
        BusyButton(busy: _busy, onPressed: _submit, label: context.t('auth.send_temp_password')),
        const SizedBox(height: 8),
        TextButton(
          onPressed: _busy ? null : () => context.go('/login'),
          child: Text(context.t('auth.back_to_login')),
        ),
      ],
    );
  }
}
