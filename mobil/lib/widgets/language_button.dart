import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../core/l10n.dart';
import '../core/providers.dart';
import '../core/theme.dart';

class LanguageButton extends ConsumerWidget {
  const LanguageButton({super.key, this.light = false});

  /// Mavi zemin üzerinde beyaz yazı.
  final bool light;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final code = ref.watch(localeProvider);
    final current = supportedLanguages.firstWhere(
      (language) => language.code == code,
      orElse: () => supportedLanguages.first,
    );

    return TextButton.icon(
      style: light ? TextButton.styleFrom(foregroundColor: Colors.white) : null,
      onPressed: () => _pick(context, ref),
      icon: Text(current.flag, style: const TextStyle(fontSize: 18)),
      label: Text(current.name),
    );
  }

  Future<void> _pick(BuildContext context, WidgetRef ref) async {
    final selected = await showModalBottomSheet<String>(
      context: context,
      showDragHandle: true,
      builder: (sheetContext) => SafeArea(
        child: ListView(
          shrinkWrap: true,
          children: [
            for (final language in supportedLanguages)
              ListTile(
                leading: Text(language.flag, style: const TextStyle(fontSize: 22)),
                title: Text(language.name),
                trailing: language.code == ref.read(localeProvider)
                    ? Icon(Icons.check, color: sheetContext.hd.blue)
                    : null,
                onTap: () => Navigator.of(sheetContext).pop(language.code),
              ),
          ],
        ),
      ),
    );

    if (selected != null) {
      await ref.read(localeProvider.notifier).setLanguage(selected);
    }
  }
}
