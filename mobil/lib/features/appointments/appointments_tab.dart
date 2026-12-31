import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../core/api_client.dart';
import '../../core/errors.dart';
import '../../core/format.dart';
import '../../core/l10n.dart';
import '../../core/specialty.dart';
import '../../core/theme.dart';
import '../../widgets/ui.dart';
import '../home/acting_banner.dart';
import 'appointment.dart';
import 'appointments_providers.dart';

class AppointmentsTab extends ConsumerStatefulWidget {
  const AppointmentsTab({super.key});

  @override
  ConsumerState<AppointmentsTab> createState() => _AppointmentsTabState();
}

class _AppointmentsTabState extends ConsumerState<AppointmentsTab> {
  bool _past = false;

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(title: Text(context.t('nav.appointments'))),
      body: AsyncPage<List<Appointment>>(
        value: ref.watch(appointmentsProvider),
        onRefresh: () => ref.refresh(appointmentsProvider.future),
        builder: (all) {
          final groups = AppointmentGroups.from(all, DateTime.now());
          final items = _past ? groups.past : groups.upcoming;

          return [
            const ActingBanner(),
            HdSegments(
              labels: [context.t('mobile.appt_upcoming'), context.t('mobile.appt_past')],
              selected: _past ? 1 : 0,
              onSelected: (index) => setState(() => _past = index == 1),
            ),
            const SizedBox(height: 16),
            if (items.isEmpty) EmptyState(icon: Icons.event_available_outlined, text: context.t(_past ? 'mobile.appt_none_past' : 'mobile.appt_none_upcoming')),
            for (final item in items) Padding(padding: const EdgeInsets.only(bottom: 12), child: _AppointmentCard(item: item)),
          ];
        },
      ),
    );
  }
}

class _AppointmentCard extends ConsumerWidget {
  const _AppointmentCard({required this.item});

  final Appointment item;

  static const Map<String, PillTone> _tones = {
    'pending': PillTone.orange,
    'confirmed': PillTone.blue,
    'completed': PillTone.green,
    'cancelled': PillTone.red,
    'no_show': PillTone.neutral,
  };

  Future<void> _cancel(BuildContext context, WidgetRef ref) async {
    final yes = await confirmDialog(
      context,
      title: context.t('mobile.appt_cancel_title'),
      body: context.t('mobile.appt_cancel_body'),
      yes: context.t('mobile.appt_yes_cancel'),
    );
    if (!yes || !context.mounted) return;

    try {
      await ref.read(appointmentsApiProvider).cancel(item.id);
      if (!context.mounted) return;
      showMessage(context, context.t('mobile.appt_cancelled_ok'));
      ref.invalidate(appointmentsProvider);
    } on ApiException catch (e) {
      if (context.mounted) showMessage(context, messageFor(context, e));
    }
  }

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final hd = context.hd;
    final translations = I18n.of(context);
    final statusKey = 'mobile.status_${item.status}';
    final status = translations.has(statusKey) ? translations.t(statusKey) : item.status;

    return HdCard(
      padding: const EdgeInsets.all(18),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          Row(
            children: [
              Container(
                width: 60,
                padding: const EdgeInsets.symmetric(vertical: 9),
                decoration: BoxDecoration(color: hd.wash, borderRadius: BorderRadius.circular(18)),
                child: Column(
                  children: [
                    Text('${item.scheduledAt.day}', style: const TextStyle(fontSize: 23, fontWeight: FontWeight.w700, letterSpacing: -0.8, height: 1.15)),
                    Text(formatMonth(context, item.scheduledAt), style: TextStyle(color: hd.blue, fontSize: 12.5, fontWeight: FontWeight.w700)),
                  ],
                ),
              ),
              const SizedBox(width: 16),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(item.doctorName, style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 17, letterSpacing: -0.3)),
                    if (item.specialty.isNotEmpty) Text(specialtyName(context, item.specialty), style: TextStyle(color: hd.soft)),
                    Text('${formatWeekday(context, item.scheduledAt)}, ${formatTime(item.scheduledAt)}', style: const TextStyle(fontWeight: FontWeight.w700)),
                  ],
                ),
              ),
              HdAvatar(name: item.doctorName, photoUrl: item.photoUrl, size: 50),
            ],
          ),
          const SizedBox(height: 14),
          Wrap(
            alignment: WrapAlignment.spaceBetween,
            crossAxisAlignment: WrapCrossAlignment.center,
            children: [
              StatusPill(status, tone: _tones[item.status] ?? PillTone.neutral),
              if (item.canCancel)
                TextButton(
                  style: TextButton.styleFrom(foregroundColor: hd.red),
                  onPressed: () => _cancel(context, ref),
                  child: Text(context.t('mobile.appt_cancel')),
                ),
            ],
          ),
        ],
      ),
    );
  }
}
