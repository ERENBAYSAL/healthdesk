import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../core/providers.dart';
import 'booking.dart';
import 'booking_api.dart';

final bookingApiProvider = Provider<BookingApi>(
  (ref) => HttpBookingApi(ref.watch(apiClientProvider)),
);

/// Oturum değişince yeniden yüklenir; başka hesapla girişte eski liste görünmez.
final bookableDoctorsProvider = FutureProvider.autoDispose<List<BookableDoctor>>((ref) {
  ref.watch(identityProvider);
  return ref.watch(bookingApiProvider).doctors();
});
