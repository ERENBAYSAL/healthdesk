import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../core/l10n.dart';
import '../../core/providers.dart';
import '../../core/theme.dart';

/// Veli çocuğu adına işlem yaparken kimin adına çalıştığını gösterir; kendi hesabındayken görünmez.
class ActingBanner extends ConsumerWidget {
  const ActingBanner({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final child = ref.watch(activeChildProvider);
    if (child == null) return const SizedBox.shrink();

    return Container(
      margin: const EdgeInsets.only(bottom: 16),
      padding: const EdgeInsets.fromLTRB(16, 8, 6, 8),
      decoration: BoxDecoration(color: context.hd.softOf(context.hd.orange), borderRadius: BorderRadius.circular(18)),
      child: Row(
        children: [
          Icon(Icons.family_restroom, color: context.hd.orange, size: 22),
          const SizedBox(width: 10),
          Expanded(
            child: Text(
              context.t('care.acting_for', {'name': child.name}),
              style: TextStyle(color: context.hd.orange, fontWeight: FontWeight.w700),
            ),
          ),
          TextButton(
            key: const Key('back_to_own'),
            onPressed: () => ref.read(activeChildProvider.notifier).state = null,
            child: Text(context.t('care.myself')),
          ),
        ],
      ),
    );
  }
}
