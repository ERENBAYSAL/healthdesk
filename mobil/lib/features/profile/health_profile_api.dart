import '../../core/api_client.dart';
import 'health_profile.dart';

abstract class HealthProfileApi {
  /// Profil henüz oluşturulmamışsa null.
  Future<HealthProfile?> get();
  Future<void> save(HealthProfile profile);
}

class HttpHealthProfileApi implements HealthProfileApi {
  HttpHealthProfileApi(this._client);

  final ApiClient _client;

  @override
  Future<HealthProfile?> get() async {
    try {
      final data = await _client.get('/patient/profile');
      if (data is! Map) return null;
      return HealthProfile.fromJson(Map<String, dynamic>.from(data));
    } on ApiException catch (e) {
      if (e.statusCode == 404) return null;
      rethrow;
    }
  }

  @override
  Future<void> save(HealthProfile profile) async {
    await _client.post('/patient/profile', data: profile.toJson());
  }
}
