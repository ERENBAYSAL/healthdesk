import '../../core/api_client.dart';
import 'records.dart';

abstract class MedicalRecordsApi {
  Future<MedicalRecords> load();
}

class HttpMedicalRecordsApi implements MedicalRecordsApi {
  HttpMedicalRecordsApi(this._client);

  final ApiClient _client;

  @override
  Future<MedicalRecords> load() async {
    try {
      final data = await _client.get('/medical-records');
      if (data is! Map) return MedicalRecords.empty;

      return MedicalRecords.fromJson(Map<String, dynamic>.from(data));
    } on ApiException catch (e) {
      // Sağlık profili henüz oluşturulmamışsa sunucu 422 döner; bu "kayıt yok" demektir.
      if (e.statusCode == 422) return MedicalRecords.empty;
      rethrow;
    }
  }
}

abstract class PaymentApi {
  Future<void> pay({
    required int invoiceId,
    required String cardNumber,
    required String cardHolder,
    required String expiry,
    required String cvv,
  });
}

class HttpPaymentApi implements PaymentApi {
  HttpPaymentApi(this._client);

  final ApiClient _client;

  @override
  Future<void> pay({
    required int invoiceId,
    required String cardNumber,
    required String cardHolder,
    required String expiry,
    required String cvv,
  }) async {
    // Kart bilgisi yalnızca isteğe konur; cihazda hiçbir yere kaydedilmez.
    await _client.post('/invoices/$invoiceId/payment', data: {
      'card_number': cardNumber,
      'card_holder': cardHolder,
      'expiry': expiry,
      'cvv': cvv,
    });
  }
}
