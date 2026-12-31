import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../core/api_client.dart';
import '../../core/providers.dart';
import 'notification_item.dart';
import 'notifications_api.dart';

class NotificationsState {
  const NotificationsState({
    this.items = const [],
    this.unread = 0,
    this.page = 0,
    this.lastPage = 1,
    this.loading = false,
    this.loadedOnce = false,
    this.error,
  });

  final List<AppNotification> items;
  final int unread;
  final int page;
  final int lastPage;
  final bool loading;
  final bool loadedOnce;
  final ApiException? error;

  bool get hasMore => page < lastPage;

  NotificationsState copyWith({
    List<AppNotification>? items,
    int? unread,
    int? page,
    int? lastPage,
    bool? loading,
    bool? loadedOnce,
    ApiException? error,
    bool clearError = false,
  }) =>
      NotificationsState(
        items: items ?? this.items,
        unread: unread ?? this.unread,
        page: page ?? this.page,
        lastPage: lastPage ?? this.lastPage,
        loading: loading ?? this.loading,
        loadedOnce: loadedOnce ?? this.loadedOnce,
        error: clearError ? null : (error ?? this.error),
      );
}

class NotificationsController extends StateNotifier<NotificationsState> {
  NotificationsController(this._api, {bool autoLoad = true}) : super(const NotificationsState()) {
    // Oluşturulurken (widget ağacı kurulurken) durum değiştirmemek için bir sonraki döngüde başlar.
    if (autoLoad) Future<void>.microtask(refresh);
  }

  final NotificationsApi _api;

  Future<void> refresh() => _load(1, replace: true);

  Future<void> loadMore() async {
    if (!state.loadedOnce || state.loading || !state.hasMore) return;
    await _load(state.page + 1, replace: false);
  }

  Future<void> _load(int page, {required bool replace}) async {
    if (!mounted || state.loading) return;

    state = state.copyWith(loading: true, clearError: true);

    try {
      final result = await _api.list(page);
      if (!mounted) return;

      final existing = replace ? const <AppNotification>[] : state.items;
      final known = existing.map((item) => item.id).toSet();

      state = state.copyWith(
        items: [...existing, ...result.items.where((item) => !known.contains(item.id))],
        unread: result.unread,
        page: result.page,
        lastPage: result.lastPage,
        loading: false,
        loadedOnce: true,
      );
    } on ApiException catch (e) {
      if (!mounted) return;
      state = state.copyWith(loading: false, error: e);
    }
  }

  Future<void> markRead(String id) async {
    final matches = state.items.where((item) => item.id == id);
    if (matches.isEmpty || matches.first.read) return;

    try {
      final unread = await _api.markRead(id);
      if (!mounted) return;

      state = state.copyWith(
        items: [for (final item in state.items) item.id == id ? item.copyWith(read: true) : item],
        unread: unread,
      );
    } on ApiException {
      // Sessiz: bildirim okunmamış kalır, kullanıcı tekrar dokunabilir.
    }
  }

  Future<void> markAllRead() async {
    try {
      final unread = await _api.markAllRead();
      if (!mounted) return;

      state = state.copyWith(
        items: [for (final item in state.items) item.copyWith(read: true)],
        unread: unread,
      );
    } on ApiException {
      // Sessiz: liste olduğu gibi kalır.
    }
  }
}

final notificationsApiProvider = Provider<NotificationsApi>(
  (ref) => HttpNotificationsApi(ref.watch(apiClientProvider)),
);

/// Oturum değişince yeniden kurulur; alt çubuktaki rozet de buradan beslenir.
final notificationsProvider = StateNotifierProvider.autoDispose<NotificationsController, NotificationsState>((ref) {
  ref.watch(sessionProvider.select((session) => session.token));
  return NotificationsController(ref.watch(notificationsApiProvider));
});
