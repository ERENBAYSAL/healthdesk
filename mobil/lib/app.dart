import 'package:flutter/material.dart';
import 'package:flutter_localizations/flutter_localizations.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import 'core/l10n.dart';
import 'core/providers.dart';
import 'core/router.dart';
import 'core/theme.dart';

class HealthDeskApp extends ConsumerWidget {
  const HealthDeskApp({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final code = ref.watch(localeProvider);
    // Dil degisirken onceki metinler yenileri yuklenene kadar ekranda kalir.
    final translations = ref.watch(translationsProvider).valueOrNull;
    final router = ref.watch(routerProvider);

    return MaterialApp.router(
      title: 'HealthDesk',
      debugShowCheckedModeBanner: false,
      theme: buildTheme(),
      darkTheme: buildTheme(Brightness.dark),
      themeMode: ref.watch(themeProvider),
      routerConfig: router,
      locale: Locale(code),
      supportedLocales: [for (final language in supportedLanguages) Locale(language.code)],
      localizationsDelegates: const [
        GlobalMaterialLocalizations.delegate,
        GlobalWidgetsLocalizations.delegate,
        GlobalCupertinoLocalizations.delegate,
      ],
      builder: (context, child) {
        if (translations == null) {
          return ColoredBox(
            color: context.hd.page,
            child: const Center(child: CircularProgressIndicator()),
          );
        }
        return I18n(translations: translations, child: child ?? const SizedBox.shrink());
      },
    );
  }
}
