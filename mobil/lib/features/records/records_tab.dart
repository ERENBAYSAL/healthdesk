import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../core/format.dart';
import '../../core/l10n.dart';
import '../../core/theme.dart';
import '../../widgets/ui.dart';
import 'document_button.dart';
import 'payment_screen.dart';
import 'records.dart';
import 'records_providers.dart';

class MedicalRecordsTab extends ConsumerWidget {
  const MedicalRecordsTab({super.key, this.initialIndex = 0});

  /// 0 muayeneler, 1 reçeteler, 2 tahliller, 3 faturalar
  final int initialIndex;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final records = ref.watch(medicalRecordsProvider);

    return DefaultTabController(
      length: 4,
      initialIndex: initialIndex,
      child: Scaffold(
        appBar: AppBar(
          title: Text(context.t('nav.medical_records')),
          bottom: TabBar(
            isScrollable: true,
            tabAlignment: TabAlignment.start,
            dividerColor: context.hd.line,
            labelColor: context.hd.blue,
            unselectedLabelColor: context.hd.soft,
            indicatorColor: context.hd.blue,
            labelStyle: const TextStyle(fontFamily: 'Onest', fontWeight: FontWeight.w700, fontSize: 15),
            tabs: [
              Tab(text: context.t('mobile.rec_tab_visits')),
              Tab(text: context.t('mobile.rec_tab_prescriptions')),
              Tab(text: context.t('mobile.rec_tab_labs')),
              Tab(text: context.t('mobile.rec_tab_invoices')),
            ],
          ),
        ),
        body: records.when(
          skipLoadingOnReload: true,
          data: (data) => TabBarView(
            children: [
              _RecordList(
                count: data.encounters.length,
                icon: Icons.assignment_outlined,
                emptyKey: 'mobile.rec_none_visits',
                itemBuilder: (context, index) => _EncounterCard(item: data.encounters[index]),
              ),
              _RecordList(
                count: data.prescriptions.length,
                icon: Icons.receipt_long_outlined,
                emptyKey: 'mobile.rec_none_prescriptions',
                itemBuilder: (context, index) => _PrescriptionCard(item: data.prescriptions[index]),
              ),
              _RecordList(
                count: data.labResults.length,
                icon: Icons.science_outlined,
                emptyKey: 'mobile.rec_none_labs',
                itemBuilder: (context, index) => _LabCard(item: data.labResults[index]),
              ),
              _RecordList(
                count: data.invoices.length,
                icon: Icons.payments_outlined,
                emptyKey: 'mobile.rec_none_invoices',
                itemBuilder: (context, index) => _InvoiceCard(item: data.invoices[index]),
              ),
            ],
          ),
          loading: () => const Center(child: CircularProgressIndicator()),
          error: (error, _) => ListView(
            padding: const EdgeInsets.all(20),
            children: [RetryBox(error: error, onRetry: () => ref.invalidate(medicalRecordsProvider))],
          ),
        ),
      ),
    );
  }
}

class _RecordList extends ConsumerWidget {
  const _RecordList({required this.count, required this.icon, required this.emptyKey, required this.itemBuilder});

  final int count;
  final IconData icon;
  final String emptyKey;
  final IndexedWidgetBuilder itemBuilder;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    return RefreshIndicator(
      onRefresh: () async {
        ref.invalidate(medicalRecordsProvider);
        await ref.read(medicalRecordsProvider.future);
      },
      child: count == 0
          ? ListView(
              physics: const AlwaysScrollableScrollPhysics(),
              padding: const EdgeInsets.all(20),
              children: [EmptyState(icon: icon, text: context.t(emptyKey))],
            )
          : ListView.separated(
              physics: const AlwaysScrollableScrollPhysics(),
              padding: const EdgeInsets.all(16),
              itemCount: count,
              separatorBuilder: (context, index) => const SizedBox(height: 12),
              itemBuilder: itemBuilder,
            ),
    );
  }
}

class _RecordCard extends StatelessWidget {
  const _RecordCard({this.title, this.subtitle, this.trailing, required this.children});

  final String? title;
  final String? subtitle;
  final Widget? trailing;
  final List<Widget> children;

  @override
  Widget build(BuildContext context) {
    return HdCard(
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      (title == null || title!.isEmpty) ? '—' : title!,
                      style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 18, letterSpacing: -0.4),
                    ),
                    if (subtitle != null && subtitle!.isNotEmpty) Text(subtitle!, style: TextStyle(color: context.hd.soft)),
                  ],
                ),
              ),
              if (trailing != null) ...[const SizedBox(width: 8), trailing!],
            ],
          ),
          ...children,
        ],
      ),
    );
  }
}

class _DateText extends StatelessWidget {
  const _DateText(this.date);

  final DateTime? date;

  @override
  Widget build(BuildContext context) =>
      Text(formatDate(context, date), style: TextStyle(color: context.hd.soft, fontSize: 13));
}

class _Field extends StatelessWidget {
  const _Field(this.label, this.value);

  final String label;
  final String? value;

  @override
  Widget build(BuildContext context) {
    final text = value;
    if (text == null) return const SizedBox.shrink();

    return Padding(
      padding: const EdgeInsets.only(top: 14),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(label, style: TextStyle(color: context.hd.soft, fontSize: 13.5)),
          const SizedBox(height: 2),
          Text(text, style: const TextStyle(fontSize: 15.5, height: 1.4)),
        ],
      ),
    );
  }
}

class _EncounterCard extends StatelessWidget {
  const _EncounterCard({required this.item});

  final Encounter item;

  @override
  Widget build(BuildContext context) {
    return _RecordCard(
      title: item.doctorName,
      subtitle: item.specialtyLabel,
      trailing: _DateText(item.date),
      children: [
        _Field(context.t('mobile.rec_complaint'), item.chiefComplaint),
        _Field(context.t('mobile.rec_findings'), item.findings),
        _Field(context.t('mobile.rec_diagnosis'), item.diagnosis),
        _Field(context.t('mobile.rec_plan'), item.plan),
      ],
    );
  }
}

class _PrescriptionCard extends StatelessWidget {
  const _PrescriptionCard({required this.item});

  final Prescription item;

  @override
  Widget build(BuildContext context) {
    return _RecordCard(
      title: item.doctorName,
      subtitle: item.specialtyLabel,
      trailing: _DateText(item.date),
      children: [
        for (final line in item.items)
          Padding(
            padding: const EdgeInsets.only(top: 10),
            child: Row(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Icon(Icons.medication_outlined, size: 20, color: context.hd.blue),
                const SizedBox(width: 8),
                Expanded(child: Text(line.label)),
              ],
            ),
          ),
        _Field(context.t('mobile.rec_notes'), item.notes),
        Padding(
          padding: const EdgeInsets.only(top: 14),
          child: DocumentButton(
            key: Key('pdf_rx_${item.id}'),
            path: '/prescriptions/${item.id}/pdf',
            fallbackName: 'prescription-${item.id}.pdf',
            labelKey: 'mobile.file_open_pdf',
          ),
        ),
      ],
    );
  }
}

class _LabCard extends StatelessWidget {
  const _LabCard({required this.item});

  final LabResult item;

  @override
  Widget build(BuildContext context) {
    return _RecordCard(
      title: item.testName,
      subtitle: item.doctorName,
      trailing: _DateText(item.testedAt),
      children: [
        _Field(context.t('mobile.rec_result'), item.result),
        if (item.hasFile)
          Padding(
            padding: const EdgeInsets.only(top: 14),
            child: DocumentButton(
              key: Key('pdf_lab_${item.id}'),
              path: '/lab-results/${item.id}/file',
              fallbackName: 'lab-report-${item.id}.pdf',
              labelKey: 'mobile.file_open_report',
            ),
          ),
      ],
    );
  }
}

class _InvoiceCard extends StatelessWidget {
  const _InvoiceCard({required this.item});

  final Invoice item;

  @override
  Widget build(BuildContext context) {
    return _RecordCard(
      title: item.doctorName,
      subtitle: item.specialtyLabel,
      trailing: _InvoiceChip(paid: item.isPaid),
      children: [
        Padding(
          padding: const EdgeInsets.only(top: 6),
          child: _DateText(item.date),
        ),
        _MoneyRow(context.t('mobile.inv_total'), formatMoney(context, item.amount)),
        if (item.sgkCovered > 0) _MoneyRow(context.t('mobile.inv_sgk'), formatMoney(context, item.sgkCovered)),
        _MoneyRow(context.t('mobile.inv_payable'), formatMoney(context, item.payable), bold: true),
        Padding(
          padding: const EdgeInsets.only(top: 14),
          child: DocumentButton(
            key: Key('pdf_inv_${item.id}'),
            path: '/invoices/${item.id}/pdf',
            fallbackName: 'invoice-${item.id}.pdf',
            labelKey: 'mobile.file_open_pdf',
          ),
        ),
        if (item.canPay)
          Padding(
            padding: const EdgeInsets.only(top: 14),
            child: FilledButton(
              key: Key('pay_${item.id}'),
              onPressed: () => openPage<void>(context, PaymentScreen(invoice: item)),
              child: Text(context.t('mobile.inv_pay')),
            ),
          ),
      ],
    );
  }
}

class _MoneyRow extends StatelessWidget {
  const _MoneyRow(this.label, this.value, {this.bold = false});

  final String label;
  final String value;
  final bool bold;

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.only(top: 6),
      child: Row(
        children: [
          Expanded(child: Text(label, style: TextStyle(color: context.hd.soft))),
          Text(
            value,
            style: TextStyle(fontWeight: FontWeight.w700, fontSize: bold ? 20 : 15, letterSpacing: bold ? -0.5 : 0),
          ),
        ],
      ),
    );
  }
}

class _InvoiceChip extends StatelessWidget {
  const _InvoiceChip({required this.paid});

  final bool paid;

  @override
  Widget build(BuildContext context) {
    return StatusPill(
      context.t(paid ? 'mobile.inv_status_paid' : 'mobile.inv_status_unpaid'),
      tone: paid ? PillTone.green : PillTone.orange,
    );
  }
}
