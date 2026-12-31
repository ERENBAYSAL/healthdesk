import 'package:flutter/material.dart' show ThemeMode;
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../features/auth/auth_api.dart';
import 'api_client.dart';
import 'config.dart';
import 'l10n.dart';
import 'session.dart';
import 'storage.dart';

final storageProvider = Provider<AppStorage>(
  (ref) => throw UnimplementedError('storageProvider must be overridden'),
);

final initialSessionProvider = Provider<Session>((ref) => const Session());
final initialLanguageProvider = Provider<String>((ref) => 'tr');

final sessionProvider = StateNotifierProvider<SessionController, Session>(
  (ref) => SessionController(ref.watch(storageProvider), ref.watch(initialSessionProvider)),
);

class LocaleController extends StateNotifier<String> {
  LocaleController(this._storage, String initial) : super(initial);

  final AppStorage _storage;

  Future<void> setLanguage(String code) async {
    final resolved = resolveLanguage(code);
    state = resolved;
    await _storage.saveLocale(resolved);
  }
}

final localeProvider = StateNotifierProvider<LocaleController, String>(
  (ref) => LocaleController(ref.watch(storageProvider), ref.watch(initialLanguageProvider)),
);

/// Velinin adına işlem yaptığı çocuk; null ise hesabın sahibi. Oturum değişince sıfırlanır.
class ActiveChild {
  const ActiveChild(this.id, this.name);

  final int id;
  final String name;
}

final activeChildProvider = StateProvider<ActiveChild?>((ref) {
  ref.watch(sessionProvider.select((session) => session.token));
  return null;
});

/// Hastaya ait her liste bunu izler: hesap ya da işlem yapılan kişi değişince yeniden yüklenir.
final identityProvider = Provider<(String?, int?)>(
  (ref) => (ref.watch(sessionProvider.select((session) => session.token)), ref.watch(activeChildProvider)?.id),
);

class ThemeController extends StateNotifier<ThemeMode> {
  ThemeController(this._storage) : super(ThemeMode.values.asNameMap()[_storage.savedTheme] ?? ThemeMode.system);

  final AppStorage _storage;

  Future<void> choose(ThemeMode mode) async {
    state = mode;
    await _storage.saveTheme(mode == ThemeMode.system ? null : mode.name);
  }
}

final themeProvider = StateNotifierProvider<ThemeController, ThemeMode>((ref) => ThemeController(ref.watch(storageProvider)));

final translationsProvider = FutureProvider<Translations>(
  (ref) => Translations.load(ref.watch(localeProvider)),
);

final apiClientProvider = Provider<ApiClient>((ref) {
  return ApiClient(
    baseUrl: AppConfig.baseUrl,
    readToken: () => ref.read(sessionProvider).token,
    readLanguage: () => ref.read(localeProvider),
    readPatientId: () => ref.read(activeChildProvider)?.id,
    onUnauthorized: () {
      ref.read(sessionProvider.notifier).signOut();
    },
  );
});

final authApiProvider = Provider<AuthApi>((ref) => HttpAuthApi(ref.watch(apiClientProvider)));

/// The signed-in user as the server sees it; reloaded whenever the token changes.
final meProvider = FutureProvider<AppUser>((ref) async {
  final token = ref.watch(sessionProvider.select((session) => session.token));
  if (token == null) {
    throw const ApiException(statusCode: 401);
  }
  return ref.watch(authApiProvider).me();
});

class OnboardingController extends StateNotifier<bool> {
  OnboardingController(this._storage, bool initial) : super(initial);

  final AppStorage _storage;

  /// Tanıtım görüldü ya da atlandı; bir daha gösterilmez.
  Future<void> markSeen() async {
    state = true;
    await _storage.saveOnboardingSeen();
  }
}

final initialOnboardingSeenProvider = Provider<bool>((ref) => true);

final onboardingSeenProvider = StateNotifierProvider<OnboardingController, bool>(
  (ref) => OnboardingController(ref.watch(storageProvider), ref.watch(initialOnboardingSeenProvider)),
);
