import 'dart:convert';
import 'dart:typed_data';

import 'package:dio/dio.dart';
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:healthdesk_mobile/core/api_client.dart';
import 'package:healthdesk_mobile/core/l10n.dart';
import 'package:healthdesk_mobile/core/providers.dart';
import 'package:healthdesk_mobile/core/storage.dart';
import 'package:healthdesk_mobile/features/booking/booking.dart';
import 'package:healthdesk_mobile/features/booking/booking_api.dart';
import 'package:healthdesk_mobile/features/booking/booking_providers.dart';
import 'package:healthdesk_mobile/features/booking/booking_screen.dart';
import 'package:healthdesk_mobile/features/profile/health_profile.dart';
import 'package:healthdesk_mobile/features/profile/health_profile_api.dart';
import 'package:healthdesk_mobile/features/profile/health_profile_providers.dart';
import 'package:healthdesk_mobile/widgets/ui.dart';

const texts = {
  'nav.book_appointment': 'Book appointment',
  'nav.health_profile': 'Health profile',
  'patient.save': 'Save',
  'mobile.book_pick_doctor': 'Choose a doctor',
  'mobile.book_pick_date': 'Choose a date',
  'mobile.book_pick_time': 'Choose a time',
  'mobile.book_no_slots': 'No available times on this day.',
  'mobile.book_confirm': 'Confirm appointment',
  'mobile.book_done': 'Your appointment has been booked.',
  'mobile.book_profile_needed': 'Please complete your health profile before booking.',
  'mobile.book_go_profile': 'Complete profile',
  'mobile.book_no_doctors': 'No doctors are available.',
  'mobile.retry': 'Retry',
  'mobile.error_generic': 'Something went wrong.',
};

const ayse = BookableDoctor(id: 1, name: 'Dr. Ayşe', specialty: 'Kardiyoloji', specialtyLabel: 'Cardiology');
const tenOClock = TimeSlot(time: '10:00', startsAt: '2026-11-24T10:00:00+03:00');
const profile = HealthProfile(tcNo: '12345678901', birthDate: '1990-05-20', phone: '5551112233');

class FakeBookingApi implements BookingApi {
  FakeBookingApi({this.doctorList = const [ayse], SlotsResult? slotResult, this.bookError})
      : slotResult = slotResult ?? const SlotsResult(slots: [tenOClock], message: null);

  final List<BookableDoctor> doctorList;
  final SlotsResult slotResult;
  final ApiException? bookError;
  final List<String> slotRequests = [];
  String? booked;

  @override
  Future<List<BookableDoctor>> doctors() async => doctorList;

  @override
  Future<SlotsResult> slots(int doctorId, String date) async {
    slotRequests.add('$doctorId|$date');
    return slotResult;
  }

  @override
  Future<void> book({required int doctorId, required String startsAt}) async {
    if (bookError != null) throw bookError!;
    booked = '$doctorId|$startsAt';
  }
}

class FakeProfileApi implements HealthProfileApi {
  FakeProfileApi(this.value);

  final HealthProfile? value;

  @override
  Future<HealthProfile?> get() async => value;

  @override
  Future<void> save(HealthProfile profile) async {}
}

class RouteAdapter implements HttpClientAdapter {
  final List<RequestOptions> calls = [];

  @override
  Future<ResponseBody> fetch(RequestOptions options, Stream<Uint8List>? requestStream, Future<void>? cancelFuture) async {
    calls.add(options);
    final path = options.uri.path;
    Object body = {};
    var status = 200;

    if (path == '/api/doctors') {
      body = [
        {'id': 1, 'name': 'Dr. Ayşe', 'specialty': 'Kardiyoloji', 'specialty_label': 'Cardiology', 'bio': null, 'photo_url': null},
      ];
    } else if (path == '/api/doctors/1/slots') {
      body = {
        'date': '2026-11-24',
        'doctor_id': 1,
        'slots': [
          {'time': '09:00', 'starts_at': '2026-11-24T09:00:00+03:00'},
        ],
        'message': null,
      };
    } else if (path == '/api/appointments') {
      status = 201;
      body = {'id': 9};
    }

    return ResponseBody.fromString(
      jsonEncode(body),
      status,
      headers: {
        Headers.contentTypeHeader: [Headers.jsonContentType],
      },
    );
  }

  @override
  void close({bool force = false}) {}
}

String dayString(int offset) {
  final now = DateTime.now();
  final day = DateTime(now.year, now.month, now.day + offset);
  String two(int n) => n.toString().padLeft(2, '0');
  return '${day.year}-${two(day.month)}-${two(day.day)}';
}

Future<void> pumpBooking(WidgetTester tester, FakeBookingApi api, {HealthProfile? savedProfile = profile}) async {
  tester.view.physicalSize = const Size(800, 2400);
  tester.view.devicePixelRatio = 1.0;
  addTearDown(tester.view.reset);

  await tester.pumpWidget(
    ProviderScope(
      overrides: [
        storageProvider.overrideWithValue(MemoryStorage()),
        bookingApiProvider.overrideWithValue(api),
        healthProfileApiProvider.overrideWithValue(FakeProfileApi(savedProfile)),
      ],
      child: I18n(
        translations: Translations(code: 'en', current: texts),
        child: const MaterialApp(home: BookingScreen()),
      ),
    ),
  );
  await tester.pumpAndSettle();
}

Future<void> pickDoctorAndDay(WidgetTester tester, {int day = 2}) async {
  await tester.tap(find.byKey(const Key('spec_Kardiyoloji')));
  await tester.pumpAndSettle();
  await tester.tap(find.byKey(const Key('doctor_1')));
  await tester.pumpAndSettle();
  await tester.tap(find.byKey(Key('day_$day')));
  await tester.pumpAndSettle();
}

void main() {
  test('doktor ve saat JSON\'u okunur', () {
    final doctor = BookableDoctor.fromJson({'id': 3, 'name': 'Dr. Ayşe', 'specialty': 'Kardiyoloji', 'specialty_label': 'Cardiology', 'bio': null});
    expect(doctor.id, 3);
    expect(doctor.label, 'Dr. Ayşe — Cardiology');

    final noLabel = BookableDoctor.fromJson({'id': 1, 'name': 'Dr. X', 'specialty': 'Dahiliye'});
    expect(noLabel.specialtyLabel, 'Dahiliye');

    final result = SlotsResult.fromJson({
      'date': '2026-11-24',
      'slots': [
        {'time': '09:00', 'starts_at': '2026-11-24T09:00:00+03:00'},
      ],
      'message': null,
    });
    expect(result.slots.single.time, '09:00');
    expect(result.slots.single.startsAt, '2026-11-24T09:00:00+03:00');
    expect(result.message, isNull);

    final closed = SlotsResult.fromJson({'slots': [], 'message': 'Kapalı gün'});
    expect(closed.slots, isEmpty);
    expect(closed.message, 'Kapalı gün');
  });

  test('randevu API\'si doğru uçlara gider', () async {
    final adapter = RouteAdapter();
    final api = HttpBookingApi(
      ApiClient(baseUrl: 'http://test', readToken: () => 'tok', readLanguage: () => 'ar', adapter: adapter),
    );

    final doctors = await api.doctors();
    expect(doctors.single.id, 1);
    expect(doctors.single.label, 'Dr. Ayşe — Cardiology');

    final slots = await api.slots(1, '2026-11-24');
    expect(adapter.calls.last.uri.queryParameters['date'], '2026-11-24');
    expect(slots.slots.single.time, '09:00');

    await api.book(doctorId: 1, startsAt: '2026-11-24T09:00:00+03:00');
    final post = adapter.calls.last;
    expect(post.method, 'POST');
    expect(post.uri.path, '/api/appointments');
    expect(post.data, {'doctor_id': 1, 'scheduled_at': '2026-11-24T09:00:00+03:00'});
    expect(post.headers['Accept-Language'], 'ar');
    expect(post.headers['Authorization'], 'Bearer tok');
  });

  testWidgets('sağlık profili olmayan hasta önce profile yönlendirilir', (tester) async {
    await pumpBooking(tester, FakeBookingApi(), savedProfile: null);

    expect(find.byKey(const Key('go_profile')), findsOneWidget);
    expect(find.text('Please complete your health profile before booking.'), findsOneWidget);
    expect(find.byKey(const Key('confirm')), findsNothing);
    expect(find.byKey(const Key('spec_Kardiyoloji')), findsNothing);
  });

  testWidgets('seçilen doktor, gün ve saat için randevu alınır', (tester) async {
    final api = FakeBookingApi();
    await pumpBooking(tester, api);

    final confirm = find.byKey(const Key('confirm'));
    expect(tester.widget<BusyButton>(confirm).onPressed, isNull);

    await pickDoctorAndDay(tester);
    expect(api.slotRequests, ['1|${dayString(2)}']);

    await tester.tap(find.byKey(const Key('slot_10:00')));
    await tester.pump();
    expect(tester.widget<BusyButton>(confirm).onPressed, isNotNull);

    await tester.tap(confirm);
    await tester.pumpAndSettle();

    expect(api.booked, '1|2026-11-24T10:00:00+03:00');
  });

  testWidgets('saat olmayan günde sunucunun mesajı gösterilir', (tester) async {
    final api = FakeBookingApi(slotResult: const SlotsResult(slots: [], message: 'Kapalı gün'));
    await pumpBooking(tester, api);

    await pickDoctorAndDay(tester);

    expect(find.text('Kapalı gün'), findsOneWidget);
    expect(find.byType(ChoiceChip), findsNothing);
    expect(find.byKey(const Key('slot_10:00')), findsNothing);
    expect(tester.widget<BusyButton>(find.byKey(const Key('confirm'))).onPressed, isNull);
  });

  testWidgets('başarısız randevuda mesaj gösterilir ve saatler yenilenir', (tester) async {
    final api = FakeBookingApi(bookError: const ApiException(statusCode: 409, message: 'Saat dolu'));
    await pumpBooking(tester, api);

    await pickDoctorAndDay(tester);
    await tester.tap(find.byKey(const Key('slot_10:00')));
    await tester.pump();
    await tester.tap(find.byKey(const Key('confirm')));
    await tester.pumpAndSettle();

    expect(find.text('Saat dolu'), findsOneWidget);
    expect(api.booked, isNull);
    expect(api.slotRequests.length, 2);
    expect(tester.widget<BusyButton>(find.byKey(const Key('confirm'))).onPressed, isNull);
  });
}
