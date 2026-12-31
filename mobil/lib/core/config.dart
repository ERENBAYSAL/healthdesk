import 'dart:io' show Platform;

/// Where the HealthDesk API lives.
///
/// The iOS simulator reaches the dev server on 127.0.0.1, the Android emulator reaches the
/// host machine through 10.0.2.2. For a real phone pass the Mac's address:
///   flutter run --dart-define=API_URL=http://192.168.1.20:8000
class AppConfig {
  static const String _override = String.fromEnvironment('API_URL');

  static String get baseUrl {
    if (_override.isNotEmpty) return _override;
    if (Platform.isAndroid) return 'http://10.0.2.2:8000';
    return 'http://127.0.0.1:8000';
  }
}
