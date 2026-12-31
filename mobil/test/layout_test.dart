import 'dart:convert';
import 'dart:io';

import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_localizations/flutter_localizations.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:healthdesk_mobile/core/l10n.dart';
import 'package:healthdesk_mobile/core/providers.dart';
import 'package:healthdesk_mobile/core/session.dart';
import 'package:healthdesk_mobile/core/storage.dart';
import 'package:healthdesk_mobile/core/theme.dart';
import 'package:healthdesk_mobile/features/account/change_password_screen.dart';
import 'package:healthdesk_mobile/features/appointments/appointment.dart';
import 'package:healthdesk_mobile/features/appointments/appointments_api.dart';
import 'package:healthdesk_mobile/features/appointments/appointments_providers.dart';
import 'package:healthdesk_mobile/features/appointments/appointments_tab.dart';
import 'package:healthdesk_mobile/features/auth/login_screen.dart';
import 'package:healthdesk_mobile/features/auth/register_screen.dart';
import 'package:healthdesk_mobile/features/booking/booking.dart';
import 'package:healthdesk_mobile/features/booking/booking_api.dart';
import 'package:healthdesk_mobile/features/booking/booking_providers.dart';
import 'package:healthdesk_mobile/features/booking/booking_screen.dart';
import 'package:healthdesk_mobile/features/care/calculator_screen.dart';
import 'package:healthdesk_mobile/features/care/care.dart';
import 'package:healthdesk_mobile/features/care/care_api.dart';
import 'package:healthdesk_mobile/features/care/family_screen.dart';
import 'package:healthdesk_mobile/features/care/medications_screen.dart';
import 'package:healthdesk_mobile/features/care/sharing_screen.dart';
import 'package:healthdesk_mobile/features/care/tracking_screen.dart';
import 'package:healthdesk_mobile/features/care/triage_screen.dart';
import 'package:healthdesk_mobile/features/home/health_tab.dart';
import 'package:healthdesk_mobile/features/home/home_shell.dart';
import 'package:healthdesk_mobile/features/home/panel_tab.dart';
import 'package:healthdesk_mobile/features/home/profile_tab.dart';
import 'package:healthdesk_mobile/features/notifications/notification_item.dart';
import 'package:healthdesk_mobile/features/notifications/notifications_api.dart';
import 'package:healthdesk_mobile/features/notifications/notifications_controller.dart';
import 'package:healthdesk_mobile/features/notifications/notifications_tab.dart';
import 'package:healthdesk_mobile/features/onboarding/onboarding_screen.dart';
import 'package:healthdesk_mobile/features/profile/health_profile.dart';
import 'package:healthdesk_mobile/features/profile/health_profile_api.dart';
import 'package:healthdesk_mobile/features/profile/health_profile_providers.dart';
import 'package:healthdesk_mobile/features/profile/health_profile_screen.dart';
import 'package:healthdesk_mobile/features/records/payment_screen.dart';
import 'package:healthdesk_mobile/features/records/records.dart';
import 'package:healthdesk_mobile/features/records/records_api.dart';
import 'package:healthdesk_mobile/features/records/records_providers.dart';
import 'package:healthdesk_mobile/features/records/records_tab.dart';

import 'care/fake_care_api.dart';
import 'test_helpers.dart';

const _doctor = 'Dr. Muhammed Abdurrahman Karahasanoğlu';
const _specialty = 'Kulak Burun Boğaz Hastalıkları';

class _Appointments implements AppointmentsApi {
  @override
  Future<List<Appointment>> list() async => [
        Appointment(
          id: 1,
          scheduledAt: DateTime.now().add(const Duration(days: 1)),
          status: 'confirmed',
          doctorName: _doctor,
          specialty: _specialty,
          canCancel: true,
          attendanceOpen: true,
        ),
      ];

  @override
  Future<void> cancel(int id) async {}

  @override
  Future<void> confirmAttendance(int id) async {}
}

const _invoice = Invoice(id: 1, doctorName: _doctor, specialtyLabel: _specialty, amount: 125000.5, sgkCovered: 80000, payable: 45000.5, status: 'unpaid', canPay: true);

class _Records implements MedicalRecordsApi {
  @override
  Future<MedicalRecords> load() async => const MedicalRecords(
        encounters: [Encounter(id: 1, doctorName: _doctor, specialtyLabel: _specialty, diagnosis: 'Gerilim tipi baş ağrısı')],
        prescriptions: [
          Prescription(id: 1, doctorName: _doctor, items: [PrescriptionLine(medicineName: 'Amoksisilin/Klavulanik asit 1000 mg', dosage: 'Günde 2 tablet, yemekten sonra')]),
        ],
        labResults: [LabResult(id: 1, testName: 'Alanin aminotransferaz (ALT)', result: '35 U/L', hasFile: true)],
        invoices: [_invoice],
      );
}

class _Notifications implements NotificationsApi {
  @override
  Future<NotificationsPage> list(int page) async => const NotificationsPage(
        items: [AppNotification(id: '1', type: 'attendance_ask', message: '$_doctor ile randevunuza gelecek misiniz? Yanıtlamak için açın.', read: false)],
        unread: 128,
        page: 1,
        lastPage: 2,
      );

  @override
  Future<int> markRead(String id) async => 0;

  @override
  Future<int> markAllRead() async => 0;
}

class _Booking implements BookingApi {
  @override
  Future<List<BookableDoctor>> doctors() async => [
        for (final (index, key) in [_specialty, 'Kardiyoloji', 'Çocuk Sağlığı ve Hastalıkları'].indexed)
          BookableDoctor(id: index, name: _doctor, specialty: key, specialtyLabel: key, bio: 'Uzun süreli hastalıkların takibini yapıyor.'),
      ];

  @override
  Future<SlotsResult> slots(int doctorId, String date) async => const SlotsResult(slots: [], message: null);

  @override
  Future<void> book({required int doctorId, required String startsAt}) async {}
}

class _Profile implements HealthProfileApi {
  @override
  Future<HealthProfile?> get() async => const HealthProfile(tcNo: '10000000001', birthDate: '1985-03-12', heightCm: 178, weightKg: 82, bloodType: 'A+');

  @override
  Future<void> save(HealthProfile profile) async {}
}

FakeCareApi _care() => FakeCareApi(
      track: Tracking(
        pressureReference: '< 140/90 mmHg',
        measurements: [
          for (var i = 0; i < 5; i++)
            Measurement(id: i, type: MeasureType.pressure, value: 130.0 + i, value2: 84, label: '${130 + i}/84 mmHg', at: DateTime.now().subtract(Duration(days: i))),
        ],
      ),
      meds: Medications(
        today: const [Dose(planId: 1, name: 'Amoksisilin/Klavulanik asit 1000 mg', dosage: 'Günde 2 tablet', time: '09:00', taken: false, late: true)],
        week: [for (var i = 0; i < 7; i++) DoseDay(date: DateTime.now().subtract(Duration(days: 6 - i)), taken: i % 3, total: 3)],
        plans: const [MedicinePlan(id: 1, name: 'Amoksisilin/Klavulanik asit 1000 mg', times: ['08:00', '12:00', '16:00', '20:00'])],
      ),
      family: [Child(id: 5, name: 'Muhammed Abdurrahman Karahasanoğlu', birthDate: DateTime(2020), isMinor: true)],
      share: const Sharing(byDefault: true, doctors: [SharedDoctor(id: 1, name: _doctor, specialty: _specialty, allowed: true)]),
      categories: const [TriageCategory(key: 'head', label: 'Baş Ağrısı / Nörolojik Belirtiler', questions: {'a': 'Soru?'})],
    );

/// Dar telefon, büyütülmüş yazı ve uzun metinli diller: hiçbir ekran taşmamalı.
void main() {
  setUpAll(() async {
    // Testin varsayılan yazı tipi her harfi kare çizer; gerçek genişlikler için uygulamanın yazı tipi yüklenir.
    final loader = FontLoader('Onest');
    for (final weight in ['regular', 'bold']) {
      loader.addFont(File('assets/fonts/onest-$weight.ttf').readAsBytes().then((bytes) => ByteData.sublistView(bytes)));
    }
    await loader.load();
  });

  final screens = <String, Widget Function()>{
    'tanıtım': () => const OnboardingScreen(),
    'giriş': () => const LoginScreen(),
    'kayıt': () => const RegisterScreen(),
    'ana ekran': () => const HomeShell(),
    'panel': () => PanelTab(onOpenTab: (_) {}),
    'randevular': () => const AppointmentsTab(),
    'sağlığım': () => const HealthTab(),
    'bildirimler': () => const NotificationsTab(),
    'profil': () => const ProfileTab(),
    'randevu al': () => const BookingScreen(),
    'doktor seç': () => const BookingScreen(specialty: _specialty),
    'muayeneler': () => const MedicalRecordsTab(),
    'reçeteler': () => const MedicalRecordsTab(initialIndex: 1),
    'tahliller': () => const MedicalRecordsTab(initialIndex: 2),
    'faturalar': () => const MedicalRecordsTab(initialIndex: 3),
    'ödeme': () => const PaymentScreen(invoice: _invoice),
    'takip': () => const TrackingScreen(),
    'ilaçlar': () => const MedicationsScreen(),
    'aile': () => const FamilyScreen(),
    'veri izni': () => const SharingScreen(),
    'değerlendirme': () => const TriageScreen(),
    'hesaplayıcı': () => const CalculatorScreen(),
    'sağlık profili': () => const HealthProfileScreen(),
    'şifre': () => const ChangePasswordScreen(),
  };

  for (final language in ['tr', 'de', 'fr', 'ru']) {
    for (final MapEntry(key: name, value: build) in screens.entries) {
      testWidgets('$name ($language) dar telefonda taşmaz', (tester) async {
        tester.view.physicalSize = const Size(320, 1400);
        tester.view.devicePixelRatio = 1;
        tester.platformDispatcher.textScaleFactorTestValue = 1.3;
        addTearDown(tester.view.reset);
        addTearDown(tester.platformDispatcher.clearTextScaleFactorTestValue);

        final texts = (jsonDecode(File('assets/l10n/$language.json').readAsStringSync()) as Map<String, dynamic>).map((key, value) => MapEntry(key, '$value'));

        await tester.pumpWidget(
          ProviderScope(
            overrides: [
              storageProvider.overrideWithValue(MemoryStorage()),
              initialSessionProvider.overrideWithValue(const Session(token: 't', mustChangePassword: true)),
              initialLanguageProvider.overrideWithValue(language),
              authApiProvider.overrideWithValue(FakeAuthApi()),
              appointmentsApiProvider.overrideWithValue(_Appointments()),
              medicalRecordsApiProvider.overrideWithValue(_Records()),
              notificationsApiProvider.overrideWithValue(_Notifications()),
              bookingApiProvider.overrideWithValue(_Booking()),
              healthProfileApiProvider.overrideWithValue(_Profile()),
              careApiProvider.overrideWithValue(_care()),
            ],
            child: I18n(
              translations: Translations(code: language, current: texts),
              child: MaterialApp(
                theme: buildTheme(language == 'de' ? Brightness.dark : Brightness.light),
                locale: Locale(language),
                supportedLocales: [Locale(language)],
                localizationsDelegates: const [GlobalMaterialLocalizations.delegate, GlobalWidgetsLocalizations.delegate, GlobalCupertinoLocalizations.delegate],
                home: build(),
              ),
            ),
          ),
        );
        await tester.pumpAndSettle();
        expect(tester.takeException(), isNull);
      });
    }
  }
}
