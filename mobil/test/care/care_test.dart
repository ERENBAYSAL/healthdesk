import 'dart:convert';
import 'dart:io';
import 'dart:typed_data';

import 'package:dio/dio.dart';
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:healthdesk_mobile/core/api_client.dart';
import 'package:healthdesk_mobile/core/l10n.dart';
import 'package:healthdesk_mobile/core/providers.dart';
import 'package:healthdesk_mobile/core/session.dart';
import 'package:healthdesk_mobile/core/storage.dart';
import 'package:healthdesk_mobile/core/theme.dart';
import 'package:healthdesk_mobile/features/care/calculator_screen.dart';
import 'package:healthdesk_mobile/features/care/care.dart';
import 'package:healthdesk_mobile/features/care/care_api.dart';
import 'package:healthdesk_mobile/features/care/family_screen.dart';
import 'package:healthdesk_mobile/features/care/medications_screen.dart';
import 'package:healthdesk_mobile/features/care/sharing_screen.dart';
import 'package:healthdesk_mobile/features/care/tracking_screen.dart';
import 'package:healthdesk_mobile/features/care/triage_screen.dart';
import 'package:intl/date_symbol_data_local.dart';

import 'fake_care_api.dart';

Map<String, String> _turkish() =>
    (jsonDecode(File('assets/l10n/tr.json').readAsStringSync()) as Map<String, dynamic>).map((key, value) => MapEntry(key, '$value'));

Future<ProviderContainer> pump(WidgetTester tester, Widget screen, FakeCareApi api, {double height = 2600}) async {
  tester.view.physicalSize = Size(390, height);
  tester.view.devicePixelRatio = 1;
  addTearDown(tester.view.reset);

  await tester.pumpWidget(
    ProviderScope(
      overrides: [
        storageProvider.overrideWithValue(MemoryStorage()),
        initialSessionProvider.overrideWithValue(const Session(token: 'tok')),
        careApiProvider.overrideWithValue(api),
      ],
      child: I18n(translations: Translations(code: 'tr', current: _turkish()), child: MaterialApp(theme: buildTheme(), home: screen)),
    ),
  );
  await tester.pumpAndSettle();
  return ProviderScope.containerOf(tester.element(find.byType(MaterialApp)));
}

class _Recorder implements HttpClientAdapter {
  final List<RequestOptions> calls = [];

  @override
  Future<ResponseBody> fetch(RequestOptions options, Stream<Uint8List>? requestStream, Future<void>? cancelFuture) async {
    calls.add(options);
    return ResponseBody.fromString('{}', 200, headers: {
      Headers.contentTypeHeader: [Headers.jsonContentType],
    });
  }

  @override
  void close({bool force = false}) {}
}

void main() {
  setUpAll(() => initializeDateFormatting('tr'));

  test('çocuk adına yapılan istek çocuğun numarasını taşır, kendi isteği taşımaz', () async {
    final adapter = _Recorder();
    int? active;
    final client = ApiClient(baseUrl: 'http://test', readToken: () => 't', readLanguage: () => 'tr', readPatientId: () => active, adapter: adapter);

    await client.get('/appointments');
    active = 7;
    await client.get('/appointments');

    expect(adapter.calls.first.headers.containsKey('X-Patient-Id'), isFalse);
    expect(adapter.calls.last.headers['X-Patient-Id'], '7');
  });

  test('hesap değişince seçili çocuk sıfırlanır', () async {
    final container = ProviderContainer(overrides: [
      storageProvider.overrideWithValue(MemoryStorage()),
      initialSessionProvider.overrideWithValue(const Session(token: 'a')),
    ]);
    addTearDown(container.dispose);

    container.read(activeChildProvider.notifier).state = const ActiveChild(3, 'Elif');
    expect(container.read(identityProvider), ('a', 3));
    await container.read(sessionProvider.notifier).signOut();
    expect(container.read(activeChildProvider), isNull);
  });

  test('hesaplayıcı web ile aynı sonucu verir', () {
    const result = HealthCalculator(male: false, age: 41, cm: 178, kg: 82, activity: 'light');
    expect(result.bmi, 25.9);
    expect(result.category, 'overweight');
    expect(result.healthyRange, (58.6, 78.9));
    expect(result.calories, 2155);
    expect(result.pulse, (90, 125));
  });

  testWidgets('tansiyon eklenir ve tehlikeli değerde uyarı çıkar', (tester) async {
    final api = FakeCareApi();
    await pump(tester, const TrackingScreen(), api);
    expect(find.text('Henüz ölçüm eklemediniz.'), findsOneWidget);

    await tester.tap(find.byKey(const Key('add_measurement')));
    await tester.pumpAndSettle();
    await tester.enterText(find.byKey(const Key('value')), '185');
    await tester.enterText(find.byKey(const Key('value2')), '95');
    await tester.tap(find.byKey(const Key('save_measurement')));
    await tester.pumpAndSettle();

    expect(api.calls, ['add pressure 185.0/95.0 null']);
    expect(find.byKey(const Key('care_warning')), findsOneWidget);
  });

  testWidgets('bugünkü doz alındı olarak işaretlenir, ilaç bitirilir', (tester) async {
    final api = FakeCareApi(
      meds: const Medications(
        today: [Dose(planId: 4, name: 'Amlodipin', time: '09:00', taken: false, late: true)],
        plans: [MedicinePlan(id: 4, name: 'Amlodipin', times: ['09:00'])],
      ),
    );
    await pump(tester, const MedicationsScreen(), api);
    expect(find.text('Saati geçti'), findsOneWidget);

    await tester.tap(find.byKey(const Key('dose_4_09:00')));
    await tester.pumpAndSettle();
    expect(api.calls.last, 'dose 4 09:00 true');
    expect(find.text('Alındı'), findsOneWidget);

    await tester.tap(find.byKey(const Key('finish_4')));
    await tester.pumpAndSettle();
    await tester.tap(find.byKey(const Key('confirm_yes')));
    await tester.pumpAndSettle();
    expect(api.calls.last, 'finish 4');
  });

  testWidgets('reçetedeki ilaç önerilen saatle eklenir', (tester) async {
    final api = FakeCareApi(meds: const Medications(suggestions: [MedicinePlan(prescriptionItemId: 8, name: 'Aspirin 100 mg', times: ['13:00'])]));
    await pump(tester, const MedicationsScreen(), api);

    await tester.tap(find.text('Saatleri ayarla'));
    await tester.pumpAndSettle();
    await tester.ensureVisible(find.byKey(const Key('save_medicine')));
    await tester.tap(find.byKey(const Key('save_medicine')));
    await tester.pumpAndSettle();

    expect(api.calls, ['save null Aspirin 100 mg [13:00] 8']);
  });

  testWidgets('veli çocuğun kayıtlarına geçer ve kendine döner', (tester) async {
    final api = FakeCareApi(family: [Child(id: 5, name: 'Elif Yıldırım', birthDate: DateTime(2020, 5), isMinor: true)]);
    final container = await pump(tester, const FamilyScreen(), api);

    await tester.tap(find.byKey(const Key('open_child_5')));
    await tester.pumpAndSettle();
    expect(container.read(activeChildProvider)?.id, 5);
    expect(find.text('Elif Yıldırım adına işlem yapıyorsunuz'), findsOneWidget);

    await tester.tap(find.byKey(const Key('back_to_own')));
    await tester.pumpAndSettle();
    expect(container.read(activeChildProvider), isNull);
  });

  testWidgets('doktorun veri izni kapatılır', (tester) async {
    final api = FakeCareApi(share: const Sharing(byDefault: true, doctors: [SharedDoctor(id: 2, name: 'Dr. Ayşe', specialty: 'Kardiyoloji', allowed: true)]));
    await pump(tester, const SharingScreen(), api);

    await tester.tap(find.byKey(const Key('share_2')));
    await tester.pumpAndSettle();

    expect(api.calls, ['share 2 false']);
    expect(find.text('Yalnızca kendi kayıtlarını görür'), findsOneWidget);
  });

  testWidgets('hızlı değerlendirme her soru cevaplanınca sonuç verir', (tester) async {
    final api = FakeCareApi(
      categories: const [TriageCategory(key: 'chest', label: 'Göğüs Ağrısı', questions: {'radiates': 'Yayılıyor mu?'})],
      outcome: const TriageOutcome(urgency: 'critical', level: 'Bugün başvurun', recommendation: 'x', specialty: 'Kardiyoloji', specialtyLabel: 'Kardiyoloji', steps: ['112']),
    );
    await pump(tester, const TriageScreen(), api);

    await tester.tap(find.byKey(const Key('cat_chest')));
    await tester.pumpAndSettle();
    for (final key in ['radiates_yes', 'duration_new', 'severity_mild']) {
      await tester.tap(find.byKey(Key(key)));
      await tester.pump();
    }
    await tester.tap(find.byKey(const Key('see_result')));
    await tester.pumpAndSettle();

    expect(api.calls, ['triage chest {radiates: true} new mild']);
    expect(find.text('Bugün başvurun'), findsOneWidget);
    expect(find.byKey(const Key('call_112')), findsOneWidget);
  });
}
