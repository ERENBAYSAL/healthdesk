import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:healthdesk_mobile/core/api_client.dart';
import 'package:healthdesk_mobile/core/providers.dart';
import 'package:healthdesk_mobile/features/auth/forgot_screen.dart';
import 'package:healthdesk_mobile/features/auth/login_screen.dart';
import 'package:healthdesk_mobile/features/auth/register_screen.dart';

import 'test_helpers.dart';

Future<void> fillLogin(WidgetTester tester) async {
  await tester.enterText(find.byType(TextField).at(0), 'hasta@test.com');
  await tester.enterText(find.byType(TextField).at(1), 'Sifre123');
}

Future<void> fillRegister(WidgetTester tester, {String confirm = 'Abcdefg1'}) async {
  await tester.enterText(find.byType(TextField).at(0), 'Test Hasta');
  await tester.enterText(find.byType(TextField).at(1), 'yeni@test.com');
  await tester.enterText(find.byType(TextField).at(2), 'Abcdefg1');
  await tester.enterText(find.byType(TextField).at(3), confirm);
  await tester.pump();
  await tester.tap(find.byType(Checkbox));
  await tester.pump();
}

void main() {
  group('Giriş ekranı', () {
    testWidgets('e-posta, şifre ve giriş butonu görünür', (tester) async {
      await pumpScreen(tester, const LoginScreen(), api: FakeAuthApi());

      expect(find.byType(TextField), findsNWidgets(2));
      expect(find.byType(FilledButton), findsOneWidget);
      expect(find.text('Şifrenizi mi unuttunuz?'), findsOneWidget);
    });

    testWidgets('hasta hesabı giriş yapar', (tester) async {
      await pumpScreen(tester, const LoginScreen(), api: FakeAuthApi());

      await fillLogin(tester);
      await tester.tap(find.byType(FilledButton));
      await tester.pump();
      await tester.pump();

      final session = containerOf(tester).read(sessionProvider);
      expect(session.isSignedIn, isTrue);
      expect(session.user?.role, 'patient');
    });

    testWidgets('doktor hesabı reddedilir ve oturum kapatılır', (tester) async {
      final api = FakeAuthApi(role: 'doctor');
      await pumpScreen(tester, const LoginScreen(), api: api);

      await fillLogin(tester);
      await tester.tap(find.byType(FilledButton));
      await tester.pumpAndSettle();

      expect(find.text('Bu uygulama yalnızca hasta hesapları içindir.'), findsOneWidget);
      expect(containerOf(tester).read(sessionProvider).isSignedIn, isFalse);
      expect(api.logoutCalled, isTrue);
    });

    testWidgets('yanlış şifrede sunucunun mesajı gösterilir', (tester) async {
      final api = FakeAuthApi(
        error: const ApiException(statusCode: 422, message: 'Girdiğiniz bilgiler kayıtlarımızla eşleşmiyor.'),
      );
      await pumpScreen(tester, const LoginScreen(), api: api);

      await fillLogin(tester);
      await tester.tap(find.byType(FilledButton));
      await tester.pumpAndSettle();

      expect(find.text('Girdiğiniz bilgiler kayıtlarımızla eşleşmiyor.'), findsOneWidget);
      expect(containerOf(tester).read(sessionProvider).isSignedIn, isFalse);
    });

    testWidgets('sunucuya ulaşılamazsa bağlantı mesajı gösterilir', (tester) async {
      final api = FakeAuthApi(error: const ApiException(isNetwork: true));
      await pumpScreen(tester, const LoginScreen(), api: api);

      await fillLogin(tester);
      await tester.tap(find.byType(FilledButton));
      await tester.pumpAndSettle();

      expect(find.text('Sunucuya ulaşılamıyor.'), findsOneWidget);
    });
  });

  group('Kayıt ekranı', () {
    testWidgets('başlangıçta kayıt butonu kapalıdır', (tester) async {
      await pumpScreen(tester, const RegisterScreen(), api: FakeAuthApi());

      final button = tester.widget<FilledButton>(find.byType(FilledButton));
      expect(button.onPressed, isNull);
    });

    testWidgets('şifre kuralları yazdıkça işaretlenir', (tester) async {
      await pumpScreen(tester, const RegisterScreen(), api: FakeAuthApi());

      expect(find.byIcon(Icons.check_circle), findsNothing);

      await tester.enterText(find.byType(TextField).at(2), 'abc');
      await tester.pump();
      expect(find.byIcon(Icons.check_circle), findsOneWidget);

      await tester.enterText(find.byType(TextField).at(2), 'Abcdefg1');
      await tester.pump();
      expect(find.byIcon(Icons.check_circle), findsNWidgets(4));
    });

    testWidgets('her şey tamamsa kayıt butonu açılır', (tester) async {
      await pumpScreen(tester, const RegisterScreen(), api: FakeAuthApi());

      await fillRegister(tester);

      final button = tester.widget<FilledButton>(find.byType(FilledButton));
      expect(button.onPressed, isNotNull);
    });

    testWidgets('şifreler uyuşmazsa uyarı gösterilir', (tester) async {
      await pumpScreen(tester, const RegisterScreen(), api: FakeAuthApi());

      await fillRegister(tester, confirm: 'Baska123');
      await tester.tap(find.byType(FilledButton));
      await tester.pump();

      expect(find.text('Şifreler eşleşmiyor.'), findsOneWidget);
      expect(containerOf(tester).read(sessionProvider).isSignedIn, isFalse);
    });

    testWidgets('başarılı kayıt oturum açar', (tester) async {
      await pumpScreen(tester, const RegisterScreen(), api: FakeAuthApi());

      await fillRegister(tester);
      await tester.tap(find.byType(FilledButton));
      await tester.pump();
      await tester.pump();

      expect(containerOf(tester).read(sessionProvider).isSignedIn, isTrue);
    });
  });

  group('Şifremi unuttum ekranı', () {
    testWidgets('gönderince başarı mesajı gösterilir', (tester) async {
      await pumpScreen(tester, const ForgotScreen(), api: FakeAuthApi());

      await tester.enterText(find.byType(TextField), 'hasta@test.com');
      await tester.tap(find.byType(FilledButton));
      await tester.pumpAndSettle();

      expect(find.text('Gönderildi'), findsOneWidget);
    });
  });
}
