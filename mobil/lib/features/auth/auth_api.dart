import '../../core/api_client.dart';
import '../../core/session.dart';

class LoginResult {
  const LoginResult({required this.token, required this.user, this.mustChangePassword = false});

  final String token;
  final AppUser user;
  final bool mustChangePassword;
}

abstract class AuthApi {
  Future<LoginResult> login(String email, String password);
  Future<LoginResult> register({required String name, required String email, required String password});
  Future<String> forgotPassword(String email);
  Future<void> logout({String? token});
  Future<AppUser> me();
}

class HttpAuthApi implements AuthApi {
  HttpAuthApi(this._client);

  final ApiClient _client;

  LoginResult _parse(dynamic data) {
    final map = data as Map<String, dynamic>;
    return LoginResult(
      token: map['token'] as String,
      user: AppUser.fromJson(map['user'] as Map<String, dynamic>),
      mustChangePassword: map['must_change_password'] == true,
    );
  }

  @override
  Future<LoginResult> login(String email, String password) async =>
      _parse(await _client.post('/login', data: {'email': email, 'password': password}));

  @override
  Future<LoginResult> register({required String name, required String email, required String password}) async => _parse(
        await _client.post('/register', data: {'name': name, 'email': email, 'password': password, 'terms': true}),
      );

  @override
  Future<String> forgotPassword(String email) async {
    final data = await _client.post('/password/forgot', data: {'email': email}) as Map<String, dynamic>;
    return '${data['message'] ?? ''}';
  }

  @override
  Future<void> logout({String? token}) async {
    await _client.post('/logout', token: token);
  }

  @override
  Future<AppUser> me() async => AppUser.fromJson(await _client.get('/me') as Map<String, dynamic>);
}
