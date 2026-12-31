import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../core/l10n.dart';
import '../../core/theme.dart';
import '../../widgets/ui.dart';
import '../care/calculator_screen.dart';
import '../care/family_screen.dart';
import '../care/medications_screen.dart';
import '../care/sharing_screen.dart';
import '../care/tracking_screen.dart';
import '../care/triage_screen.dart';
import '../profile/health_profile_screen.dart';
import '../records/records_providers.dart';
import '../records/records_tab.dart';
import 'acting_banner.dart';

/// Hastanın sağlıkla ilgili bütün sayfalarına açılan sekme.
class HealthTab extends ConsumerWidget {
  const HealthTab({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final records = ref.watch(medicalRecordsProvider).valueOrNull;

    final groups = [
      (Icons.assignment_outlined, 'mobile.rec_tab_visits', records?.encounters.length),
      (Icons.receipt_long_outlined, 'mobile.rec_tab_prescriptions', records?.prescriptions.length),
      (Icons.science_outlined, 'mobile.rec_tab_labs', records?.labResults.length),
      (Icons.payments_outlined, 'mobile.rec_tab_invoices', records?.invoices.length),
    ];

    Widget recordTile(int index) {
      final (icon, key, count) = groups[index];

      return HdCard(
        onTap: () => openPage<void>(context, MedicalRecordsTab(initialIndex: index)),
        padding: const EdgeInsets.all(16),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              children: [
                IconTile(icon),
                const Spacer(),
                Text(
                  count == null ? '' : '$count',
                  style: TextStyle(fontSize: 24, fontWeight: FontWeight.w700, letterSpacing: -0.8, color: context.hd.soft),
                ),
              ],
            ),
            const SizedBox(height: 14),
            Text(context.t(key), style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 16)),
          ],
        ),
      );
    }

    void open(Widget page) => openPage<void>(context, page);

    return Scaffold(
      appBar: AppBar(title: Text(context.t('mobile.health_tab'))),
      body: RefreshIndicator(
        onRefresh: () async {
          ref.invalidate(medicalRecordsProvider);
          try {
            await ref.read(medicalRecordsProvider.future);
          } catch (_) {
            // Sayılar boş kalır; hata kayıtlar sayfasında gösterilir.
          }
        },
        child: ListView(
          physics: const AlwaysScrollableScrollPhysics(),
          padding: EdgeInsets.fromLTRB(20, 8, 20, 24 + MediaQuery.paddingOf(context).bottom),
          children: [
            const ActingBanner(),
            for (final start in [0, 2]) ...[
              if (start > 0) const SizedBox(height: 12),
              Row(
                children: [
                  Expanded(child: recordTile(start)),
                  const SizedBox(width: 12),
                  Expanded(child: recordTile(start + 1)),
                ],
              ),
            ],
            SectionTitle(context.t('mobile.daily_care')),
            HdCard(
              padding: const EdgeInsets.symmetric(vertical: 6),
              child: Column(
                children: [
                  MenuRow(icon: Icons.monitor_heart_outlined, title: context.t('care.tracking_title'), onTap: () => open(const TrackingScreen())),
                  MenuRow(icon: Icons.medication_outlined, title: context.t('care.medications_title'), onTap: () => open(const MedicationsScreen())),
                  MenuRow(icon: Icons.quiz_outlined, title: context.t('nav.quick_assessment'), onTap: () => open(const TriageScreen())),
                  MenuRow(icon: Icons.calculate_outlined, title: context.t('health.title'), onTap: () => open(const CalculatorScreen()), last: true),
                ],
              ),
            ),
            SectionTitle(context.t('care.group_family')),
            HdCard(
              padding: const EdgeInsets.symmetric(vertical: 6),
              child: Column(
                children: [
                  MenuRow(icon: Icons.favorite_outline, title: context.t('nav.health_profile'), onTap: () => open(const HealthProfileScreen())),
                  MenuRow(icon: Icons.family_restroom, title: context.t('care.family_title'), onTap: () => open(const FamilyScreen())),
                  MenuRow(icon: Icons.verified_user_outlined, title: context.t('care.sharing_title'), onTap: () => open(const SharingScreen()), last: true),
                ],
              ),
            ),
          ],
        ),
      ),
    );
  }
}
