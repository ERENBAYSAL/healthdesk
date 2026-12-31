import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../core/providers.dart';
import 'records.dart';
import 'records_api.dart';

final medicalRecordsApiProvider = Provider<MedicalRecordsApi>(
  (ref) => HttpMedicalRecordsApi(ref.watch(apiClientProvider)),
);

final paymentApiProvider = Provider<PaymentApi>(
  (ref) => HttpPaymentApi(ref.watch(apiClientProvider)),
);

/// Oturum değişince yeniden yüklenir; başka hesapla girişte eski kayıtlar görünmez.
final medicalRecordsProvider = FutureProvider.autoDispose<MedicalRecords>((ref) {
  ref.watch(identityProvider);
  return ref.watch(medicalRecordsApiProvider).load();
});
