import 'dart:async';
import 'dart:convert';
import 'dart:typed_data';

import 'package:dio/dio.dart';
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:healthdesk_mobile/core/api_client.dart';
import 'package:healthdesk_mobile/core/l10n.dart';
import 'package:healthdesk_mobile/core/storage.dart';
import 'package:healthdesk_mobile/core/providers.dart';
import 'package:healthdesk_mobile/features/records/document_button.dart';
import 'package:healthdesk_mobile/features/records/document_service.dart';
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
  'mobile.rec_none_visits': 'No visits.',
  'mobile.rec_none_prescriptions': 'No prescriptions.',
  'mobile.rec_none_labs': 'No labs.',
  'mobile.rec_none_invoices': 'No invoices.',
  'mobile.file_open_pdf': 'Open PDF',
  'mobile.file_open_report': 'Open report',
  'mobile.file_failed': 'The file could not be opened.',
  'mobile.file_no_app': 'No app can open this file.',
  'mobile.inv_status_paid': 'Paid',
  'mobile.inv_status_unpaid': 'Unpaid',
  'mobile.retry': 'Retry',
  'mobile.error_generic': 'Something went wrong.',
};

const MedicalRecords sample = MedicalRecords(
  encounters: [],
  prescriptions: [
    Prescription(id: 2, doctorName: 'Dr. A', items: [PrescriptionLine(medicineName: 'Aspirin')]),
  ],
  labResults: [
    LabResult(id: 3, testName: 'With file', hasFile: true),
    LabResult(id: 4, testName: 'No file'),
  ],
  invoices: [
    Invoice(id: 5, amount: 100, sgkCovered: 0, payable: 100, status: 'paid', canPay: false),
  ],
);

class BytesAdapter implements HttpClientAdapter {
  BytesAdapter(this.status, this.body, {this.headers = const {}});

  final int status;
  final List<int> body;
  final Map<String, List<String>> headers;
  final List<RequestOptions> calls = [];

  @override
  Future<ResponseBody> fetch(RequestOptions options, Stream<Uint8List>? requestStream, Future<void>? cancelFuture) async {
    calls.add(options);
    return ResponseBody.fromBytes(Uint8List.fromList(body), status, headers: headers);
  }

  @override
  void close({bool force = false}) {}
}

class FakeOpener implements DocumentOpener {
  FakeOpener({this.result = DocumentResult.opened, this.error, this.gate});

  final DocumentResult result;
  final Object? error;
  final Completer<void>? gate;
  final List<String> calls = [];

  @override
  Future<DocumentResult> open(String apiPath, String fallbackName) async {
    calls.add('$apiPath|$fallbackName');
    if (gate != null) await gate!.future;
    if (error != null) throw error!;
    return result;
  }
}

class FakeRecordsApi implements MedicalRecordsApi {
  FakeRecordsApi(this.data);

  final MedicalRecords data;

  @override
  Future<MedicalRecords> load() async => data;
}

ApiClient clientWith(BytesAdapter adapter, {String language = 'tr'}) =>
    ApiClient(baseUrl: 'http://test', readToken: () => 'tok', readLanguage: () => language, adapter: adapter);

Future<void> pumpButton(WidgetTester tester, FakeOpener opener) async {
  await tester.pumpWidget(
    ProviderScope(
      overrides: [
        storageProvider.overrideWithValue(MemoryStorage()),
        documentOpenerProvider.overrideWithValue(opener),
      ],
      child: I18n(
        translations: Translations(code: 'en', current: texts),
        child: const MaterialApp(
          home: Scaffold(
            body: Center(
              child: DocumentButton(
                key: Key('doc'),
                path: '/prescriptions/2/pdf',
                fallbackName: 'prescription-2.pdf',
                labelKey: 'mobile.file_open_pdf',
              ),
            ),
          ),
        ),
      ),
    ),
  );
  await tester.pumpAndSettle();
}

Future<FakeOpener> pumpTab(WidgetTester tester) async {
  tester.view.physicalSize = const Size(800, 2400);
  tester.view.devicePixelRatio = 1.0;
  addTearDown(tester.view.reset);

  final opener = FakeOpener();

  await tester.pumpWidget(
    ProviderScope(
      overrides: [
        storageProvider.overrideWithValue(MemoryStorage()),
        medicalRecordsApiProvider.overrideWithValue(FakeRecordsApi(sample)),
        documentOpenerProvider.overrideWithValue(opener),
      ],
      child: I18n(
        translations: Translations(code: 'en', current: texts),
        child: const MaterialApp(home: MedicalRecordsTab()),
      ),
    ),
  );
  await tester.pumpAndSettle();

  return opener;
}

void main() {
  test('dosya adı güvenli hale getirilir', () {
    expect(safeFileName('recete-2.pdf', fallback: 'x.pdf'), 'recete-2.pdf');
    expect(safeFileName('../../etc/passwd.pdf', fallback: 'x.pdf'), 'passwd.pdf');
    expect(safeFileName(r'C:\temp\rapor.pdf', fallback: 'x.pdf'), 'rapor.pdf');
    expect(safeFileName('Rapor Türkçe (1).pdf', fallback: 'x.pdf'), 'Rapor_T_rk_e__1_.pdf');
    expect(safeFileName('..', fallback: 'x.pdf'), 'x.pdf');
    expect(safeFileName('.hidden', fallback: 'x.pdf'), 'x.pdf');
    expect(safeFileName(null, fallback: 'x.pdf'), 'x.pdf');
    expect(safeFileName('', fallback: 'x.pdf'), 'x.pdf');
    expect(safeFileName('rapor', fallback: 'x.pdf'), 'x.pdf');

    final long = safeFileName('${'a' * 200}.pdf', fallback: 'x.pdf');
    expect(long.length, 80);
    expect(long.endsWith('.pdf'), isTrue);
  });

  test('indirme baytları ve dosya adını döndürür, kimlik bilgilerini gönderir', () async {
    final adapter = BytesAdapter(200, [37, 80, 68, 70], headers: {
      'content-disposition': ['attachment; filename=recete-2.pdf'],
    });

    final file = await clientWith(adapter, language: 'de').download('/prescriptions/2/pdf');

    expect(file.bytes, [37, 80, 68, 70]);
    expect(file.fileName, 'recete-2.pdf');

    final call = adapter.calls.single;
    expect(call.method, 'GET');
    expect(call.uri.path, '/api/prescriptions/2/pdf');
    expect(call.responseType, ResponseType.bytes);
    expect(call.headers['Authorization'], 'Bearer tok');
    expect(call.headers['Accept-Language'], 'de');
  });

  test('dosya adı farklı başlık biçimlerinden okunur', () async {
    Future<String?> nameFor(Map<String, List<String>> headers) async {
      final file = await clientWith(BytesAdapter(200, [1], headers: headers)).download('/x');
      return file.fileName;
    }

    expect(await nameFor({'content-disposition': ['attachment; filename="rapor 1.pdf"']}), 'rapor 1.pdf');
    expect(await nameFor({'content-disposition': ['inline; filename=fatura-9.pdf; size=12']}), 'fatura-9.pdf');
    expect(await nameFor({}), isNull);
  });

  test('indirme hatasında sunucunun mesajı okunur', () async {
    final adapter = BytesAdapter(
      403,
      utf8.encode(jsonEncode({'message': 'Yetkiniz yok.'})),
      headers: {
        Headers.contentTypeHeader: [Headers.jsonContentType],
      },
    );

    await expectLater(
      clientWith(adapter).download('/invoices/1/pdf'),
      throwsA(
        isA<ApiException>()
            .having((e) => e.statusCode, 'statusCode', 403)
            .having((e) => e.message, 'message', 'Yetkiniz yok.'),
      ),
    );
  });

  testWidgets('düğme belgeyi açtırır ve sorun yoksa mesaj göstermez', (tester) async {
    final opener = FakeOpener();
    await pumpButton(tester, opener);

    await tester.tap(find.byKey(const Key('doc')));
    await tester.pumpAndSettle();

    expect(opener.calls, ['/prescriptions/2/pdf|prescription-2.pdf']);
    expect(find.byType(SnackBar), findsNothing);
  });

  testWidgets('açacak uygulama yoksa bunu söyler', (tester) async {
    await pumpButton(tester, FakeOpener(result: DocumentResult.noApp));

    await tester.tap(find.byKey(const Key('doc')));
    await tester.pumpAndSettle();

    expect(find.text('No app can open this file.'), findsOneWidget);
  });

  testWidgets('dosya açılamazsa bunu söyler', (tester) async {
    await pumpButton(tester, FakeOpener(result: DocumentResult.failed));

    await tester.tap(find.byKey(const Key('doc')));
    await tester.pumpAndSettle();

    expect(find.text('The file could not be opened.'), findsOneWidget);
  });

  testWidgets('sunucu hatasında sunucunun mesajı gösterilir', (tester) async {
    await pumpButton(tester, FakeOpener(error: const ApiException(statusCode: 403, message: 'Forbidden.')));

    await tester.tap(find.byKey(const Key('doc')));
    await tester.pumpAndSettle();

    expect(find.text('Forbidden.'), findsOneWidget);
  });

  testWidgets('beklenmedik hatada genel mesaj gösterilir', (tester) async {
    await pumpButton(tester, FakeOpener(error: StateError('boom')));

    await tester.tap(find.byKey(const Key('doc')));
    await tester.pumpAndSettle();

    expect(find.text('The file could not be opened.'), findsOneWidget);
  });

  testWidgets('indirme sürerken ikinci dokunuş yeni istek başlatmaz', (tester) async {
    final gate = Completer<void>();
    final opener = FakeOpener(gate: gate);
    await pumpButton(tester, opener);

    await tester.tap(find.byKey(const Key('doc')));
    await tester.pump();
    expect(find.byType(CircularProgressIndicator), findsOneWidget);

    await tester.tap(find.byKey(const Key('doc')), warnIfMissed: false);
    await tester.pump();
    expect(opener.calls.length, 1);

    gate.complete();
    await tester.pumpAndSettle();
    expect(find.byType(CircularProgressIndicator), findsNothing);
  });

  testWidgets('kayıt kartlarında belge düğmeleri doğru yerde görünür', (tester) async {
    await pumpTab(tester);

    await tester.tap(find.text('Prescriptions'));
    await tester.pumpAndSettle();
    expect(find.byKey(const Key('pdf_rx_2')), findsOneWidget);

    await tester.tap(find.text('Lab results'));
    await tester.pumpAndSettle();
    expect(find.byKey(const Key('pdf_lab_3')), findsOneWidget);
    expect(find.byKey(const Key('pdf_lab_4')), findsNothing);

    await tester.tap(find.text('Invoices'));
    await tester.pumpAndSettle();
    expect(find.byKey(const Key('pdf_inv_5')), findsOneWidget);
  });

  testWidgets('düğmeye dokunmak belgeyi kayıt numarasından kurulan adresle açar', (tester) async {
    final opener = await pumpTab(tester);

    await tester.tap(find.text('Prescriptions'));
    await tester.pumpAndSettle();
    await tester.tap(find.byKey(const Key('pdf_rx_2')));
    await tester.pumpAndSettle();
    expect(opener.calls.last, '/prescriptions/2/pdf|prescription-2.pdf');

    await tester.tap(find.text('Invoices'));
    await tester.pumpAndSettle();
    await tester.tap(find.byKey(const Key('pdf_inv_5')));
    await tester.pumpAndSettle();
    expect(opener.calls.last, '/invoices/5/pdf|invoice-5.pdf');

    await tester.tap(find.text('Lab results'));
    await tester.pumpAndSettle();
    await tester.tap(find.byKey(const Key('pdf_lab_3')));
    await tester.pumpAndSettle();
    expect(opener.calls.last, '/lab-results/3/file|lab-report-3.pdf');
    expect(opener.calls.length, 3);
  });
}
