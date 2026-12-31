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
import 'package:healthdesk_mobile/features/appointments/appointment.dart';
import 'package:healthdesk_mobile/features/appointments/appointments_api.dart';
import 'package:healthdesk_mobile/features/appointments/appointments_providers.dart';
import 'package:healthdesk_mobile/features/appointments/appointments_tab.dart';

const texts = {
  'nav.appointments': 'Appointments',
  'mobile.appt_upcoming': 'Upcoming',
  'mobile.appt_past': 'Past',
  'mobile.appt_none_upcoming': 'No upcoming appointments.',
  'mobile.appt_none_past': 'No past appointments.',
  'mobile.appt_cancel': 'Cancel appointment',
  'mobile.appt_cancel_title': 'Cancel this appointment?',
  'mobile.appt_cancel_body': 'This cannot be undone.',
  'mobile.appt_keep': 'Keep it',
  'mobile.appt_yes_cancel': 'Yes, cancel',
  'mobile.appt_cancelled_ok': 'Appointment cancelled.',
  'mobile.status_confirmed': 'Confirmed',
  'mobile.status_completed': 'Completed',
  'mobile.retry': 'Retry',
  'mobile.error_generic': 'Something went wrong.',
  'mobile.no_connection': 'No connection.',
};

Appointment make(int id, {required String status, required DateTime at, bool canCancel = false}) => Appointment(
      id: id,
      scheduledAt: at,
      status: status,
      doctorName: 'Dr. $id',
      specialty: 'cardiology',
      canCancel: canCancel,
    );

class FakeAppointmentsApi implements AppointmentsApi {
  FakeAppointmentsApi(this.items);

  List<Appointment> items;
  final List<int> cancelled = [];

  @override
  Future<List<Appointment>> list() async => List.of(items);

  @override
  Future<void> confirmAttendance(int id) async {}

  @override
  Future<void> cancel(int id) async {
    cancelled.add(id);
    items = items.where((a) => a.id != id).toList();
  }
}

class StatusAdapter implements HttpClientAdapter {
  StatusAdapter(this.status);

  final int status;

  @override
  Future<ResponseBody> fetch(RequestOptions options, Stream<Uint8List>? requestStream, Future<void>? cancelFuture) async {
    return ResponseBody.fromString(
      jsonEncode({'message': 'x'}),
      status,
      headers: {
        Headers.contentTypeHeader: [Headers.jsonContentType],
      },
    );
  }

  @override
  void close({bool force = false}) {}
}

HttpAppointmentsApi apiWithStatus(int status) => HttpAppointmentsApi(
      ApiClient(
        baseUrl: 'http://test',
        readToken: () => 'tok',
        readLanguage: () => 'tr',
        adapter: StatusAdapter(status),
      ),
    );

void main() {
  test('randevu JSON\'u doğru okunur', () {
    final a = Appointment.fromJson({
      'id': 7,
      'scheduled_at': '2026-11-25T09:00:00.000000Z',
      'status': 'confirmed',
      'can_cancel': true,
      'doctor': {
        'specialty': 'cardiology',
        'user': {'name': 'Ayşe Demir'},
      },
    });

    expect(a.id, 7);
    expect(a.doctorName, 'Ayşe Demir');
    expect(a.specialty, 'cardiology');
    expect(a.canCancel, isTrue);
    expect(a.scheduledAt.toUtc(), DateTime.utc(2026, 11, 25, 9));
  });

  test('doktor bilgisi eksikse çökmez', () {
    final a = Appointment.fromJson({'id': 1, 'scheduled_at': '2026-11-25T09:00:00Z', 'status': 'pending'});

    expect(a.doctorName, '');
    expect(a.specialty, '');
    expect(a.canCancel, isFalse);
  });

  test('yaklaşan ve geçmiş doğru ayrılır ve sıralanır', () {
    final now = DateTime(2026, 11, 20, 12);
    final all = [
      make(1, status: 'confirmed', at: DateTime(2026, 11, 25, 10)),
      make(2, status: 'pending', at: DateTime(2026, 11, 22, 10)),
      make(3, status: 'cancelled', at: DateTime(2026, 11, 23, 10)),
      make(4, status: 'confirmed', at: DateTime(2026, 11, 10, 10)),
      make(5, status: 'completed', at: DateTime(2026, 11, 15, 10)),
    ];

    final groups = AppointmentGroups.from(all, now);

    expect(groups.upcoming.map((a) => a.id), [2, 1]);
    expect(groups.past.map((a) => a.id), [3, 5, 4]);
  });

  test('hasta profili yoksa (404) liste boş döner', () async {
    expect(await apiWithStatus(404).list(), isEmpty);
  });

  test('başka hatalar (500) yukarı fırlatılır', () async {
    await expectLater(apiWithStatus(500).list(), throwsA(isA<ApiException>()));
  });

  testWidgets('liste görünür, geçmişte iptal butonu yoktur', (tester) async {
    tester.view.physicalSize = const Size(800, 1800);
    tester.view.devicePixelRatio = 1.0;
    addTearDown(tester.view.reset);

    final api = FakeAppointmentsApi([
      make(1, status: 'confirmed', at: DateTime.now().add(const Duration(days: 2)), canCancel: true),
      make(2, status: 'completed', at: DateTime.now().subtract(const Duration(days: 3))),
    ]);

    await tester.pumpWidget(
      ProviderScope(
        overrides: [
          storageProvider.overrideWithValue(MemoryStorage()),
          appointmentsApiProvider.overrideWithValue(api),
        ],
        child: I18n(
          translations: Translations(code: 'en', current: texts),
          child: const MaterialApp(home: AppointmentsTab()),
        ),
      ),
    );
    await tester.pumpAndSettle();

    expect(find.text('Dr. 1'), findsOneWidget);
    expect(find.text('Cancel appointment'), findsOneWidget);

    await tester.tap(find.text('Past'));
    await tester.pumpAndSettle();

    expect(find.text('Dr. 2'), findsOneWidget);
    expect(find.text('Completed'), findsOneWidget);
    expect(find.text('Cancel appointment'), findsNothing);
  });

  testWidgets('iptal onaylanınca sunucuya gider ve liste güncellenir', (tester) async {
    tester.view.physicalSize = const Size(800, 1800);
    tester.view.devicePixelRatio = 1.0;
    addTearDown(tester.view.reset);

    final api = FakeAppointmentsApi([
      make(1, status: 'confirmed', at: DateTime.now().add(const Duration(days: 2)), canCancel: true),
    ]);

    await tester.pumpWidget(
      ProviderScope(
        overrides: [
          storageProvider.overrideWithValue(MemoryStorage()),
          appointmentsApiProvider.overrideWithValue(api),
        ],
        child: I18n(
          translations: Translations(code: 'en', current: texts),
          child: const MaterialApp(home: AppointmentsTab()),
        ),
      ),
    );
    await tester.pumpAndSettle();

    await tester.tap(find.text('Cancel appointment'));
    await tester.pumpAndSettle();
    expect(find.text('Cancel this appointment?'), findsOneWidget);

    await tester.tap(find.text('Yes, cancel'));
    await tester.pumpAndSettle();

    expect(api.cancelled, [1]);
    expect(find.text('No upcoming appointments.'), findsOneWidget);
  });

  testWidgets('vazgeçilirse sunucuya istek gitmez', (tester) async {
    tester.view.physicalSize = const Size(800, 1800);
    tester.view.devicePixelRatio = 1.0;
    addTearDown(tester.view.reset);

    final api = FakeAppointmentsApi([
      make(1, status: 'confirmed', at: DateTime.now().add(const Duration(days: 2)), canCancel: true),
    ]);

    await tester.pumpWidget(
      ProviderScope(
        overrides: [
          storageProvider.overrideWithValue(MemoryStorage()),
          appointmentsApiProvider.overrideWithValue(api),
        ],
        child: I18n(
          translations: Translations(code: 'en', current: texts),
          child: const MaterialApp(home: AppointmentsTab()),
        ),
      ),
    );
    await tester.pumpAndSettle();

    await tester.tap(find.text('Cancel appointment'));
    await tester.pumpAndSettle();
    await tester.tap(find.text('Keep it'));
    await tester.pumpAndSettle();

    expect(api.cancelled, isEmpty);
    expect(find.text('Dr. 1'), findsOneWidget);
  });
}
