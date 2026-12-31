import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../core/api_client.dart';
import '../../core/errors.dart';
import '../../core/l10n.dart';
import '../../core/providers.dart';
import '../../core/theme.dart';
import '../../widgets/error_banner.dart';
import '../../widgets/password_field.dart';
import '../../widgets/ui.dart';
import 'account_providers.dart';

class DeleteAccountScreen extends ConsumerStatefulWidget {
  const DeleteAccountScreen({super.key});

  @override
  ConsumerState<DeleteAccountScreen> createState() => _DeleteAccountScreenState();
}

class _DeleteAccountScreenState extends ConsumerState<DeleteAccountScreen> {
  final _password = TextEditingController();

  bool _busy = false;
  String? _error;
  Map<String, List<String>> _errors = const {};

  @override
  void dispose() {
    _password.dispose();
    super.dispose();
  }

  String? _fieldError(String field) {
    final list = _errors[field];
    return (list == null || list.isEmpty) ? null : list.first;
  }

  Future<void> _delete() async {
    if (_busy || _password.text.isEmpty) return;

    final confirmed = await showDialog<bool>(
      context: context,
      builder: (dialogContext) => AlertDialog(
        title: Text(dialogContext.t('mobile.acct_delete_title')),
        content: Text(dialogContext.t('mobile.acct_delete_warn')),
        actions: [
          TextButton(
            key: const Key('keep'),
            onPressed: () => Navigator.of(dialogContext).pop(false),
            child: Text(dialogContext.t('mobile.appt_keep')),
          ),
          FilledButton(
            key: const Key('confirm_delete'),
            style: FilledButton.styleFrom(
              minimumSize: const Size(0, 44),
              backgroundColor: const Color(0xFFB91C1C),
            ),
            onPressed: () => Navigator.of(dialogContext).pop(true),
            child: Text(dialogContext.t('mobile.acct_delete_submit')),
          ),
        ],
      ),
    );

    if (confirmed != true || !mounted) return;

    // Ekran kapanınca ref kullanılamaz; gerekenler önceden alınır.
    final navigator = Navigator.of(context);
    final session = ref.read(sessionProvider.notifier);
    final api = ref.read(accountApiProvider);

    setState(() {
      _busy = true;
      _error = null;
      _errors = const {};
    });

    try {
      await api.deleteAccount(_password.text);
      if (mounted) setState(() => _busy = false);
      navigator.popUntil((route) => route.isFirst);
      await session.signOut();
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
      appBar: AppBar(title: Text(context.t('mobile.acct_delete'))),
      body: SingleChildScrollView(
        padding: const EdgeInsets.fromLTRB(20, 8, 20, 28),
        child: Center(
          child: ConstrainedBox(
            constraints: const BoxConstraints(maxWidth: 520),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                if (_error != null) ErrorBanner(message: _error!),
                Text(context.t('mobile.acct_delete_warn'), style: TextStyle(color: context.hd.soft)),
                const SizedBox(height: 20),
                PasswordField(
                  key: const Key('password'),
                  controller: _password,
                  label: context.t('mobile.pw_current'),
                  textInputAction: TextInputAction.done,
                  errorText: _fieldError('password'),
                  onChanged: (_) => setState(() {}),
                  onSubmitted: (_) => _delete(),
                ),
                const SizedBox(height: 24),
                BusyButton(key: const Key('delete'),
                  style: FilledButton.styleFrom(backgroundColor: const Color(0xFFB91C1C)), busy: _busy, onPressed: (_password.text.isEmpty) ? null : _delete, label: context.t('mobile.acct_delete_submit')),
              ],
            ),
          ),
        ),
      ),
    );
  }
}
