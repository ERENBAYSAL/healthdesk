import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import 'package:shared_preferences/shared_preferences.dart';

/// Token (secure) and language / onboarding flag (plain preferences) storage.
abstract class AppStorage {
  Future<String?> readToken();
  Future<void> saveToken(String token);
  Future<void> clearToken();
  String? get savedLocale;
  Future<void> saveLocale(String code);
  bool get onboardingSeen;
  Future<void> saveOnboardingSeen();

  /// Görünüm: light, dark ya da null (telefonla aynı).
  String? get savedTheme;
  Future<void> saveTheme(String? name);
}

class PlatformStorage implements AppStorage {
  PlatformStorage._(this._secure, this._prefs);

  final FlutterSecureStorage _secure;
  final SharedPreferences _prefs;

  static const String _tokenKey = 'auth_token';
  static const String _localeKey = 'locale';
  static const String _themeKey = 'theme';
  static const String _onboardingKey = 'onboarding_seen';

  static Future<PlatformStorage> create() async {
    final prefs = await SharedPreferences.getInstance();
    return PlatformStorage._(const FlutterSecureStorage(), prefs);
  }

  @override
  Future<String?> readToken() => _secure.read(key: _tokenKey);

  @override
  Future<void> saveToken(String token) => _secure.write(key: _tokenKey, value: token);

  @override
  Future<void> clearToken() => _secure.delete(key: _tokenKey);

  @override
  String? get savedLocale => _prefs.getString(_localeKey);

  @override
  Future<void> saveLocale(String code) => _prefs.setString(_localeKey, code);

  @override
  bool get onboardingSeen => _prefs.getBool(_onboardingKey) ?? false;

  @override
  Future<void> saveOnboardingSeen() => _prefs.setBool(_onboardingKey, true);

  @override
  String? get savedTheme => _prefs.getString(_themeKey);

  @override
  Future<void> saveTheme(String? name) async => name == null ? _prefs.remove(_themeKey) : _prefs.setString(_themeKey, name);
}

/// In-memory storage for tests.
class MemoryStorage implements AppStorage {
  MemoryStorage({String? locale}) : _locale = locale;

  String? _token;
  String? _locale;
  bool _onboardingSeen = false;

  @override
  Future<String?> readToken() async => _token;

  @override
  Future<void> saveToken(String token) async => _token = token;

  @override
  Future<void> clearToken() async => _token = null;

  @override
  String? get savedLocale => _locale;

  @override
  Future<void> saveLocale(String code) async => _locale = code;

  @override
  bool get onboardingSeen => _onboardingSeen;

  @override
  Future<void> saveOnboardingSeen() async => _onboardingSeen = true;

  @override
  String? savedTheme;

  @override
  Future<void> saveTheme(String? name) async => savedTheme = name;
}
