import 'dart:convert';

import 'package:dio/dio.dart';
import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:healthdesk_mobile/core/api_client.dart';
import 'package:healthdesk_mobile/core/l10n.dart';
import 'package:healthdesk_mobile/core/providers.dart';
import 'package:healthdesk_mobile/core/storage.dart';
import 'package:healthdesk_mobile/features/records/card_formatters.dart';
import 'package:healthdesk_mobile/features/records/payment_screen.dart';
import 'package:healthdesk_mobile/features/records/records.dart';
import 'package:healthdesk_mobile/features/records/records_api.dart';
import 'package:healthdesk_mobile/features/records/records_providers.dart';
import 'package:healthdesk_mobile/features/records/records_tab.dart';

const texts = {
  'nav.medical_records': 'Medical records',
  'mobile.rec_tab_visits': 'Visits',
  'mobile.rec_tab_prescriptions': 'Prescriptions',
  'mobile.rec_tab_labs': 'Lab results',
  'mobile.rec_tab_invoices': 'Invoices',
  'mobile.rec_none_visits': 'You have no visit notes.',
  'mobile.rec_none_prescriptions': 'You have no prescriptions.',
  'mobile.rec_none_labs': 'You have no lab results.',
  'mobile.rec_none_invoices': 'You have no invoices.',
  'mobile.rec_complaint': 'Complaint',
  'mobile.rec_findings': 'Findings',
  'mobile.rec_diagnosis': 'Diagnosis',
  'mobile.rec_plan': 'Plan',
  'mobile.rec_notes': 'Notes',
  'mobile.rec_result': 'Result',
  'mobile.inv_total': 'Total',
  'mobile.inv_sgk': 'SGK coverage',
  'mobile.inv_payable': 'Amount due',
  'mobile.inv_status_paid': 'Paid',
  'mobile.inv_status_unpaid': 'Unpaid',
  'mobile.inv_pay': 'Pay',
  'mobile.pay_card_number': 'Card number',
  'mobile.pay_card_holder': 'Name on card',
  'mobile.pay_expiry': 'Expiry (MM/YY)',
  'mobile.pay_cvv': 'CVV',
  'mobile.pay_submit': 'Complete payment',
  'mobile.pay_done': 'Your payment has been received.',
  'mobile.pay_card_note': 'Card details are not stored on this device.',
  'mobile.retry': 'Retry',
  'mobile.no_connection': 'No connection.',
  'mobile.error_generic': 'Something went wrong.',
};

const Map<String, dynamic> recordsJson = {
  'encounters': [
    {
      'id': 1,
      'appointment_id': 5,
      'date': '2026-11-10T09:30:00+03:00',
      'doctor_name': 'Dr. Ayşe',
      'specialty_label': 'Cardiology',
      'chief_complaint': 'Chest pain',
      'findings': null,
      'diagnosis': 'Angina',
      'plan': '  ',
    },
  ],
  'prescriptions': [
    {
      'id': 2,
      'appointment_id': 5,
      'date': '2026-11-10T10:00:00+03:00',
      'doctor_name': 'Dr. Ayşe',
      'specialty_label': 'Cardiology',
      'notes': 'After meals',
      'items': [
        {'medicine_name': 'Aspirin', 'dosage': '1x1'},
        {'medicine_name': 'Statin', 'dosage': '1x1 evening'},
      ],
      'pdf_url': 'http://test/api/prescriptions/2/pdf',
    },
  ],
  'lab_results': [
    {
      'id': 3,
      'test_name': 'Hemogram',
      'result': 'Normal',
      'tested_at': '2026-11-09',
      'doctor_name': 'Dr. Ayşe',
      'has_file': true,
      'file_url': 'http://test/api/lab-results/3/file',
    },
  ],
  'invoices': [
    {
      'id': 4,
      'appointment_id': 5,
      'date': '2026-11-10T11:00:00+03:00',
      'doctor_name': 'Dr. Ayşe',
      'specialty_label': 'Cardiology',
      'amount': 1000.0,
      'sgk_covered_amount': 700.0,
      'patient_payable_amount': 300.0,
      'status': 'unpaid',
      'paid_at': null,
      'can_pay': true,
      'pdf_url': 'http://test/api/invoices/4/pdf',
    },
    {
      'id': 6,
      'appointment_id': 7,
      'date': '2026-10-01T11:00:00+03:00',
      'doctor_name': 'Dr. Can',
      'specialty_label': 'Neurology',
      'amount': 500.0,
      'sgk_covered_amount': 0.0,
      'patient_payable_amount': 500.0,
      'status': 'paid',
      'paid_at': '2026-10-02T12:00:00+03:00',
      'can_pay': false,
      'pdf_url': 'http://test/api/invoices/6/pdf',
    },
  ],
};

class FakeRecordsApi implements MedicalRecordsApi {
  FakeRecordsApi(this.data, {this.error});

  final MedicalRecords data;
  final ApiException? error;

  @override
  Future<MedicalRecords> load() async {
    if (error != null) throw error!;
    return data;
  }
}

class FakePaymentApi implements PaymentApi {
  FakePaymentApi({this.error});

  final ApiException? error;
  final List<Map<String, Object>> calls = [];

  @override
  Future<void> pay({
    required int invoiceId,
    required String cardNumber,
    required String cardHolder,
    required String expiry,
    required String cvv,
  }) async {
    if (error != null) throw error!;
    calls.add({'id': invoiceId, 'number': cardNumber, 'holder': cardHolder, 'expiry': expiry, 'cvv': cvv});
  }
}

class Reply {
  const Reply(this.status, this.body);

  final int status;
  final Object body;
}

class RouteAdapter implements HttpClientAdapter {
  RouteAdapter(this.respond);

  final Reply Function(RequestOptions options) respond;
  final List<RequestOptions> calls = [];

  @override
  Future<ResponseBody> fetch(RequestOptions options, Stream<Uint8List>? requestStream, Future<void>? cancelFuture) async {
    calls.add(options);
    final reply = respond(options);

    return ResponseBody.fromString(
      jsonEncode(reply.body),
      reply.status,
      headers: {
        Headers.contentTypeHeader: [Headers.jsonContentType],
      },
    );
  }

  @override
  void close({bool force = false}) {}
}

HttpMedicalRecordsApi recordsApi(RouteAdapter adapter) => HttpMedicalRecordsApi(
      ApiClient(baseUrl: 'http://test', readToken: () => 'tok', readLanguage: () => 'tr', adapter: adapter),
    );

TextEditingValue applyFormatter(TextInputFormatter formatter, String text) =>
    formatter.formatEditUpdate(TextEditingValue.empty, TextEditingValue(text: text));

Future<void> pumpRecords(WidgetTester tester, FakeRecordsApi api, {FakePaymentApi? payment}) async {
  tester.view.physicalSize = const Size(800, 2400);
  tester.view.devicePixelRatio = 1.0;
  addTearDown(tester.view.reset);

  await tester.pumpWidget(
    ProviderScope(
      overrides: [
        storageProvider.overrideWithValue(MemoryStorage()),
        medicalRecordsApiProvider.overrideWithValue(api),
        if (payment != null) paymentApiProvider.overrideWithValue(payment),
      ],
      child: I18n(
        translations: Translations(code: 'en', current: texts),
        child: const MaterialApp(home: MedicalRecordsTab()),
      ),
    ),
  );
  await tester.pumpAndSettle();
}

Future<void> pumpPayment(WidgetTester tester, Invoice invoice, FakePaymentApi api) async {
  tester.view.physicalSize = const Size(800, 2400);
  tester.view.devicePixelRatio = 1.0;
  addTearDown(tester.view.reset);

  await tester.pumpWidget(
    ProviderScope(
      overrides: [
        storageProvider.overrideWithValue(MemoryStorage()),
        paymentApiProvider.overrideWithValue(api),
      ],
      child: I18n(
        translations: Translations(code: 'en', current: texts),
        child: MaterialApp(home: PaymentScreen(invoice: invoice)),
      ),
    ),
  );
  await tester.pumpAndSettle();
}

Future<void> fillCard(WidgetTester tester) async {
  await tester.enterText(find.byKey(const Key('card_number')), '4242424242424242');
  await tester.enterText(find.byKey(const Key('card_holder')), '  Ayse Demir ');
  await tester.enterText(find.byKey(const Key('expiry')), '1230');
  await tester.enterText(find.byKey(const Key('cvv')), '123');
  await tester.pump();
}

void main() {
  test('tıbbi kayıtlar JSON\'dan okunur', () {
    final records = MedicalRecords.fromJson(recordsJson);

    final visit = records.encounters.single;
    expect(visit.doctorName, 'Dr. Ayşe');
    expect(visit.chiefComplaint, 'Chest pain');
    expect(visit.findings, isNull);
    expect(visit.plan, isNull);
    expect(visit.date, isNotNull);

    final prescription = records.prescriptions.single;
    expect(prescription.items.length, 2);
    expect(prescription.items.first.label, 'Aspirin — 1x1');
    expect(prescription.notes, 'After meals');

    final lab = records.labResults.single;
    expect(lab.testName, 'Hemogram');
    expect(lab.hasFile, isTrue);
    expect(lab.testedAt?.year, 2026);

    final unpaid = records.invoices.first;
    expect(unpaid.canPay, isTrue);
    expect(unpaid.isPaid, isFalse);
    expect(unpaid.payable, 300.0);
    expect(unpaid.sgkCovered, 700.0);
    expect(records.invoices.last.isPaid, isTrue);
    expect(records.invoices.last.canPay, isFalse);
  });

  test('eksik alanlar çökmez', () {
    final records = MedicalRecords.fromJson({'invoices': [{'id': 1}], 'encounters': 'x'});

    expect(records.encounters, isEmpty);
    expect(records.invoices.single.amount, 0);
    expect(records.invoices.single.canPay, isFalse);
    expect(records.prescriptions, isEmpty);
    expect(records.labResults, isEmpty);
  });

  test('kayıt API\'si doğru uca gider; profil yoksa (422) boş döner, 500 hata fırlatır', () async {
    final adapter = RouteAdapter((options) => const Reply(200, recordsJson));
    final records = await recordsApi(adapter).load();

    expect(adapter.calls.single.uri.path, '/api/medical-records');
    expect(adapter.calls.single.headers['Authorization'], 'Bearer tok');
    expect(adapter.calls.single.headers['Accept-Language'], 'tr');
    expect(records.invoices.length, 2);

    final empty = await recordsApi(RouteAdapter((options) => const Reply(422, {'message': 'x'}))).load();
    expect(empty.encounters, isEmpty);
    expect(empty.invoices, isEmpty);

    await expectLater(
      recordsApi(RouteAdapter((options) => const Reply(500, {'message': 'x'}))).load(),
      throwsA(isA<ApiException>()),
    );
  });

  test('ödeme API\'si kart bilgisini doğru uca gönderir', () async {
    final adapter = RouteAdapter((options) => const Reply(200, {'status': 'paid'}));
    final api = HttpPaymentApi(
      ApiClient(baseUrl: 'http://test', readToken: () => 'tok', readLanguage: () => 'ar', adapter: adapter),
    );

    await api.pay(invoiceId: 4, cardNumber: '4242424242424242', cardHolder: 'Ayse Demir', expiry: '12/30', cvv: '123');

    final call = adapter.calls.single;
    expect(call.method, 'POST');
    expect(call.uri.path, '/api/invoices/4/payment');
    expect(call.data, {'card_number': '4242424242424242', 'card_holder': 'Ayse Demir', 'expiry': '12/30', 'cvv': '123'});
    expect(call.headers['Accept-Language'], 'ar');
  });

  test('kart numarası 4\'lü gruplanır ve 16 haneyle sınırlanır', () {
    final formatter = CardNumberFormatter();

    expect(applyFormatter(formatter, '4242424242424242').text, '4242 4242 4242 4242');
    expect(applyFormatter(formatter, '4242 4242 42').text, '4242 4242 42');
    expect(applyFormatter(formatter, '424242424242424299').text, '4242 4242 4242 4242');
    expect(applyFormatter(formatter, 'abcd12').text, '12');
  });

  test('son kullanma tarihi AA/YY biçimine girer', () {
    final formatter = ExpiryInputFormatter();

    expect(applyFormatter(formatter, '1').text, '1');
    expect(applyFormatter(formatter, '12').text, '12');
    expect(applyFormatter(formatter, '123').text, '12/3');
    expect(applyFormatter(formatter, '1228').text, '12/28');
    expect(applyFormatter(formatter, '12/28999').text, '12/28');
  });

  testWidgets('sekmeler kayıtları gösterir, ödeme yalnızca ödenmemiş faturada çıkar', (tester) async {
    await pumpRecords(tester, FakeRecordsApi(MedicalRecords.fromJson(recordsJson)));

    expect(find.text('Chest pain'), findsOneWidget);
    expect(find.text('Angina'), findsOneWidget);

    await tester.tap(find.text('Prescriptions'));
    await tester.pumpAndSettle();
    expect(find.textContaining('Aspirin'), findsOneWidget);
    expect(find.textContaining('Statin'), findsOneWidget);
    expect(find.text('After meals'), findsOneWidget);

    await tester.tap(find.text('Lab results'));
    await tester.pumpAndSettle();
    expect(find.text('Hemogram'), findsOneWidget);
    expect(find.text('Normal'), findsOneWidget);

    await tester.tap(find.text('Invoices'));
    await tester.pumpAndSettle();
    expect(find.byKey(const Key('pay_4')), findsOneWidget);
    expect(find.byKey(const Key('pay_6')), findsNothing);
    expect(find.text('Paid'), findsOneWidget);
    expect(find.text('Unpaid'), findsOneWidget);
    expect(find.textContaining('300.00'), findsWidgets);
  });

  testWidgets('kayıt yoksa her sekmede boş ekran gösterilir', (tester) async {
    await pumpRecords(tester, FakeRecordsApi(MedicalRecords.empty));

    expect(find.text('You have no visit notes.'), findsOneWidget);

    await tester.tap(find.text('Invoices'));
    await tester.pumpAndSettle();
    expect(find.text('You have no invoices.'), findsOneWidget);
  });

  testWidgets('yükleme hatasında mesaj ve tekrar dene gösterilir', (tester) async {
    await pumpRecords(tester, FakeRecordsApi(MedicalRecords.empty, error: const ApiException(isNetwork: true)));

    expect(find.text('No connection.'), findsOneWidget);
    expect(find.text('Retry'), findsOneWidget);
  });

  testWidgets('öde düğmesi ödeme ekranını açar', (tester) async {
    await pumpRecords(tester, FakeRecordsApi(MedicalRecords.fromJson(recordsJson)), payment: FakePaymentApi());

    await tester.tap(find.text('Invoices'));
    await tester.pumpAndSettle();
    await tester.tap(find.byKey(const Key('pay_4')));
    await tester.pumpAndSettle();

    expect(find.byKey(const Key('card_number')), findsOneWidget);
    expect(find.byKey(const Key('pay')), findsOneWidget);
    expect(find.textContaining('300.00'), findsWidgets);
  });

  testWidgets('ödeme ekranı yalnızca rakamları ve temiz değerleri sunucuya gönderir', (tester) async {
    final api = FakePaymentApi();
    final invoice = MedicalRecords.fromJson(recordsJson).invoices.first;
    await pumpPayment(tester, invoice, api);

    await fillCard(tester);
    expect(find.text('4242 4242 4242 4242'), findsOneWidget);
    expect(find.text('12/30'), findsOneWidget);

    await tester.tap(find.byKey(const Key('pay')));
    await tester.pumpAndSettle();

    expect(api.calls.single, {'id': 4, 'number': '4242424242424242', 'holder': 'Ayse Demir', 'expiry': '12/30', 'cvv': '123'});
  });

  testWidgets('sunucunun alan hataları ilgili alanın altında gösterilir', (tester) async {
    final api = FakePaymentApi(
      error: const ApiException(statusCode: 422, fieldErrors: {
        'card_number': ['Invalid card number.'],
        'cvv': ['Invalid CVV.'],
      }),
    );
    final invoice = MedicalRecords.fromJson(recordsJson).invoices.first;
    await pumpPayment(tester, invoice, api);

    await fillCard(tester);
    await tester.tap(find.byKey(const Key('pay')));
    await tester.pumpAndSettle();

    expect(find.text('Invalid card number.'), findsOneWidget);
    expect(find.text('Invalid CVV.'), findsOneWidget);
    expect(api.calls, isEmpty);
  });

  testWidgets('zaten ödenmiş faturada sunucunun mesajı gösterilir', (tester) async {
    final api = FakePaymentApi(error: const ApiException(statusCode: 409, message: 'Already paid.'));
    final invoice = MedicalRecords.fromJson(recordsJson).invoices.first;
    await pumpPayment(tester, invoice, api);

    await fillCard(tester);
    await tester.tap(find.byKey(const Key('pay')));
    await tester.pumpAndSettle();

    expect(find.text('Already paid.'), findsOneWidget);
  });
}
