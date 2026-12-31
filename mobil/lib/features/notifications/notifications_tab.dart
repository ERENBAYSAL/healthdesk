import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../core/errors.dart';
import '../../core/format.dart';
import '../../core/l10n.dart';
import '../../core/theme.dart';
import '../../widgets/error_banner.dart';
import '../../widgets/ui.dart';
import 'notification_item.dart';
import 'notifications_controller.dart';

class NotificationsTab extends ConsumerWidget {
  const NotificationsTab({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final state = ref.watch(notificationsProvider);
    final controller = ref.read(notificationsProvider.notifier);

    return Scaffold(
      appBar: AppBar(
        title: Text(context.t('notifications.title')),
      ),
      body: _body(context, state, controller),
    );
  }

  Widget _body(BuildContext context, NotificationsState state, NotificationsController controller) {
    if (!state.loadedOnce) {
      final error = state.error;
      if (error == null) return const Center(child: CircularProgressIndicator());

      return ListView(
        padding: const EdgeInsets.all(20),
        children: [
          ErrorBanner(message: messageFor(context, error)),
          OutlinedButton(
            onPressed: controller.refresh,
            child: Text(context.t('mobile.retry')),
          ),
        ],
      );
    }

    return RefreshIndicator(
      onRefresh: controller.refresh,
      child: state.items.isEmpty
          ? ListView(
              physics: const AlwaysScrollableScrollPhysics(),
              padding: const EdgeInsets.all(32),
              children: [EmptyState(icon: Icons.notifications_none_outlined, text: context.t('notifications.none'))],
            )
          : ListView(
              physics: const AlwaysScrollableScrollPhysics(),
              padding: const EdgeInsets.fromLTRB(20, 4, 20, 24),
              children: [
                if (state.error != null) ErrorBanner(message: messageFor(context, state.error!)),
                if (state.unread > 0)
                  Align(
                    alignment: AlignmentDirectional.centerEnd,
                    child: TextButton(
                      key: const Key('read_all'),
                      onPressed: controller.markAllRead,
                      child: Text(context.t('mobile.notif_read_all')),
                    ),
                  ),
                for (final item in state.items)
                  Padding(
                    padding: const EdgeInsets.only(bottom: 12),
                    child: _NotificationTile(item: item, onTap: () => controller.markRead(item.id)),
                  ),
                if (state.hasMore)
                  Center(
                    child: state.loading
                        ? const Padding(padding: EdgeInsets.all(12), child: CircularProgressIndicator())
                        : TextButton(
                            key: const Key('load_more'),
                            onPressed: controller.loadMore,
                            child: Text(context.t('mobile.notif_load_more')),
                          ),
                  ),
              ],
            ),
    );
  }
}

class _NotificationTile extends StatelessWidget {
  const _NotificationTile({required this.item, required this.onTap});

  final AppNotification item;
  final VoidCallback onTap;

  static const Map<String, IconData> _icons = {
    'medicine_due': Icons.medication_outlined,
    'waitlist_offer': Icons.event_available_outlined,
    'attendance_ask': Icons.how_to_reg_outlined,
    'appointment_cancelled': Icons.event_busy_outlined,
    'appointment_completed': Icons.check_circle_outline,
  };

  @override
  Widget build(BuildContext context) {
    final hd = context.hd;

    return HdCard(
      onTap: onTap,
      padding: const EdgeInsets.all(16),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          IconTile(
            _icons[item.type] ?? Icons.event_outlined,
            color: item.read ? hd.soft : null,
            background: item.read ? hd.tint : null,
          ),
          const SizedBox(width: 14),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  item.message.isEmpty ? context.t('notifications.unknown') : item.message,
                  style: TextStyle(fontWeight: item.read ? FontWeight.w400 : FontWeight.w700, height: 1.35, fontSize: 15.5),
                ),
                const SizedBox(height: 5),
                Text(formatDateTime(context, item.createdAt), style: TextStyle(color: hd.soft, fontSize: 13)),
              ],
            ),
          ),
          if (!item.read) ...[const SizedBox(width: 8), StatusPill(context.t('notifications.new_badge'))],
        ],
      ),
    );
  }
}
