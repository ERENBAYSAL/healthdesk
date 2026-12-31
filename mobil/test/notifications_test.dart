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
import 'package:healthdesk_mobile/features/notifications/notification_item.dart';
import 'package:healthdesk_mobile/features/notifications/notifications_api.dart';
import 'package:healthdesk_mobile/features/notifications/notifications_controller.dart';
import 'package:healthdesk_mobile/features/notifications/notifications_tab.dart';

const texts = {
  'notifications.title': 'Notifications',
  'notifications.none': 'You have no notifications.',
  'notifications.new_badge': 'New',
  'notifications.unknown': 'You have a new notification.',
  'mobile.notif_read_all': 'Mark all as read',
  'mobile.notif_load_more': 'Show more',
  'mobile.retry': 'Retry',
  'mobile.no_connection': 'No connection.',
  'mobile.error_generic': 'Something went wrong.',
};

AppNotification note(String id, String message, {bool read = false}) => AppNotification(
      id: id,
      type: 'appointment_new',
      message: message,
      read: read,
      createdAt: DateTime(2026, 11, 20, 10, 0),
    );

class FakeNotificationsApi implements NotificationsApi {
  FakeNotificationsApi(this.pages, {this.unread = 2, this.listError});

  final Map<int, NotificationsPage> pages;
  final ApiException? listError;
  int unread;
  bool failMarkRead = false;
  final List<int> pageRequests = [];
  final List<String> readIds = [];
  int readAllCalls = 0;

  @override
  Future<NotificationsPage> list(int page) async {
    pageRequests.add(page);
    if (listError != null) throw listError!;
    return pages[page]!;
  }

  @override
  Future<int> markRead(String id) async {
    if (failMarkRead) throw const ApiException(statusCode: 500);
    readIds.add(id);
    unread = unread > 0 ? unread - 1 : 0;
    return unread;
  }

  @override
  Future<int> markAllRead() async {
    readAllCalls++;
    unread = 0;
    return 0;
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

Future<void> pumpNotifications(WidgetTester tester, FakeNotificationsApi api) async {
  tester.view.physicalSize = const Size(800, 2400);
  tester.view.devicePixelRatio = 1.0;
  addTearDown(tester.view.reset);

  await tester.pumpWidget(
    ProviderScope(
      overrides: [
        storageProvider.overrideWithValue(MemoryStorage()),
        notificationsApiProvider.overrideWithValue(api),
      ],
      child: I18n(
        translations: Translations(code: 'en', current: texts),
        child: const MaterialApp(home: NotificationsTab()),
      ),
    ),
  );
  await tester.pumpAndSettle();
}

void main() {
  test('bildirim sayfası JSON\'dan okunur', () {
    final page = NotificationsPage.fromJson({
      'data': [
        {'id': 'abc', 'type': 'appointment_new', 'message': 'Yeni randevu', 'read': false, 'created_at': '2026-11-20T10:00:00+03:00'},
        {'id': 'def', 'type': null, 'message': null, 'read': true, 'created_at': null},
      ],
      'unread_count': 3,
      'current_page': 2,
      'last_page': 5,
    });

    expect(page.items.length, 2);
    expect(page.items.first.id, 'abc');
    expect(page.items.first.read, isFalse);
    expect(page.items.first.createdAt, isNotNull);
    expect(page.items.last.type, '');
    expect(page.items.last.message, '');
    expect(page.items.last.createdAt, isNull);
    expect(page.unread, 3);
    expect(page.page, 2);
    expect(page.lastPage, 5);
  });

  test('bildirim API\'si doğru uçlara gider', () async {
    final adapter = RouteAdapter((options) {
      if (options.uri.path == '/api/notifications') {
        return const Reply(200, {
          'data': [
            {'id': 'a1', 'type': 'x', 'message': 'Merhaba', 'read': false, 'created_at': '2026-11-20T10:00:00+03:00'},
          ],
          'unread_count': 4,
          'current_page': 2,
          'last_page': 3,
        });
      }
      return const Reply(200, {'unread_count': 7});
    });
    final api = HttpNotificationsApi(
      ApiClient(baseUrl: 'http://test', readToken: () => 'tok', readLanguage: () => 'de', adapter: adapter),
    );

    final page = await api.list(2);
    expect(adapter.calls.last.method, 'GET');
    expect(adapter.calls.last.uri.queryParameters['page'], '2');
    expect(adapter.calls.last.headers['Accept-Language'], 'de');
    expect(page.items.single.message, 'Merhaba');
    expect(page.unread, 4);
    expect(page.lastPage, 3);

    expect(await api.markRead('abc'), 7);
    expect(adapter.calls.last.method, 'POST');
    expect(adapter.calls.last.uri.path, '/api/notifications/abc/read');

    expect(await api.markAllRead(), 7);
    expect(adapter.calls.last.uri.path, '/api/notifications/read-all');
  });

  test('ilk sayfa yüklenir, devamı eklenir ve tekrarlar atlanır', () async {
    final api = FakeNotificationsApi({
      1: NotificationsPage(items: [note('a', 'A'), note('b', 'B', read: true)], unread: 1, page: 1, lastPage: 2),
      2: NotificationsPage(items: [note('b', 'B', read: true), note('c', 'C')], unread: 2, page: 2, lastPage: 2),
    });
    final controller = NotificationsController(api, autoLoad: false);
    addTearDown(controller.dispose);

    await controller.refresh();
    expect(controller.state.items.map((item) => item.id), ['a', 'b']);
    expect(controller.state.hasMore, isTrue);

    await controller.loadMore();
    expect(controller.state.items.map((item) => item.id), ['a', 'b', 'c']);
    expect(controller.state.unread, 2);
    expect(controller.state.hasMore, isFalse);

    await controller.loadMore();
    expect(api.pageRequests, [1, 2]);
  });

  test('okundu işaretleme sayacı günceller, hata listeyi bozmaz', () async {
    final api = FakeNotificationsApi({
      1: NotificationsPage(items: [note('a', 'A'), note('b', 'B')], unread: 2, page: 1, lastPage: 1),
    });
    final controller = NotificationsController(api, autoLoad: false);
    addTearDown(controller.dispose);
    await controller.refresh();

    await controller.markRead('a');
    expect(controller.state.items.first.read, isTrue);
    expect(controller.state.unread, 1);
    expect(api.readIds, ['a']);

    await controller.markRead('a');
    expect(api.readIds, ['a']);

    api.failMarkRead = true;
    await controller.markRead('b');
    expect(controller.state.items.last.read, isFalse);
    expect(controller.state.unread, 1);

    await controller.markAllRead();
    expect(controller.state.items.every((item) => item.read), isTrue);
    expect(controller.state.unread, 0);
    expect(api.readAllCalls, 1);
  });

  test('ilk yükleme başarısız olursa hata saklanır', () async {
    final api = FakeNotificationsApi({}, listError: const ApiException(isNetwork: true));
    final controller = NotificationsController(api, autoLoad: false);
    addTearDown(controller.dispose);

    await controller.refresh();

    expect(controller.state.loadedOnce, isFalse);
    expect(controller.state.error?.isNetwork, isTrue);
    expect(controller.state.loading, isFalse);
  });

  testWidgets('bildirimler listelenir, dokununca okundu olur', (tester) async {
    final api = FakeNotificationsApi(
      {
        1: NotificationsPage(items: [note('a', 'Appointment A'), note('b', 'Old B', read: true)], unread: 1, page: 1, lastPage: 1),
      },
      unread: 1,
    );
    await pumpNotifications(tester, api);

    expect(find.text('Appointment A'), findsOneWidget);
    expect(find.text('Old B'), findsOneWidget);
    expect(find.text('New'), findsOneWidget);
    expect(find.byKey(const Key('read_all')), findsOneWidget);

    await tester.tap(find.text('Appointment A'));
    await tester.pumpAndSettle();

    expect(api.readIds, ['a']);
    expect(find.text('New'), findsNothing);
    expect(find.byKey(const Key('read_all')), findsNothing);
  });

  testWidgets('tümünü okundu yap sunucuya gider', (tester) async {
    final api = FakeNotificationsApi(
      {
        1: NotificationsPage(items: [note('a', 'First'), note('b', 'Second')], unread: 2, page: 1, lastPage: 1),
      },
      unread: 2,
    );
    await pumpNotifications(tester, api);

    await tester.tap(find.byKey(const Key('read_all')));
    await tester.pumpAndSettle();

    expect(api.readAllCalls, 1);
    expect(find.text('New'), findsNothing);
  });

  testWidgets('daha fazla göster sonraki sayfayı yükler', (tester) async {
    final api = FakeNotificationsApi({
      1: NotificationsPage(items: [note('a', 'First page item')], unread: 0, page: 1, lastPage: 2),
      2: NotificationsPage(items: [note('b', 'Second page item')], unread: 0, page: 2, lastPage: 2),
    }, unread: 0);
    await pumpNotifications(tester, api);

    expect(find.text('First page item'), findsOneWidget);
    expect(find.text('Second page item'), findsNothing);

    await tester.tap(find.byKey(const Key('load_more')));
    await tester.pumpAndSettle();

    expect(find.text('Second page item'), findsOneWidget);
    expect(find.byKey(const Key('load_more')), findsNothing);
    expect(api.pageRequests, [1, 2]);
  });

  testWidgets('bildirim yoksa boş ekran gösterilir', (tester) async {
    final api = FakeNotificationsApi({
      1: const NotificationsPage(items: [], unread: 0, page: 1, lastPage: 1),
    }, unread: 0);
    await pumpNotifications(tester, api);

    expect(find.text('You have no notifications.'), findsOneWidget);
  });

  testWidgets('bağlantı hatasında mesaj ve tekrar dene gösterilir', (tester) async {
    final api = FakeNotificationsApi({}, listError: const ApiException(isNetwork: true));
    await pumpNotifications(tester, api);

    expect(find.text('No connection.'), findsOneWidget);
    expect(find.text('Retry'), findsOneWidget);
  });
}
