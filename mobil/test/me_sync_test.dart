import 'dart:convert';
import 'dart:typed_data';

import 'package:dio/dio.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:healthdesk_mobile/core/api_client.dart';
import 'package:healthdesk_mobile/core/session.dart';
import 'package:healthdesk_mobile/core/storage.dart';
import 'package:healthdesk_mobile/features/auth/auth_api.dart';

class StaticAdapter implements HttpClientAdapter {
  StaticAdapter(this.body);

  final Map<String, dynamic> body;

  @override
  Future<ResponseBody> fetch(RequestOptions options, Stream<Uint8List>? requestStream, Future<void>? cancelFuture) async {
    return ResponseBody.fromString(
      jsonEncode(body),
      200,
      headers: {
        Headers.contentTypeHeader: [Headers.jsonContentType],
      },
    );
  }

  @override
  void close({bool force = false}) {}
}

void main() {
  test('kullanıcı JSON\'unda geçici şifre bilgisi okunur, yoksa kapalıdır', () {
    const base = {'id': 1, 'name': 'A', 'email': 'a@b.com', 'role': 'patient'};

    expect(AppUser.fromJson({...base, 'must_change_password': true}).mustChangePassword, isTrue);
    expect(AppUser.fromJson({...base, 'must_change_password': false}).mustChangePassword, isFalse);
    expect(AppUser.fromJson(base).mustChangePassword, isFalse);
    expect(AppUser.fromJson({...base, 'must_change_password': 'true'}).mustChangePassword, isFalse);
  });

  test('sunucu geçici şifre diyorsa uyarı açılır ve kendiliğinden kapanmaz', () {
    final controller = SessionController(MemoryStorage(), const Session(token: 'tok'));

    controller.syncMustChange(false);
    expect(controller.state.mustChangePassword, isFalse);

    controller.syncMustChange(true);
    expect(controller.state.mustChangePassword, isTrue);
    expect(controller.state.token, 'tok');

    controller.syncMustChange(false);
    expect(controller.state.mustChangePassword, isTrue);

    controller.markPasswordChanged();
    expect(controller.state.mustChangePassword, isFalse);

    controller.syncMustChange(false);
    expect(controller.state.mustChangePassword, isFalse);
  });

  test('/me cevabı geçici şifre bilgisini taşır', () async {
    final api = HttpAuthApi(
      ApiClient(
        baseUrl: 'http://test',
        readToken: () => 'tok',
        readLanguage: () => 'tr',
        adapter: StaticAdapter({
          'id': 7,
          'name': 'Ayşe Hasta',
          'email': 'ayse@example.com',
          'role': 'patient',
          'must_change_password': true,
        }),
      ),
    );

    final user = await api.me();

    expect(user.id, 7);
    expect(user.email, 'ayse@example.com');
    expect(user.mustChangePassword, isTrue);
  });
}
