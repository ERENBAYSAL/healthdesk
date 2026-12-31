import '../../core/api_client.dart';

abstract class AccountApi {
  Future<void> changePassword({
    required String current,
    required String password,
    required String confirmation,
  });

  Future<void> deleteAccount(String password);
}

class HttpAccountApi implements AccountApi {
  HttpAccountApi(this._client);

  final ApiClient _client;

  @override
  Future<void> changePassword({
    required String current,
    required String password,
    required String confirmation,
  }) async {
    await _client.post('/password/change', data: {
      'current_password': current,
      'password': password,
      'password_confirmation': confirmation,
    });
  }

  @override
  Future<void> deleteAccount(String password) async {
    await _client.delete('/account', data: {'password': password});
  }
}
