import 'dart:convert';
import 'dart:typed_data';

import 'package:dio/dio.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:healthdesk_mobile/core/api_client.dart';

class FakeAdapter implements HttpClientAdapter {
  FakeAdapter(this.handler);

  final ResponseBody Function(RequestOptions options) handler;
  RequestOptions? last;

  @override
  Future<ResponseBody> fetch(
    RequestOptions options,
    Stream<Uint8List>? requestStream,
    Future<void>? cancelFuture,
  ) async {
    last = options;
    return handler(options);
  }

  @override
  void close({bool force = false}) {}
}

ResponseBody jsonBody(Map<String, dynamic> body, int status) => ResponseBody.fromString(
      jsonEncode(body),
      status,
      headers: {
        Headers.contentTypeHeader: [Headers.jsonContentType],
      },
    );

ApiClient makeClient(FakeAdapter adapter, {String? token, void Function()? onUnauthorized}) => ApiClient(
      baseUrl: 'http://test',
      readToken: () => token,
      readLanguage: () => 'ar',
      onUnauthorized: onUnauthorized,
      adapter: adapter,
    );

void main() {
  test('token ve dil başlığı isteğe eklenir', () async {
    final adapter = FakeAdapter((o) => jsonBody({'ok': true}, 200));
    final client = makeClient(adapter, token: 'tok');

    final data = await client.get('/me');

    expect(data['ok'], true);
    expect(adapter.last!.uri.toString(), 'http://test/api/me');
    expect(adapter.last!.headers['Authorization'], 'Bearer tok');
    expect(adapter.last!.headers['Accept-Language'], 'ar');
  });

  test('token yoksa Authorization başlığı eklenmez', () async {
    final adapter = FakeAdapter((o) => jsonBody({'ok': true}, 200));
    final client = makeClient(adapter);

    await client.get('/me');

    expect(adapter.last!.headers.containsKey('Authorization'), isFalse);
  });

  test('422 cevabı alan hatalarına çevrilir', () async {
    final adapter = FakeAdapter(
      (o) => jsonBody({
        'message': 'The given data was invalid.',
        'errors': {
          'email': ['Bu e-posta kayıtlı.'],
        },
      }, 422),
    );
    final client = makeClient(adapter);

    try {
      await client.post('/register', data: {});
      fail('hata fırlatmalıydı');
    } on ApiException catch (e) {
      expect(e.isValidation, isTrue);
      expect(e.firstError('email'), 'Bu e-posta kayıtlı.');
      expect(e.message, 'The given data was invalid.');
    }
  });

  test('sunucuya ulaşılamazsa ağ hatası olarak işaretlenir', () async {
    final adapter = FakeAdapter(
      (o) => throw DioException(requestOptions: o, type: DioExceptionType.connectionError),
    );
    final client = makeClient(adapter);

    try {
      await client.get('/me');
      fail('hata fırlatmalıydı');
    } on ApiException catch (e) {
      expect(e.isNetwork, isTrue);
    }
  });

  test('tokenlı istek 401 alırsa oturum kapatma çağrılır', () async {
    var called = 0;
    final adapter = FakeAdapter((o) => jsonBody({'message': 'Unauthenticated.'}, 401));
    final client = makeClient(adapter, token: 'tok', onUnauthorized: () => called++);

    await expectLater(client.get('/me'), throwsA(isA<ApiException>()));

    expect(called, 1);
  });

  test('tokensız istek 401 alırsa oturum kapatma çağrılmaz', () async {
    var called = 0;
    final adapter = FakeAdapter((o) => jsonBody({'message': 'Unauthenticated.'}, 401));
    final client = makeClient(adapter, onUnauthorized: () => called++);

    await expectLater(client.get('/me'), throwsA(isA<ApiException>()));

    expect(called, 0);
  });
}
