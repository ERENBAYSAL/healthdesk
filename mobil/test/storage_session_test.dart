import 'package:flutter_test/flutter_test.dart';
import 'package:healthdesk_mobile/core/session.dart';
import 'package:healthdesk_mobile/core/storage.dart';

void main() {
  test('token kaydedilir, okunur ve silinir', () async {
    final storage = MemoryStorage();
    expect(await storage.readToken(), isNull);
    await storage.saveToken('abc');
    expect(await storage.readToken(), 'abc');
    await storage.clearToken();
    expect(await storage.readToken(), isNull);
  });

  test('dil tercihi kaydedilir', () async {
    final storage = MemoryStorage(locale: 'de');
    expect(storage.savedLocale, 'de');
    await storage.saveLocale('ja');
    expect(storage.savedLocale, 'ja');
  });

  test('giriş oturumu açar ve token saklar', () async {
    final storage = MemoryStorage();
    final controller = SessionController(storage, const Session());

    await controller.signIn(
      token: 'tok',
      user: const AppUser(id: 1, name: 'A', email: 'a@b.com', role: 'patient'),
    );

    expect(controller.state.isSignedIn, isTrue);
    expect(controller.state.user?.email, 'a@b.com');
    expect(await storage.readToken(), 'tok');
  });

  test('çıkış oturumu kapatır ve token siler', () async {
    final storage = MemoryStorage();
    final controller = SessionController(storage, const Session(token: 'tok'));

    await controller.signOut();

    expect(controller.state.isSignedIn, isFalse);
    expect(await storage.readToken(), isNull);
  });

  test('kullanıcı JSON eksikse rol hasta sayılır', () {
    final user = AppUser.fromJson({'id': 5, 'name': 'A', 'email': 'a@b.com'});
    expect(user.id, 5);
    expect(user.role, 'patient');
  });
}
