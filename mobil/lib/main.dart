import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import 'app.dart';
import 'core/l10n.dart';
import 'core/providers.dart';
import 'core/session.dart';
import 'core/storage.dart';
import 'widgets/splash_gate.dart';

Future<void> main() async {
  WidgetsFlutterBinding.ensureInitialized();

  final storage = await PlatformStorage.create();

  String? token;
  try {
    token = await storage.readToken();
  } catch (_) {
    token = null;
  }

  runApp(
    ProviderScope(
      overrides: [
        storageProvider.overrideWithValue(storage),
        initialSessionProvider.overrideWithValue(Session(token: token)),
        initialLanguageProvider.overrideWithValue(resolveLanguage(storage.savedLocale)),
        initialOnboardingSeenProvider.overrideWithValue(storage.onboardingSeen),
      ],
      child: const SplashGate(child: HealthDeskApp()),
    ),
  );
}
