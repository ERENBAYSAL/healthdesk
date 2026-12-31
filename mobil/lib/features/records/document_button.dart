import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../core/api_client.dart';
import '../../core/errors.dart';
import '../../core/l10n.dart';
import 'document_service.dart';

class DocumentButton extends ConsumerStatefulWidget {
  const DocumentButton({
    super.key,
    required this.path,
    required this.fallbackName,
    required this.labelKey,
  });

  /// API yolu (örn. /invoices/4/pdf).
  final String path;
  final String fallbackName;
  final String labelKey;

  @override
  ConsumerState<DocumentButton> createState() => _DocumentButtonState();
}

class _DocumentButtonState extends ConsumerState<DocumentButton> {
  bool _busy = false;

  Future<void> _open() async {
    if (_busy) return;

    final messenger = ScaffoldMessenger.of(context);
    final failedText = context.t('mobile.file_failed');
    final noAppText = context.t('mobile.file_no_app');
    final opener = ref.read(documentOpenerProvider);

    setState(() => _busy = true);

    String? message;

    try {
      final result = await opener.open(widget.path, widget.fallbackName);
      if (result == DocumentResult.noApp) message = noAppText;
      if (result == DocumentResult.failed) message = failedText;
    } on ApiException catch (e) {
      if (!mounted) return;
      message = messageFor(context, e);
    } catch (_) {
      message = failedText;
    }

    if (!mounted) return;
    setState(() => _busy = false);

    if (message != null) {
      messenger.showSnackBar(SnackBar(content: Text(message)));
    }
  }

  @override
  Widget build(BuildContext context) {
    return OutlinedButton.icon(
      onPressed: _busy ? null : _open,
      icon: _busy
          ? const SizedBox(width: 18, height: 18, child: CircularProgressIndicator(strokeWidth: 2))
          : const Icon(Icons.description_outlined),
      label: Text(context.t(widget.labelKey)),
    );
  }
}
