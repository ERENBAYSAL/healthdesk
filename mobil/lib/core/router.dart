import 'package:flutter/foundation.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../features/auth/forgot_screen.dart';
import '../features/auth/login_screen.dart';
import '../features/auth/register_screen.dart';
import '../features/home/home_shell.dart';
import '../features/onboarding/onboarding_screen.dart';
import 'providers.dart';

const _authPaths = {'/login', '/register', '/forgot'};

/// Yönlendirme kuralı (test edilebilsin diye ayrı bir fonksiyon).
///
/// Giriş yapmış kullanıcı yalnızca ana sayfayı görür. Girişsiz ve tanıtımı henüz görmemiş
/// kullanıcı yalnızca tanıtımı, görmüşse yalnızca giriş ekranlarını görür.
String? resolveRedirect({
  required bool signedIn,
  required bool onboardingSeen,
  required String location,
}) {
  final onAuthPage = _authPaths.contains(location);

  if (signedIn) {
    return (onAuthPage || location == '/welcome') ? '/home' : null;
  }

  if (!onboardingSeen) {
    return location == '/welcome' ? null : '/welcome';
  }

  if (location == '/welcome') return '/login';

  return onAuthPage ? null : '/login';
}

final routerProvider = Provider<GoRouter>((ref) {
  final refresh = ValueNotifier<int>(0);
  ref.listen(sessionProvider, (_, _) => refresh.value++);
  ref.listen(onboardingSeenProvider, (_, _) => refresh.value++);
  ref.onDispose(refresh.dispose);

  return GoRouter(
    initialLocation: '/home',
    refreshListenable: refresh,
    redirect: (context, state) => resolveRedirect(
      signedIn: ref.read(sessionProvider).isSignedIn,
      onboardingSeen: ref.read(onboardingSeenProvider),
      location: state.matchedLocation,
    ),
    routes: [
      GoRoute(path: '/welcome', builder: (context, state) => const OnboardingScreen()),
      GoRoute(path: '/login', builder: (context, state) => const LoginScreen()),
      GoRoute(path: '/register', builder: (context, state) => const RegisterScreen()),
      GoRoute(path: '/forgot', builder: (context, state) => const ForgotScreen()),
      GoRoute(path: '/home', builder: (context, state) => const HomeShell()),
    ],
  );
});
