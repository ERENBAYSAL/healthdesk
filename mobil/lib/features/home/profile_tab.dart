import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../core/l10n.dart';
import '../../core/providers.dart';
import '../../core/theme.dart';
import '../../widgets/language_button.dart';
import '../../widgets/ui.dart';
import '../account/change_password_screen.dart';
import '../account/delete_account_screen.dart';
import '../care/family_screen.dart';
import '../profile/health_profile_screen.dart';

class ProfileTab extends ConsumerWidget {
  const ProfileTab({super.key});

  Future<void> _logout(WidgetRef ref) async {
    final token = ref.read(sessionProvider).token;
    try {
      await ref.read(authApiProvider).logout(token: token);
    } catch (_) {
      // Sunucuya ulasilamasa bile cihazdaki oturum kapatilir.
    }
    await ref.read(sessionProvider.notifier).signOut();
  }

  Future<void> _pickTheme(BuildContext context, WidgetRef ref) async {
    final picked = await showModalBottomSheet<ThemeMode>(
      context: context,
      showDragHandle: true,
      builder: (sheetContext) => SafeArea(
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            for (final mode in ThemeMode.values)
              ListTile(
                key: Key('theme_${mode.name}'),
                contentPadding: const EdgeInsets.symmetric(horizontal: 24),
                title: Text(sheetContext.t('mobile.theme_${mode.name}')),
                trailing: mode == ref.read(themeProvider) ? Icon(Icons.check, color: sheetContext.hd.blue) : null,
                onTap: () => Navigator.of(sheetContext).pop(mode),
              ),
          ],
        ),
      ),
    );
    if (picked != null) await ref.read(themeProvider.notifier).choose(picked);
  }

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final hd = context.hd;

    return Scaffold(
      appBar: AppBar(title: Text(context.t('nav.profile'))),
      body: ListView(
        padding: EdgeInsets.fromLTRB(20, 8, 20, 24 + MediaQuery.paddingOf(context).bottom),
        children: [
          if (ref.watch(sessionProvider).mustChangePassword) ...[
            Container(
              padding: const EdgeInsets.fromLTRB(18, 16, 18, 8),
              decoration: BoxDecoration(color: hd.softOf(hd.orange), borderRadius: BorderRadius.circular(22)),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(context.t('auth.temp_banner'), style: TextStyle(color: hd.orange, height: 1.4)),
                  TextButton(
                    key: const Key('temp_banner_action'),
                    onPressed: () => openPage<void>(context, const ChangePasswordScreen()),
                    child: Text(context.t('mobile.pw_change')),
                  ),
                ],
              ),
            ),
            const SizedBox(height: 16),
          ],
          ref.watch(meProvider).when(
                skipLoadingOnReload: true,
                data: (user) => HdHero(
                  child: Row(
                    children: [
                      HdAvatar(name: user.name, size: 62),
                      const SizedBox(width: 16),
                      Expanded(
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Text(user.name, style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 21, letterSpacing: -0.6, height: 1.2)),
                            const SizedBox(height: 3),
                            Text(user.email, style: const TextStyle(color: Color(0xFFDCEBFF))),
                          ],
                        ),
                      ),
                    ],
                  ),
                ),
                loading: () => const Padding(padding: EdgeInsets.all(24), child: Center(child: CircularProgressIndicator())),
                error: (error, _) => RetryBox(error: error, onRetry: () => ref.invalidate(meProvider)),
              ),
          const SizedBox(height: 16),
          HdCard(
            padding: const EdgeInsets.symmetric(vertical: 6),
            child: Column(
              children: [
                MenuRow(icon: Icons.favorite_outline, title: context.t('nav.health_profile'), onTap: () => openPage<void>(context, const HealthProfileScreen())),
                MenuRow(icon: Icons.family_restroom, title: context.t('care.family_title'), onTap: () => openPage<void>(context, const FamilyScreen()), last: true),
              ],
            ),
          ),
          SectionTitle(context.t('mobile.settings')),
          HdCard(
            padding: const EdgeInsets.symmetric(vertical: 6),
            child: Column(
              children: [
                MenuRow(icon: Icons.language, title: context.t('mobile.language'), trailing: const LanguageButton()),
                MenuRow(
                  key: const Key('theme'),
                  icon: Icons.dark_mode_outlined,
                  title: context.t('mobile.theme'),
                  subtitle: context.t('mobile.theme_${ref.watch(themeProvider).name}'),
                  onTap: () => _pickTheme(context, ref),
                ),
                MenuRow(icon: Icons.lock_outline, title: context.t('mobile.pw_change'), onTap: () => openPage<void>(context, const ChangePasswordScreen()), last: true),
              ],
            ),
          ),
          const SizedBox(height: 22),
          OutlinedButton.icon(onPressed: () => _logout(ref), icon: const Icon(Icons.logout), label: Text(context.t('mobile.logout'))),
          const SizedBox(height: 8),
          TextButton.icon(
            key: const Key('delete_account'),
            style: TextButton.styleFrom(foregroundColor: hd.red, minimumSize: const Size.fromHeight(48)),
            onPressed: () => openPage<void>(context, const DeleteAccountScreen()),
            icon: const Icon(Icons.delete_outline),
            label: Text(context.t('mobile.acct_delete')),
          ),
        ],
      ),
    );
  }
}
