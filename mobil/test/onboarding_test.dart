import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:healthdesk_mobile/core/l10n.dart';
import 'package:healthdesk_mobile/core/providers.dart';
import 'package:healthdesk_mobile/core/router.dart';
import 'package:healthdesk_mobile/core/storage.dart';
import 'package:healthdesk_mobile/features/onboarding/onboarding_screen.dart';

const texts = {
  'mobile.onb_skip': 'Skip',
  'mobile.onb_next': 'Next',
  'mobile.onb_start': 'Get started',
  'mobile.onb_1_title': 'Title one',
  'mobile.onb_1_body': 'Body one',
  'mobile.onb_2_title': 'Title two',
  'mobile.onb_2_body': 'Body two',
  'mobile.onb_3_title': 'Title three',
  'mobile.onb_3_body': 'Body three',
};

String? redirect({required bool signedIn, required bool seen, required String at}) =>
    resolveRedirect(signedIn: signedIn, onboardingSeen: seen, location: at);

Future<ProviderContainer> pumpOnboarding(WidgetTester tester, MemoryStorage storage) async {
  tester.view.physicalSize = const Size(800, 2400);
  tester.view.devicePixelRatio = 1.0;
  addTearDown(tester.view.reset);

  await tester.pumpWidget(
    ProviderScope(
      overrides: [
        storageProvider.overrideWithValue(storage),
        initialOnboardingSeenProvider.overrideWithValue(false),
      ],
      child: I18n(
        translations: Translations(code: 'en', current: texts),
        child: const MaterialApp(home: OnboardingScreen()),
      ),
    ),
  );
  await tester.pumpAndSettle();

  return ProviderScope.containerOf(tester.element(find.byType(MaterialApp)));
}

void main() {
  test('yönlendirme kuralları', () {
    // Giriş yapmış kullanıcı: yalnızca ana sayfa.
    expect(redirect(signedIn: true, seen: true, at: '/home'), isNull);
    expect(redirect(signedIn: true, seen: false, at: '/home'), isNull);
    expect(redirect(signedIn: true, seen: true, at: '/login'), '/home');
    expect(redirect(signedIn: true, seen: false, at: '/welcome'), '/home');

    // Girişsiz ve tanıtımı görmemiş: yalnızca tanıtım.
    expect(redirect(signedIn: false, seen: false, at: '/home'), '/welcome');
    expect(redirect(signedIn: false, seen: false, at: '/login'), '/welcome');
    expect(redirect(signedIn: false, seen: false, at: '/register'), '/welcome');
    expect(redirect(signedIn: false, seen: false, at: '/welcome'), isNull);

    // Girişsiz ve tanıtımı görmüş: yalnızca giriş ekranları.
    expect(redirect(signedIn: false, seen: true, at: '/home'), '/login');
    expect(redirect(signedIn: false, seen: true, at: '/welcome'), '/login');
    expect(redirect(signedIn: false, seen: true, at: '/login'), isNull);
    expect(redirect(signedIn: false, seen: true, at: '/register'), isNull);
    expect(redirect(signedIn: false, seen: true, at: '/forgot'), isNull);
  });

  test('bellek depolaması tanıtımı varsayılan olarak görülmemiş sayar', () async {
    final storage = MemoryStorage();
    expect(storage.onboardingSeen, isFalse);

    await storage.saveOnboardingSeen();
    expect(storage.onboardingSeen, isTrue);
  });

  test('tanıtım görüldü olarak işaretlenir ve saklanır', () async {
    final storage = MemoryStorage();
    final controller = OnboardingController(storage, false);
    addTearDown(controller.dispose);

    await controller.markSeen();

    expect(controller.state, isTrue);
    expect(storage.onboardingSeen, isTrue);
  });

  testWidgets('sayfalar ilerler, son sayfadaki düğme tanıtımı bitirir', (tester) async {
    final storage = MemoryStorage();
    final container = await pumpOnboarding(tester, storage);

    expect(find.text('Title one'), findsOneWidget);
    expect(find.text('Next'), findsOneWidget);

    await tester.tap(find.byKey(const Key('onb_next')));
    await tester.pumpAndSettle();
    expect(find.text('Title two'), findsOneWidget);

    await tester.tap(find.byKey(const Key('onb_next')));
    await tester.pumpAndSettle();
    expect(find.text('Title three'), findsOneWidget);
    expect(find.text('Get started'), findsOneWidget);
    expect(container.read(onboardingSeenProvider), isFalse);

    await tester.tap(find.byKey(const Key('onb_next')));
    await tester.pumpAndSettle();

    expect(container.read(onboardingSeenProvider), isTrue);
    expect(storage.onboardingSeen, isTrue);
  });

  testWidgets('atla düğmesi tanıtımı bitirir', (tester) async {
    final storage = MemoryStorage();
    final container = await pumpOnboarding(tester, storage);

    await tester.tap(find.byKey(const Key('onb_skip')));
    await tester.pumpAndSettle();

    expect(container.read(onboardingSeenProvider), isTrue);
    expect(storage.onboardingSeen, isTrue);
  });

  testWidgets('atla düğmesi son sayfada gizlenir', (tester) async {
    await pumpOnboarding(tester, MemoryStorage());

    expect(find.byKey(const Key('onb_skip')), findsOneWidget);

    await tester.tap(find.byKey(const Key('onb_next')));
    await tester.pumpAndSettle();
    await tester.tap(find.byKey(const Key('onb_next')));
    await tester.pumpAndSettle();

    expect(find.byKey(const Key('onb_skip')), findsNothing);
  });
}
