import '../../core/api_client.dart';
import 'appointment.dart';

abstract class AppointmentsApi {
  Future<List<Appointment>> list();
  Future<void> cancel(int id);
  Future<void> confirmAttendance(int id);
}

class HttpAppointmentsApi implements AppointmentsApi {
  HttpAppointmentsApi(this._client);

  final ApiClient _client;

  @override
  Future<List<Appointment>> list() async {
    try {
      final data = await _client.get('/appointments');
      if (data is! List) return const [];

      return data
          .whereType<Map>()
          .map((item) => Appointment.fromJson(Map<String, dynamic>.from(item)))
          .toList();
    } on ApiException catch (e) {
      // Hasta profili henuz olusturulmamis kullanicida sunucu 404 doner; bu bos liste demektir.
      if (e.statusCode == 404) return const [];
      rethrow;
    }
  }

  @override
  Future<void> cancel(int id) async {
    await _client.patch('/appointments/$id', data: {'status': 'cancelled'});
  }

  @override
  Future<void> confirmAttendance(int id) async {
    await _client.post('/appointments/$id/attendance');
  }
}
