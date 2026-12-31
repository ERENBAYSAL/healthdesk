import '../../core/api_client.dart';
import 'booking.dart';

abstract class BookingApi {
  Future<List<BookableDoctor>> doctors();
  Future<SlotsResult> slots(int doctorId, String date);
  Future<void> book({required int doctorId, required String startsAt});
}

class HttpBookingApi implements BookingApi {
  HttpBookingApi(this._client);

  final ApiClient _client;

  @override
  Future<List<BookableDoctor>> doctors() async {
    final data = await _client.get('/doctors');
    if (data is! List) return const [];

    return data
        .whereType<Map>()
        .map((item) => BookableDoctor.fromJson(Map<String, dynamic>.from(item)))
        .toList();
  }

  @override
  Future<SlotsResult> slots(int doctorId, String date) async {
    final data = await _client.get('/doctors/$doctorId/slots', query: {'date': date});
    if (data is! Map) return const SlotsResult(slots: [], message: null);

    return SlotsResult.fromJson(Map<String, dynamic>.from(data));
  }

  @override
  Future<void> book({required int doctorId, required String startsAt}) async {
    await _client.post('/appointments', data: {'doctor_id': doctorId, 'scheduled_at': startsAt});
  }
}
