import '../../core/api_client.dart';
import 'notification_item.dart';

abstract class NotificationsApi {
  Future<NotificationsPage> list(int page);

  /// Okunmamış bildirim sayısını döndürür.
  Future<int> markRead(String id);

  Future<int> markAllRead();
}

class HttpNotificationsApi implements NotificationsApi {
  HttpNotificationsApi(this._client);

  final ApiClient _client;

  int _unread(dynamic data) {
    if (data is Map && data['unread_count'] is num) {
      return (data['unread_count'] as num).toInt();
    }
    return 0;
  }

  @override
  Future<NotificationsPage> list(int page) async {
    final data = await _client.get('/notifications', query: {'page': page});
    if (data is! Map) {
      return const NotificationsPage(items: [], unread: 0, page: 1, lastPage: 1);
    }

    return NotificationsPage.fromJson(Map<String, dynamic>.from(data));
  }

  @override
  Future<int> markRead(String id) async {
    return _unread(await _client.post('/notifications/${Uri.encodeComponent(id)}/read'));
  }

  @override
  Future<int> markAllRead() async {
    return _unread(await _client.post('/notifications/read-all'));
  }
}
