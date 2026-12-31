import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:healthdesk_mobile/core/api_client.dart';
import 'package:healthdesk_mobile/core/l10n.dart';
import 'package:healthdesk_mobile/core/providers.dart';
import 'package:healthdesk_mobile/core/session.dart';
import 'package:healthdesk_mobile/core/storage.dart';
import 'package:healthdesk_mobile/features/appointments/appointment.dart';
import 'package:healthdesk_mobile/features/appointments/appointments_api.dart';
import 'package:healthdesk_mobile/features/appointments/appointments_providers.dart';
import 'package:healthdesk_mobile/features/care/care_api.dart';
import 'package:healthdesk_mobile/features/home/panel_tab.dart';
import 'package:healthdesk_mobile/features/notifications/notification_item.dart';
import 'package:healthdesk_mobile/features/notifications/notifications_api.dart';
import 'package:healthdesk_mobile/features/notifications/notifications_controller.dart';
import 'package:healthdesk_mobile/features/notifications/notifications_tab.dart';
import 'package:healthdesk_mobile/features/records/records.dart';
import 'package:healthdesk_mobile/features/records/records_api.dart';
import 'package:healthdesk_mobile/features/records/records_providers.dart';

import 'care/fake_care_api.dart';
import 'test_helpers.dart';

const texts = {
  'nav.panel': 'Panel',
  'nav.book_appointment': 'Book appointment',
  'mobile.home_hello': 'Hello, :name',
  'mobile.home_next': 'Your next appointment',
  'mobile.home_unpaid': 'Unpaid invoices',
  'mobile.home_unread': 'Unread notifications',
  'mobile.appt_none_upcoming': 'No upcoming appointments.',
  'mobile.retry': 'Retry',
  'mobile.no_connection': 'No connection.',
  'mobile.error_generic': 'Something went wrong.',
};

class FakeAppointments implements AppointmentsApi {
  FakeAppointments(this.items, {this.error});

  final List<Appointment> items;
  final ApiException? error;

  @override
  Future<List<Appointment>> list() async {
    if (error != null) throw error!;
    return items;
  }

  @override
  Future<void> cancel(int id) async {}

  @override
  Future<void> confirmAttendance(int id) async => confirmed.add(id);

  final List<int> confirmed = [];
}

class FakeRecords implements MedicalRecordsApi {
  FakeRecords(this.invoices);

  final List<Invoice> invoices;

  @override
  Future<MedicalRecords> load() async => MedicalRecords(
        encounters: const [],
        prescriptions: const [],
        labResults: const [],
        invoices: invoices,
      );
}

class FakeNotifications implements NotificationsApi {
  FakeNotifications(this.unread);

  final int unread;

  @override
  Future<NotificationsPage> list(int page) async =>
      NotificationsPage(items: const <AppNotification>[], unread: unread, page: 1, lastPage: 1);

  @override
  Future<int> markRead(String id) async => unread;

  @override
  Future<int> markAllRead() async => 0;
}

Appointment appointment(int id, String doctor, {required int inDays, String status = 'confirmed'}) => Appointment(
      id: id,
      scheduledAt: DateTime.now().add(Duration(days: inDays)),
      status: status,
      doctorName: doctor,
      specialty: 'cardiology',
      canCancel: true,
    );

Invoice invoice(int id, {required bool canPay}) => Invoice(
      id: id,
      amount: 1000,
      sgkCovered: 0,
      payable: 1000,
      status: canPay ? 'unpaid' : 'paid',
      canPay: canPay,
    );

Future<void> pumpPanel(
  WidgetTester tester, {
  required List<int> opened,
  List<Appointment> appointments = const [],
  ApiException? appointmentsError,
  List<Invoice> invoices = const [],
  int unread = 0,
}) async {
  tester.view.physicalSize = const Size(800, 2400);
  tester.view.devicePixelRatio = 1.0;
  addTearDown(tester.view.reset);

  await tester.pumpWidget(
    ProviderScope(
      overrides: [
        storageProvider.overrideWithValue(MemoryStorage()),
        initialSessionProvider.overrideWithValue(const Session(token: 'tok')),
        authApiProvider.overrideWithValue(FakeAuthApi()),
        appointmentsApiProvider.overrideWithValue(FakeAppointments(appointments, error: appointmentsError)),
        medicalRecordsApiProvider.overrideWithValue(FakeRecords(invoices)),
        notificationsApiProvider.overrideWithValue(FakeNotifications(unread)),
        careApiProvider.overrideWithValue(FakeCareApi()),
      ],
      child: I18n(
        translations: Translations(code: 'en', current: texts),
        child: MaterialApp(home: PanelTab(onOpenTab: opened.add)),
      ),
    ),
  );
  await tester.pumpAndSettle();
}

Finder inTile(String key, String text) =>
    find.descendant(of: find.byKey(Key(key)), matching: find.text(text));

void main() {
  testWidgets('karşılamada adın ilk kelimesi gösterilir', (tester) async {
    await pumpPanel(tester, opened: []);

    expect(find.text('Hello, Test'), findsOneWidget);
  });

  testWidgets('en yakın aktif randevu gösterilir, iptal ve geçmiş olanlar atlanır', (tester) async {
    await pumpPanel(
      tester,
      opened: [],
      appointments: [
        appointment(1, 'Dr. B', inDays: 5),
        appointment(2, 'Dr. A', inDays: 2),
        appointment(3, 'Dr. C', inDays: 1, status: 'cancelled'),
        appointment(4, 'Dr. D', inDays: -3, status: 'completed'),
      ],
    );

    expect(find.text('Dr. A'), findsOneWidget);
    expect(find.text('Dr. B'), findsNothing);
    expect(find.text('Dr. C'), findsNothing);
    expect(find.text('Dr. D'), findsNothing);
    expect(find.byKey(const Key('home_book')), findsNothing);
  });

  testWidgets('randevu kartına dokunmak randevular sekmesini açar', (tester) async {
    final opened = <int>[];
    await pumpPanel(tester, opened: opened, appointments: [appointment(1, 'Dr. A', inDays: 2)]);

    await tester.tap(find.byKey(const Key('home_next')));
    await tester.pump();

    expect(opened, [appointmentsTabIndex]);
  });

  testWidgets('randevu yoksa boş durum ve randevu al düğmesi gösterilir', (tester) async {
    await pumpPanel(tester, opened: []);

    expect(find.text('No upcoming appointments.'), findsOneWidget);
    expect(find.byKey(const Key('home_book')), findsOneWidget);
  });

  testWidgets('sayaçlar doğru sayıları gösterir ve ilgili sayfayı açar', (tester) async {
    final opened = <int>[];
    await pumpPanel(
      tester,
      opened: opened,
      invoices: [invoice(1, canPay: true), invoice(2, canPay: false)],
      unread: 3,
    );

    expect(inTile('home_unpaid', '1'), findsOneWidget);
    expect(inTile('home_unread', '3'), findsOneWidget);

    await tester.tap(find.byKey(const Key('home_unread')));
    await tester.pumpAndSettle();
    expect(find.byType(NotificationsTab), findsOneWidget);
    await tester.pageBack();
    await tester.pumpAndSettle();

    // Ödenmemiş faturalar doğrudan faturalar sekmesini açar.
    await tester.tap(find.byKey(const Key('home_unpaid')));
    await tester.pumpAndSettle();
    expect(DefaultTabController.of(tester.element(find.byType(TabBar))).index, 3);
  });

  testWidgets('randevular yüklenemezse mesaj gösterilir, sayaçlar çalışmaya devam eder', (tester) async {
    await pumpPanel(
      tester,
      opened: [],
      appointmentsError: const ApiException(isNetwork: true),
      invoices: [invoice(1, canPay: true)],
      unread: 2,
    );

    expect(find.text('No connection.'), findsOneWidget);
    expect(find.text('Retry'), findsOneWidget);
    expect(inTile('home_unpaid', '1'), findsOneWidget);
    expect(inTile('home_unread', '2'), findsOneWidget);
  });
}
