import 'dart:convert';
import 'dart:typed_data';

import 'package:dio/dio.dart';
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:healthdesk_mobile/core/api_client.dart';
import 'package:healthdesk_mobile/core/l10n.dart';
import 'package:healthdesk_mobile/core/providers.dart';
import 'package:healthdesk_mobile/core/storage.dart';
import 'package:healthdesk_mobile/features/profile/health_profile.dart';
import 'package:healthdesk_mobile/features/profile/health_profile_api.dart';
import 'package:healthdesk_mobile/features/profile/health_profile_providers.dart';
import 'package:healthdesk_mobile/features/profile/health_profile_screen.dart';

class FakeHealthProfileApi implements HealthProfileApi {
  FakeHealthProfileApi({this.profile, this.error});

  HealthProfile? profile;
  final ApiException? error;
  HealthProfile? saved;

  @override
  Future<HealthProfile?> get() async => profile;

  @override
  Future<void> save(HealthProfile value) async {
    if (error != null) throw error!;
    saved = value;
  }
}

class StatusAdapter implements HttpClientAdapter {
  StatusAdapter(this.status);

  final int status;

  @override
  Future<ResponseBody> fetch(RequestOptions options, Stream<Uint8List>? requestStream, Future<void>? cancelFuture) async {
    return ResponseBody.fromString(
      jsonEncode({'message': 'x'}),
      status,
      headers: {
        Headers.contentTypeHeader: [Headers.jsonContentType],
      },
    );
  }

  @override
  void close({bool force = false}) {}
}

const texts = {
  'nav.health_profile': 'Health profile',
  'patient.save': 'Save',
  'account.saved': 'Saved.',
  'mobile.error_generic': 'Something went wrong.',
  'mobile.retry': 'Retry',
};

const existing = HealthProfile(
  tcNo: '12345678901',
  birthDate: '1990-05-20',
  phone: '5551112233',
  bloodType: 'A+',
  heightCm: 168,
  organDonor: true,
);

Future<void> pumpProfile(WidgetTester tester, FakeHealthProfileApi api) async {
  tester.view.physicalSize = const Size(800, 4000);
  tester.view.devicePixelRatio = 1.0;
  addTearDown(tester.view.reset);

  await tester.pumpWidget(
    ProviderScope(
      overrides: [
        storageProvider.overrideWithValue(MemoryStorage()),
        healthProfileApiProvider.overrideWithValue(api),
      ],
      child: I18n(
        translations: Translations(code: 'en', current: texts),
        child: const MaterialApp(home: HealthProfileScreen()),
      ),
    ),
  );
  await tester.pumpAndSettle();
}

void main() {
  test('profil JSON\'u okunur, tarih ve boş metinler düzeltilir', () {
    final p = HealthProfile.fromJson({
      'tc_no': '12345678901',
      'birth_date': '1990-05-20T00:00:00.000000Z',
      'phone': '555',
      'address': '   ',
      'gender': 'female',
      'height_cm': 168,
      'weight_kg': '61',
      'organ_donor': 1,
    });

    expect(p.birthDate, '1990-05-20');
    expect(p.address, isNull);
    expect(p.heightCm, 168);
    expect(p.weightKg, 61);
    expect(p.organDonor, isTrue);
  });

  test('boş alanlar sunucuya null gider', () {
    final json = const HealthProfile(tcNo: '1', phone: '2').toJson();

    expect(json['tc_no'], '1');
    expect(json['address'], isNull);
    expect(json['height_cm'], isNull);
    expect(json['organ_donor'], false);
    expect(json.containsKey('has_sgk'), isFalse);
  });

  test('profil yoksa (404) null döner, 500 hata fırlatır', () async {
    HttpHealthProfileApi build(int status) => HttpHealthProfileApi(
          ApiClient(
            baseUrl: 'http://test',
            readToken: () => 'tok',
            readLanguage: () => 'tr',
            adapter: StatusAdapter(status),
          ),
        );

    expect(await build(404).get(), isNull);
    await expectLater(build(500).get(), throwsA(isA<ApiException>()));
  });

  testWidgets('kayıtlı bilgiler forma dolar', (tester) async {
    await pumpProfile(tester, FakeHealthProfileApi(profile: existing));

    expect(find.text('5551112233'), findsOneWidget);
    expect(find.text('1990-05-20'), findsOneWidget);
    expect(find.text('168'), findsOneWidget);
  });

  testWidgets('değiştirilen alan sunucuya gönderilir', (tester) async {
    final api = FakeHealthProfileApi(profile: existing);
    await pumpProfile(tester, api);

    await tester.enterText(find.byKey(const Key('phone')), '5550000000');
    await tester.tap(find.byKey(const Key('save')));
    await tester.pumpAndSettle();

    expect(api.saved?.phone, '5550000000');
    expect(api.saved?.tcNo, '12345678901');
    expect(api.saved?.bloodType, 'A+');
    expect(api.saved?.organDonor, isTrue);
  });

  testWidgets('sunucu hatası ilgili alanın altında gösterilir', (tester) async {
    final api = FakeHealthProfileApi(
      profile: existing,
      error: const ApiException(statusCode: 422, fieldErrors: {
        'tc_no': ['TC kimlik no geçersiz.'],
      }),
    );
    await pumpProfile(tester, api);

    await tester.tap(find.byKey(const Key('save')));
    await tester.pumpAndSettle();

    expect(find.text('TC kimlik no geçersiz.'), findsOneWidget);
    expect(api.saved, isNull);
  });
}
