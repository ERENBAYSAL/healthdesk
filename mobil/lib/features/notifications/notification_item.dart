DateTime? _parse(dynamic value) {
  if (value == null) return null;
  return DateTime.tryParse('$value')?.toLocal();
}

int _int(dynamic value, [int fallback = 0]) {
  if (value is num) return value.toInt();
  return int.tryParse('$value') ?? fallback;
}

class AppNotification {
  const AppNotification({
    required this.id,
    required this.type,
    required this.message,
    required this.read,
    this.createdAt,
  });

  final String id;
  final String type;

  /// Sunucu, isteğin dilinde çevirip gönderir.
  final String message;
  final bool read;
  final DateTime? createdAt;

  factory AppNotification.fromJson(Map<String, dynamic> json) => AppNotification(
        id: '${json['id']}',
        type: '${json['type'] ?? ''}',
        message: '${json['message'] ?? ''}',
        read: json['read'] == true,
        createdAt: _parse(json['created_at']),
      );

  AppNotification copyWith({bool? read}) => AppNotification(
        id: id,
        type: type,
        message: message,
        read: read ?? this.read,
        createdAt: createdAt,
      );
}

class NotificationsPage {
  const NotificationsPage({
    required this.items,
    required this.unread,
    required this.page,
    required this.lastPage,
  });

  final List<AppNotification> items;
  final int unread;
  final int page;
  final int lastPage;

  factory NotificationsPage.fromJson(Map<String, dynamic> json) {
    final raw = json['data'];
    final items = raw is List
        ? raw.whereType<Map>().map((item) => AppNotification.fromJson(Map<String, dynamic>.from(item))).toList()
        : <AppNotification>[];

    return NotificationsPage(
      items: items,
      unread: _int(json['unread_count']),
      page: _int(json['current_page'], 1),
      lastPage: _int(json['last_page'], 1),
    );
  }
}
