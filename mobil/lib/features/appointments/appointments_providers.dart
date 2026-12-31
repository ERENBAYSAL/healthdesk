import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../core/providers.dart';
import 'appointment.dart';
import 'appointments_api.dart';

final appointmentsApiProvider = Provider<AppointmentsApi>(
  (ref) => HttpAppointmentsApi(ref.watch(apiClientProvider)),
);

/// Oturum (token) değişince yeniden yüklenir; başka hesapla girişte eski liste görünmez.
final appointmentsProvider = FutureProvider.autoDispose<List<Appointment>>((ref) {
  ref.watch(identityProvider);
  return ref.watch(appointmentsApiProvider).list();
});
