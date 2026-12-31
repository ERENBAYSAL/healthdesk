import 'dart:convert';
import 'dart:typed_data';

import 'package:dio/dio.dart';
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:healthdesk_mobile/widgets/ui.dart';
import 'package:healthdesk_mobile/core/api_client.dart';
import 'package:healthdesk_mobile/core/l10n.dart';
import 'package:healthdesk_mobile/core/providers.dart';
import 'package:healthdesk_mobile/core/session.dart';
import 'package:healthdesk_mobile/core/storage.dart';
import 'package:healthdesk_mobile/features/account/account_api.dart';
import 'package:healthdesk_mobile/features/account/account_providers.dart';
import 'package:healthdesk_mobile/features/account/change_password_screen.dart';
import 'package:healthdesk_mobile/features/account/delete_account_screen.dart';

const texts = {
  'mobile.pw_change': 'Change password',
  'mobile.pw_current': 'Current password',
  'mobile.pw_changed': 'Your password has been changed.',
  'mobile.acct_delete': 'Delete my account',
  'mobile.acct_delete_warn': 'Your account will be deleted.',
  'mobile.acct_delete_title': 'Delete your account?',
  'mobile.acct_delete_submit': 'Delete account',
  'mobile.appt_keep': 'Keep it',
  'mobile.password_mismatch': 'Passwords do not match.',
  'mobile.error_generic': 'Something went wrong.',
  'auth.new_password': 'New password',
  'auth.password_confirm': 'Repeat password',
  'account.save': 'Save',
};

class FakeAccountApi implements AccountApi {
  FakeAccountApi({this.error});

  final ApiException? error;
  final List<String> changes = [];
  final List<String> deletions = [];

  @override
  Future<void> changePassword({required String current, required String password, required String confirmation}) async {
    if (error != null) throw error!;
    changes.add('$current|$password|$confirmation');
  }

  @override
  Future<void> deleteAccount(String password) async {
    if (error != null) throw error!;
    deletions.add(password);
  }
}

class RecordingAdapter implements HttpClientAdapter {
  final List<RequestOptions> calls = [];

  @override
  Future<ResponseBody> fetch(RequestOptions options, Stream<Uint8List>? requestStream, Future<void>? cancelFuture) async {
    calls.add(options);

    return ResponseBody.fromString(
      jsonEncode({'ok': true}),
      200,
      headers: {
        Headers.contentTypeHeader: [Headers.jsonContentType],
      },
    );
  }

  @override
  void close({bool force = false}) {}
}

Future<ProviderContainer> pumpAccount(
  WidgetTester tester,
  Widget screen,
  FakeAccountApi api, {
  Session session = const Session(token: 'tok'),
}) async {
  tester.view.physicalSize = const Size(800, 2400);
  tester.view.devicePixelRatio = 1.0;
  addTearDown(tester.view.reset);

  await tester.pumpWidget(
    ProviderScope(
      overrides: [
        storageProvider.overrideWithValue(MemoryStorage()),
        initialSessionProvider.overrideWithValue(session),
        accountApiProvider.overrideWithValue(api),
      ],
      child: I18n(
        translations: Translations(code: 'en', current: texts),
        child: MaterialApp(home: screen),
      ),
    ),
  );
  await tester.pumpAndSettle();

  return ProviderScope.containerOf(tester.element(find.byType(MaterialApp)));
}

Future<void> fillPasswords(WidgetTester tester, {String confirm = 'Yeni12345'}) async {
  await tester.enterText(find.byKey(const Key('current')), 'Eski12345');
  await tester.enterText(find.byKey(const Key('new')), 'Yeni12345');
  await tester.enterText(find.byKey(const Key('confirm')), confirm);
  await tester.pump();
}

void main() {
  test('hesap API\'si doğru uçlara gider', () async {
    final adapter = RecordingAdapter();
    final api = HttpAccountApi(
      ApiClient(baseUrl: 'http://test', readToken: () => 'tok', readLanguage: () => 'de', adapter: adapter),
    );

    await api.changePassword(current: 'a', password: 'b', confirmation: 'b');
    final change = adapter.calls.last;
    expect(change.method, 'POST');
    expect(change.uri.path, '/api/password/change');
    expect(change.data, {'current_password': 'a', 'password': 'b', 'password_confirmation': 'b'});

    await api.deleteAccount('secret');
    final delete = adapter.calls.last;
    expect(delete.method, 'DELETE');
    expect(delete.uri.path, '/api/account');
    expect(delete.data, {'password': 'secret'});
    expect(delete.headers['Authorization'], 'Bearer tok');
    expect(delete.headers['Accept-Language'], 'de');
  });

  test('geçici şifre uyarısı şifre değişince kalkar, oturum korunur', () {
    final controller = SessionController(MemoryStorage(), const Session(token: 'tok', mustChangePassword: true));

    controller.markPasswordChanged();

    expect(controller.state.mustChangePassword, isFalse);
    expect(controller.state.token, 'tok');
  });

  testWidgets('şifre değişince sunucuya gider ve geçici şifre uyarısı kalkar', (tester) async {
    final api = FakeAccountApi();
    final container = await pumpAccount(
      tester,
      const ChangePasswordScreen(),
      api,
      session: const Session(token: 'tok', mustChangePassword: true),
    );

    expect(tester.widget<BusyButton>(find.byKey(const Key('save'))).onPressed, isNull);

    await fillPasswords(tester);
    expect(tester.widget<BusyButton>(find.byKey(const Key('save'))).onPressed, isNotNull);

    await tester.tap(find.byKey(const Key('save')));
    await tester.pumpAndSettle();

    expect(api.changes, ['Eski12345|Yeni12345|Yeni12345']);
    expect(container.read(sessionProvider).mustChangePassword, isFalse);
  });

  testWidgets('şifreler uyuşmazsa uyarı gösterilir ve istek gitmez', (tester) async {
    final api = FakeAccountApi();
    await pumpAccount(tester, const ChangePasswordScreen(), api);

    await fillPasswords(tester, confirm: 'Baska12345');
    await tester.tap(find.byKey(const Key('save')));
    await tester.pumpAndSettle();

    expect(find.text('Passwords do not match.'), findsOneWidget);
    expect(api.changes, isEmpty);
  });

  testWidgets('yanlış mevcut şifre ilgili alanın altında gösterilir', (tester) async {
    final api = FakeAccountApi(
      error: const ApiException(statusCode: 422, fieldErrors: {
        'current_password': ['The current password is incorrect.'],
      }),
    );
    final container = await pumpAccount(
      tester,
      const ChangePasswordScreen(),
      api,
      session: const Session(token: 'tok', mustChangePassword: true),
    );

    await fillPasswords(tester);
    await tester.tap(find.byKey(const Key('save')));
    await tester.pumpAndSettle();

    expect(find.text('The current password is incorrect.'), findsOneWidget);
    expect(container.read(sessionProvider).mustChangePassword, isTrue);
  });

  testWidgets('onaydan sonra hesap silinir ve oturum kapanır', (tester) async {
    final api = FakeAccountApi();
    final container = await pumpAccount(tester, const DeleteAccountScreen(), api);

    expect(tester.widget<BusyButton>(find.byKey(const Key('delete'))).onPressed, isNull);

    await tester.enterText(find.byKey(const Key('password')), 'Sifre12345');
    await tester.pump();
    await tester.tap(find.byKey(const Key('delete')));
    await tester.pumpAndSettle();

    expect(find.text('Delete your account?'), findsOneWidget);
    expect(api.deletions, isEmpty);

    await tester.tap(find.byKey(const Key('confirm_delete')));
    await tester.pumpAndSettle();

    expect(api.deletions, ['Sifre12345']);
    expect(container.read(sessionProvider).isSignedIn, isFalse);
  });

  testWidgets('vazgeçilirse hesap silinmez', (tester) async {
    final api = FakeAccountApi();
    final container = await pumpAccount(tester, const DeleteAccountScreen(), api);

    await tester.enterText(find.byKey(const Key('password')), 'Sifre12345');
    await tester.pump();
    await tester.tap(find.byKey(const Key('delete')));
    await tester.pumpAndSettle();
    await tester.tap(find.byKey(const Key('keep')));
    await tester.pumpAndSettle();

    expect(api.deletions, isEmpty);
    expect(container.read(sessionProvider).isSignedIn, isTrue);
  });

  testWidgets('yanlış şifre alanın altında gösterilir, oturum açık kalır', (tester) async {
    final api = FakeAccountApi(
      error: const ApiException(statusCode: 422, fieldErrors: {
        'password': ['The password is incorrect.'],
      }),
    );
    final container = await pumpAccount(tester, const DeleteAccountScreen(), api);

    await tester.enterText(find.byKey(const Key('password')), 'Yanlis123');
    await tester.pump();
    await tester.tap(find.byKey(const Key('delete')));
    await tester.pumpAndSettle();
    await tester.tap(find.byKey(const Key('confirm_delete')));
    await tester.pumpAndSettle();

    expect(find.text('The password is incorrect.'), findsOneWidget);
    expect(container.read(sessionProvider).isSignedIn, isTrue);
  });

  testWidgets('yaklaşan randevu varsa sunucunun mesajı gösterilir', (tester) async {
    final api = FakeAccountApi(
      error: const ApiException(statusCode: 422, message: 'You have an upcoming appointment.'),
    );
    final container = await pumpAccount(tester, const DeleteAccountScreen(), api);

    await tester.enterText(find.byKey(const Key('password')), 'Sifre12345');
    await tester.pump();
    await tester.tap(find.byKey(const Key('delete')));
    await tester.pumpAndSettle();
    await tester.tap(find.byKey(const Key('confirm_delete')));
    await tester.pumpAndSettle();

    expect(find.text('You have an upcoming appointment.'), findsOneWidget);
    expect(container.read(sessionProvider).isSignedIn, isTrue);
  });
}
