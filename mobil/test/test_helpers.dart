import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:healthdesk_mobile/core/api_client.dart';
import 'package:healthdesk_mobile/core/l10n.dart';
import 'package:healthdesk_mobile/core/providers.dart';
import 'package:healthdesk_mobile/core/session.dart';
import 'package:healthdesk_mobile/core/storage.dart';
import 'package:healthdesk_mobile/features/auth/auth_api.dart';

const Map<String, String> trTexts = {
  'auth.login_title': 'Giriş Yap',
  'auth.login_desc': 'Hesabınıza erişmek için bilgilerinizi girin.',
  'auth.email': 'E-posta',
  'auth.password': 'Şifre',
  'auth.password_confirm': 'Şifre Tekrar',
  'auth.login_button': 'Giriş Yap',
  'auth.forgot_password': 'Şifrenizi mi unuttunuz?',
  'auth.no_account': 'Hesabınız yok mu?',
  'auth.register_link': 'Kayıt Ol',
  'auth.register_title': 'Kayıt Ol',
  'auth.register_desc': "HealthDesk'e hasta olarak kaydolun.",
  'auth.register_button': 'Kayıt Ol',
  'auth.name': 'İsim Soyisim',
  'auth.terms_label': 'KVKK Aydınlatma Metni ve Kullanım Koşulları okudum.',
  'auth.have_account': 'Zaten hesabınız var mı?',
  'auth.login_link': 'Giriş Yap',
  'auth.forgot_title': 'Şifremi Unuttum',
  'auth.forgot_temp_desc': 'Kayıtlı e-posta adresinizi girin.',
  'auth.send_temp_password': 'Geçici şifre gönder',
  'auth.back_to_login': 'Giriş sayfasına dön',
  'auth.pw_check_length': 'En az 8 karakter',
  'auth.pw_check_upper': 'Bir büyük harf',
  'auth.pw_check_lower': 'Bir küçük harf',
  'auth.pw_check_number': 'Bir rakam',
  'auth.show_password': 'Şifreyi göster',
  'auth.hide_password': 'Şifreyi gizle',
  'mobile.patients_only': 'Bu uygulama yalnızca hasta hesapları içindir.',
  'mobile.password_mismatch': 'Şifreler eşleşmiyor.',
  'mobile.no_connection': 'Sunucuya ulaşılamıyor.',
  'mobile.error_generic': 'Bir şeyler ters gitti.',
};

/// Sunucu yerine geçen sahte API.
class FakeAuthApi implements AuthApi {
  FakeAuthApi({this.role = 'patient', this.error});

  final String role;
  final ApiException? error;
  bool logoutCalled = false;
  String? lastEmail;

  LoginResult _result() => LoginResult(
        token: 'tok',
        user: AppUser(id: 1, name: 'Test Hasta', email: lastEmail ?? 'a@b.com', role: role),
      );

  @override
  Future<LoginResult> login(String email, String password) async {
    lastEmail = email;
    if (error != null) throw error!;
    return _result();
  }

  @override
  Future<LoginResult> register({required String name, required String email, required String password}) async {
    lastEmail = email;
    if (error != null) throw error!;
    return _result();
  }

  @override
  Future<String> forgotPassword(String email) async {
    if (error != null) throw error!;
    return 'Gönderildi';
  }

  @override
  Future<void> logout({String? token}) async {
    logoutCalled = true;
  }

  @override
  Future<AppUser> me() async => _result().user;
}

/// Ekranı gerçek uygulamadaki gibi çeviri ve oturum sağlayıcılarıyla açar.
Future<void> pumpScreen(WidgetTester tester, Widget screen, {required FakeAuthApi api}) async {
  tester.view.physicalSize = const Size(800, 1800);
  tester.view.devicePixelRatio = 1.0;
  addTearDown(tester.view.reset);

  await tester.pumpWidget(
    ProviderScope(
      overrides: [
        storageProvider.overrideWithValue(MemoryStorage()),
        authApiProvider.overrideWithValue(api),
      ],
      child: I18n(
        translations: Translations(code: 'tr', current: trTexts),
        child: MaterialApp(home: screen),
      ),
    ),
  );
}

ProviderContainer containerOf(WidgetTester tester) =>
    ProviderScope.containerOf(tester.element(find.byType(MaterialApp)));
