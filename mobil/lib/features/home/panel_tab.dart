import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../core/api_client.dart';
import '../../core/errors.dart';
import '../../core/format.dart';
import '../../core/l10n.dart';
import '../../core/providers.dart';
import '../../core/specialty.dart';
import '../../core/theme.dart';
import '../../widgets/ui.dart';
import '../appointments/appointment.dart';
import '../appointments/appointments_providers.dart';
import '../booking/booking_screen.dart';
import '../care/care.dart';
import '../care/care_api.dart';
import '../care/dose_list.dart';
import '../care/medications_screen.dart';
import '../care/tracking_screen.dart';
import '../care/triage_screen.dart';
import '../notifications/notifications_controller.dart';
import '../notifications/notifications_tab.dart';
import '../records/records_providers.dart';
import '../records/records_tab.dart';
import 'acting_banner.dart';

/// Alt çubuktaki sekme sıraları (home_shell.dart ile aynı).
const int appointmentsTabIndex = 1;
const int healthTabIndex = 2;

class PanelTab extends ConsumerWidget {
  const PanelTab({super.key, required this.onOpenTab});

  /// Alt çubukta başka bir sekmeye geçmek için.
  final ValueChanged<int> onOpenTab;

  Future<void> _refresh(WidgetRef ref) async {
    ref
      ..invalidate(appointmentsProvider)
      ..invalidate(medicalRecordsProvider)
      ..invalidate(medicationsProvider)
      ..invalidate(trackingProvider);

    try {
      await Future.wait<Object?>([
        ref.read(appointmentsProvider.future),
        ref.read(medicalRecordsProvider.future),
        ref.read(notificationsProvider.notifier).refresh(),
      ]);
    } catch (_) {
      // Hatalar ilgili bölümlerde zaten gösteriliyor.
    }
  }

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final appointments = ref.watch(appointmentsProvider);
    final records = ref.watch(medicalRecordsProvider).valueOrNull;
    final unread = ref.watch(notificationsProvider.select((state) => state.unread));
    final doses = ref.watch(medicationsProvider).valueOrNull?.today ?? const <Dose>[];
    final measurements = ref.watch(trackingProvider).valueOrNull;
    final latest = [
      if (measurements != null)
        for (final type in MeasureType.values)
          if (measurements.of(type).isNotEmpty) measurements.of(type).first,
    ];

    final name = ref.watch(meProvider).valueOrNull?.name.trim() ?? '';
    final firstName = name.isEmpty ? '' : name.split(RegExp(r'\s+')).first;
    final unpaid = records == null ? '—' : '${records.invoices.where((invoice) => invoice.canPay).length}';

    void openNotifications() => openPage<void>(context, const NotificationsTab());

    return Scaffold(
      body: SafeArea(
        bottom: false,
        child: RefreshIndicator(
          onRefresh: () => _refresh(ref),
          child: ListView(
            physics: const AlwaysScrollableScrollPhysics(),
            padding: EdgeInsets.fromLTRB(20, 18, 20, 24 + MediaQuery.paddingOf(context).bottom),
            children: [
              Row(
                children: [
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(
                          firstName.isEmpty ? context.t('nav.panel') : context.t('mobile.home_hello', {'name': firstName}),
                          key: const Key('home_hello'),
                          style: const TextStyle(fontSize: 28, fontWeight: FontWeight.w700, letterSpacing: -1.1, height: 1.15),
                        ),
                        const SizedBox(height: 3),
                        Text(formatLongDay(context, DateTime.now()), style: TextStyle(color: context.hd.soft)),
                      ],
                    ),
                  ),
                  IconButton(
                    key: const Key('home_bell'),
                    tooltip: context.t('notifications.title'),
                    style: IconButton.styleFrom(
                      fixedSize: const Size.square(50),
                      backgroundColor: context.hd.card,
                      foregroundColor: context.hd.ink,
                      side: BorderSide(color: context.hd.line),
                    ),
                    onPressed: openNotifications,
                    icon: Badge(
                      isLabelVisible: unread > 0,
                      label: Text(unread > 99 ? '99+' : '$unread'),
                      child: const Icon(Icons.notifications_outlined),
                    ),
                  ),
                ],
              ),
              const SizedBox(height: 20),
              const ActingBanner(),
              appointments.when(
                skipLoadingOnReload: true,
                data: (all) {
                  final upcoming = AppointmentGroups.from(all, DateTime.now()).upcoming;

                  return upcoming.isEmpty
                      ? const _BookCard()
                      : _NextAppointmentCard(item: upcoming.first, onOpen: () => onOpenTab(appointmentsTabIndex));
                },
                loading: () => const SizedBox(height: 190, child: Center(child: CircularProgressIndicator())),
                error: (error, _) => RetryBox(error: error, onRetry: () => ref.invalidate(appointmentsProvider)),
              ),
              const SizedBox(height: 14),
              _TileRow([
                _ActionTile(icon: Icons.add_circle_outline, label: context.t('nav.book_appointment'), onTap: () => openPage<void>(context, const BookingScreen())),
                _ActionTile(icon: Icons.quiz_outlined, label: context.t('nav.quick_assessment'), onTap: () => openPage<void>(context, const TriageScreen())),
              ]),
              const SizedBox(height: 12),
              _TileRow([
                _ActionTile(icon: Icons.monitor_heart_outlined, label: context.t('care.tracking_title'), onTap: () => openPage<void>(context, const TrackingScreen())),
                _ActionTile(icon: Icons.medication_outlined, label: context.t('care.medications_title'), onTap: () => openPage<void>(context, const MedicationsScreen())),
              ]),
              const SizedBox(height: 12),
              _TileRow([
                _StatTile(
                  key: const Key('home_unpaid'),
                  label: context.t('mobile.home_unpaid'),
                  value: unpaid,
                  onTap: () => openPage<void>(context, const MedicalRecordsTab(initialIndex: 3)),
                ),
                _StatTile(
                  key: const Key('home_unread'),
                  label: context.t('mobile.home_unread'),
                  value: '$unread',
                  onTap: openNotifications,
                ),
              ]),
              if (doses.isNotEmpty) ...[
                SectionTitle(
                  context.t('care.today_medicines'),
                  action: context.t('mobile.see_all'),
                  onAction: () => openPage<void>(context, const MedicationsScreen()),
                ),
                HdCard(padding: const EdgeInsets.symmetric(horizontal: 18, vertical: 6), child: DoseList(doses: doses)),
              ],
              if (latest.isNotEmpty) ...[
                SectionTitle(
                  context.t('care.recent_values'),
                  action: context.t('mobile.see_all'),
                  onAction: () => openPage<void>(context, const TrackingScreen()),
                ),
                HdCard(
                  padding: const EdgeInsets.symmetric(horizontal: 20, vertical: 6),
                  child: Column(
                    children: [
                      for (final (index, item) in latest.indexed) ...[
                        if (index > 0) const Divider(),
                        Padding(
                          padding: const EdgeInsets.symmetric(vertical: 13),
                          child: Row(
                            children: [
                              Expanded(
                                child: Column(
                                  crossAxisAlignment: CrossAxisAlignment.start,
                                  children: [
                                    Text(context.t('care.type_${item.type.name}'), style: const TextStyle(fontWeight: FontWeight.w700)),
                                    Text(formatDate(context, item.at), style: TextStyle(color: context.hd.soft, fontSize: 13)),
                                  ],
                                ),
                              ),
                              Text(item.label, style: const TextStyle(fontSize: 19, fontWeight: FontWeight.w700, letterSpacing: -0.5)),
                            ],
                          ),
                        ),
                      ],
                    ],
                  ),
                ),
              ],
            ],
          ),
        ),
      ),
    );
  }
}

/// Yan yana iki eşit yükseklikte kutu.
class _TileRow extends StatelessWidget {
  const _TileRow(this.children);

  final List<Widget> children;

  @override
  Widget build(BuildContext context) => IntrinsicHeight(
        child: Row(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            Expanded(child: children.first),
            const SizedBox(width: 12),
            Expanded(child: children.last),
          ],
        ),
      );
}

class _ActionTile extends StatelessWidget {
  const _ActionTile({required this.icon, required this.label, required this.onTap});

  final IconData icon;
  final String label;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) => HdCard(
        onTap: onTap,
        padding: const EdgeInsets.all(16),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            IconTile(icon),
            const SizedBox(height: 14),
            Text(label, style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 16, height: 1.2)),
          ],
        ),
      );
}

class _StatTile extends StatelessWidget {
  const _StatTile({super.key, required this.label, required this.value, required this.onTap});

  final String label;
  final String value;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) => HdCard(
        onTap: onTap,
        padding: const EdgeInsets.symmetric(horizontal: 18, vertical: 14),
        child: Row(
          children: [
            Expanded(child: Text(label, style: TextStyle(color: context.hd.soft, fontSize: 14, height: 1.25))),
            const SizedBox(width: 8),
            Text(value, style: const TextStyle(fontSize: 28, fontWeight: FontWeight.w700, letterSpacing: -1)),
          ],
        ),
      );
}

class _BookCard extends StatelessWidget {
  const _BookCard();

  @override
  Widget build(BuildContext context) => HdHero(
        key: const Key('home_next'),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(
              context.t('mobile.appt_none_upcoming'),
              style: const TextStyle(fontSize: 23, fontWeight: FontWeight.w700, letterSpacing: -0.7, height: 1.2),
            ),
            const SizedBox(height: 22),
            FilledButton(
              key: const Key('home_book'),
              style: _onHero,
              onPressed: () => openPage<void>(context, const BookingScreen()),
              child: Text(context.t('nav.book_appointment')),
            ),
          ],
        ),
      );
}

final ButtonStyle _onHero = FilledButton.styleFrom(backgroundColor: Colors.white, foregroundColor: const Color(0xFF0A3AA8));

class _NextAppointmentCard extends ConsumerWidget {
  const _NextAppointmentCard({required this.item, required this.onOpen});

  final Appointment item;
  final VoidCallback onOpen;

  String _when(BuildContext context) => switch (daysUntil(item.scheduledAt)) {
        0 => context.t('mobile.today'),
        1 => context.t('mobile.tomorrow'),
        final days => context.t('mobile.in_days', {'count': days}),
      };

  Future<void> _confirm(BuildContext context, WidgetRef ref) async {
    try {
      await ref.read(appointmentsApiProvider).confirmAttendance(item.id);
      if (!context.mounted) return;
      showMessage(context, context.t('care.attendance_saved'));
    } on ApiException catch (e) {
      if (!context.mounted) return;
      showMessage(context, messageFor(context, e));
    }
    ref.invalidate(appointmentsProvider);
  }

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    const soft = Color(0xFFDCEBFF);

    return HdHero(
      key: const Key('home_next'),
      onTap: onOpen,
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Expanded(child: Text(context.t('mobile.home_next'), style: const TextStyle(color: soft, fontSize: 15))),
              Container(
                padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 5),
                decoration: BoxDecoration(color: Colors.white.withValues(alpha: 0.2), borderRadius: BorderRadius.circular(20)),
                child: Text(_when(context), style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 13)),
              ),
            ],
          ),
          const SizedBox(height: 18),
          Row(
            children: [
              HdAvatar(name: item.doctorName, photoUrl: item.photoUrl, size: 68),
              const SizedBox(width: 16),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(item.doctorName, style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 21, letterSpacing: -0.6, height: 1.2)),
                    if (item.specialty.isNotEmpty) Text(specialtyName(context, item.specialty), style: const TextStyle(color: soft)),
                  ],
                ),
              ),
            ],
          ),
          const SizedBox(height: 18),
          Container(
            padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 13),
            decoration: BoxDecoration(color: Colors.white.withValues(alpha: 0.15), borderRadius: BorderRadius.circular(18)),
            child: Row(
              children: [
                const Icon(Icons.event_outlined, color: Colors.white, size: 21),
                const SizedBox(width: 10),
                Expanded(child: Text(formatLongDay(context, item.scheduledAt), style: const TextStyle(fontWeight: FontWeight.w700))),
                Text(formatTime(item.scheduledAt), style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 20, letterSpacing: -0.5)),
              ],
            ),
          ),
          if (item.attendanceConfirmed) ...[
            const SizedBox(height: 14),
            Row(
              children: [
                const Icon(Icons.check_circle, color: Colors.white, size: 19),
                const SizedBox(width: 8),
                Expanded(child: Text(context.t('care.attendance_confirmed'))),
              ],
            ),
          ] else if (item.attendanceOpen) ...[
            const SizedBox(height: 18),
            Text(context.t('care.attendance_title'), style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 16)),
            const SizedBox(height: 12),
            Row(
              children: [
                Expanded(
                  child: FilledButton(
                    key: const Key('attend_yes'),
                    style: _onHero,
                    onPressed: () => _confirm(context, ref),
                    child: Text(context.t('care.attendance_yes')),
                  ),
                ),
                const SizedBox(width: 10),
                Expanded(
                  child: OutlinedButton(
                    key: const Key('attend_no'),
                    style: OutlinedButton.styleFrom(
                      backgroundColor: Colors.transparent,
                      foregroundColor: Colors.white,
                      side: const BorderSide(color: Colors.white54),
                    ),
                    onPressed: onOpen,
                    child: Text(context.t('care.attendance_no'), textAlign: TextAlign.center),
                  ),
                ),
              ],
            ),
          ],
        ],
      ),
    );
  }
}
