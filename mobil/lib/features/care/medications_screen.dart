import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../core/api_client.dart';
import '../../core/errors.dart';
import '../../core/format.dart';
import '../../core/l10n.dart';
import '../../core/theme.dart';
import '../../widgets/error_banner.dart';
import '../../widgets/ui.dart';
import '../home/acting_banner.dart';
import 'care.dart';
import 'care_api.dart';
import 'dose_list.dart';

class MedicationsScreen extends ConsumerWidget {
  const MedicationsScreen({super.key});

  Future<void> _edit(BuildContext context, MedicinePlan plan) async {
    final saved = await showModalBottomSheet<bool>(
      context: context,
      isScrollControlled: true,
      useSafeArea: true,
      showDragHandle: true,
      builder: (_) => MedicineForm(plan: plan),
    );
    if (saved == true && context.mounted) showMessage(context, context.t('care.medicine_saved'));
  }

  Future<void> _finish(BuildContext context, WidgetRef ref, MedicinePlan plan) async {
    final yes = await confirmDialog(context, title: context.t('care.finish_title'), body: context.t('care.finish_body'), yes: context.t('care.finish'), danger: false);
    if (!yes) return;

    try {
      await ref.read(medicationsProvider.notifier).run((api) => api.finishMedicine(plan.id!));
      if (context.mounted) showMessage(context, context.t('care.medicine_finished'));
    } on ApiException catch (e) {
      if (context.mounted) showMessage(context, messageFor(context, e));
    }
  }

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final hd = context.hd;

    return Scaffold(
      appBar: AppBar(title: Text(context.t('care.medications_title'))),
      floatingActionButton: FloatingActionButton.extended(
        key: const Key('add_medicine'),
        backgroundColor: hdPrimary,
        foregroundColor: Colors.white,
        onPressed: () => _edit(context, const MedicinePlan(name: '', times: ['09:00'])),
        icon: const Icon(Icons.add),
        label: Text(context.t('care.add_medicine'), style: const TextStyle(fontWeight: FontWeight.w700)),
      ),
      body: AsyncPage<Medications>(
        value: ref.watch(medicationsProvider),
        onRefresh: () => ref.refresh(medicationsProvider.future),
        builder: (data) => [
          const ActingBanner(),
          HdCard(
            padding: const EdgeInsets.fromLTRB(20, 18, 16, 8),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(context.t('care.today_medicines'), style: const TextStyle(fontSize: 19, fontWeight: FontWeight.w700, letterSpacing: -0.5)),
                if (data.today.isEmpty)
                  Padding(
                    padding: const EdgeInsets.symmetric(vertical: 14),
                    child: Text(context.t('care.no_medicines'), style: TextStyle(color: hd.soft, height: 1.4)),
                  )
                else
                  DoseList(doses: data.today),
              ],
            ),
          ),
          if (data.week.any((day) => day.total > 0)) ...[const SizedBox(height: 14), _Week(data.week)],
          if (data.suggestions.isNotEmpty) ...[
            SectionTitle(context.t('care.from_prescription')),
            for (final item in data.suggestions)
              _MedicineCard(
                item: item,
                actions: [
                  Expanded(child: FilledButton(style: _small, onPressed: () => _edit(context, item), child: Text(context.t('care.set_times')))),
                ],
              ),
          ],
          if (data.plans.isNotEmpty) ...[
            SectionTitle(context.t('care.my_medicines')),
            for (final item in data.plans)
              _MedicineCard(
                item: item,
                actions: [
                  Expanded(child: OutlinedButton(style: _small, onPressed: () => _edit(context, item), child: Text(context.t('care.edit')))),
                  const SizedBox(width: 10),
                  Expanded(
                    child: OutlinedButton(
                      key: Key('finish_${item.id}'),
                      style: _small.copyWith(foregroundColor: WidgetStatePropertyAll(hd.red)),
                      onPressed: () => _finish(context, ref, item),
                      child: Text(context.t('care.finish')),
                    ),
                  ),
                ],
              ),
          ],
          const SizedBox(height: 10),
          Text(context.t('care.medicine_note'), style: TextStyle(color: hd.soft, fontSize: 13, height: 1.45)),
          const SizedBox(height: 56),
        ],
      ),
    );
  }
}

const ButtonStyle _small = ButtonStyle(minimumSize: WidgetStatePropertyAll(Size(0, 46)));

class _MedicineCard extends StatelessWidget {
  const _MedicineCard({required this.item, required this.actions});

  final MedicinePlan item;
  final List<Widget> actions;

  @override
  Widget build(BuildContext context) {
    final hd = context.hd;

    return Padding(
      padding: const EdgeInsets.only(bottom: 12),
      child: HdCard(
        padding: const EdgeInsets.all(18),
        child: Column(
          children: [
            Row(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                const IconTile(Icons.medication_outlined),
                const SizedBox(width: 14),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(item.name, style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 17, height: 1.25)),
                      if (item.dosage != null) Text(item.dosage!, style: TextStyle(color: hd.soft)),
                      if (item.doctorName != null) Text(item.doctorName!, style: TextStyle(color: hd.soft, fontSize: 13)),
                      if (item.id != null)
                        Padding(
                          padding: const EdgeInsets.only(top: 6),
                          child: Text(item.times.join(', '), style: TextStyle(color: hd.blue, fontWeight: FontWeight.w700)),
                        ),
                      if (item.endsOn != null)
                        Text(context.t('care.until', {'date': formatDate(context, item.endsOn)}), style: TextStyle(color: hd.soft, fontSize: 13)),
                    ],
                  ),
                ),
              ],
            ),
            const SizedBox(height: 16),
            Row(children: actions),
          ],
        ),
      ),
    );
  }
}

class _Week extends StatelessWidget {
  const _Week(this.days);

  final List<DoseDay> days;

  @override
  Widget build(BuildContext context) {
    final hd = context.hd;

    return HdCard(
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(context.t('care.week'), style: const TextStyle(fontSize: 19, fontWeight: FontWeight.w700, letterSpacing: -0.5)),
          const SizedBox(height: 16),
          Row(
            children: [
              for (final day in days)
                Expanded(
                  child: Column(
                    children: [
                      Container(
                        width: 26,
                        height: 76,
                        alignment: Alignment.bottomCenter,
                        decoration: BoxDecoration(color: hd.tint, borderRadius: BorderRadius.circular(9)),
                        child: FractionallySizedBox(
                          heightFactor: day.total == 0 ? 0 : day.taken / day.total,
                          widthFactor: 1,
                          child: DecoratedBox(decoration: BoxDecoration(color: const Color(0xFF2B76F5), borderRadius: BorderRadius.circular(9))),
                        ),
                      ),
                      const SizedBox(height: 8),
                      Text(day.total == 0 ? '—' : '${day.taken}/${day.total}', style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 13)),
                      Text(formatWeekday(context, day.date), style: TextStyle(color: hd.soft, fontSize: 12)),
                    ],
                  ),
                ),
            ],
          ),
        ],
      ),
    );
  }
}

class MedicineForm extends ConsumerStatefulWidget {
  const MedicineForm({super.key, required this.plan});

  final MedicinePlan plan;

  @override
  ConsumerState<MedicineForm> createState() => _MedicineFormState();
}

class _MedicineFormState extends ConsumerState<MedicineForm> {
  static const int _maxTimes = 6;

  late final _name = TextEditingController(text: widget.plan.name);
  late final _dosage = TextEditingController(text: widget.plan.dosage ?? '');
  late List<String> _times = [...widget.plan.times]..sort();
  late DateTime _starts = widget.plan.startsOn ?? DateTime.now();
  late DateTime? _ends = widget.plan.endsOn;
  bool _busy = false;
  ApiException? _error;

  @override
  void dispose() {
    _name.dispose();
    _dosage.dispose();
    super.dispose();
  }

  Future<void> _pickTime([String? old]) async {
    final parts = (old ?? '12:00').split(':');
    final picked = await showTimePicker(context: context, initialTime: TimeOfDay(hour: int.parse(parts[0]), minute: int.parse(parts[1])));
    if (picked == null) return;
    final text = formatTime(DateTime(2000, 1, 1, picked.hour, picked.minute));
    setState(() => _times = {..._times.where((time) => time != old), text}.toList()..sort());
  }

  Future<void> _pickDate({required bool end}) async {
    final now = DateTime.now();
    final picked = await showDatePicker(
      context: context,
      initialDate: end ? (_ends ?? _starts) : _starts,
      firstDate: end ? _starts : DateTime(now.year - 1, now.month, now.day + 1),
      lastDate: DateTime(now.year + (end ? 5 : 1), now.month, now.day - 1),
    );
    if (picked == null) return;
    setState(() {
      if (end) {
        _ends = picked;
      } else {
        _starts = picked;
        if (_ends != null && _ends!.isBefore(picked)) _ends = null;
      }
    });
  }

  Future<void> _save() async {
    if (_name.text.trim().isEmpty || _times.isEmpty) return;

    setState(() {
      _busy = true;
      _error = null;
    });

    try {
      await ref.read(medicationsProvider.notifier).run((api) => api.saveMedicine(MedicinePlan(
            id: widget.plan.id,
            prescriptionItemId: widget.plan.prescriptionItemId,
            name: _name.text.trim(),
            dosage: _dosage.text.trim().isEmpty ? null : _dosage.text.trim(),
            times: _times,
            startsOn: _starts,
            endsOn: _ends,
          )));
      if (mounted) Navigator.of(context).pop(true);
    } on ApiException catch (e) {
      if (!mounted) return;
      setState(() {
        _busy = false;
        _error = e;
      });
    }
  }

  Widget _date(String label, String value, VoidCallback onTap, {VoidCallback? onClear}) => InkWell(
        borderRadius: BorderRadius.circular(16),
        onTap: onTap,
        child: InputDecorator(
          decoration: InputDecoration(
            labelText: label,
            suffixIcon: onClear == null ? null : IconButton(onPressed: onClear, icon: const Icon(Icons.close, size: 19)),
          ),
          child: Text(value),
        ),
      );

  @override
  Widget build(BuildContext context) {
    final fields = _error?.fieldErrors ?? const <String, List<String>>{};
    final others = [for (final entry in fields.entries) if (entry.key != 'name' && entry.key != 'dosage') ...entry.value];

    return SingleChildScrollView(
      padding: EdgeInsets.fromLTRB(20, 0, 20, 20 + MediaQuery.viewInsetsOf(context).bottom),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          Text(
            context.t(widget.plan.id == null ? 'care.add_medicine' : 'care.edit'),
            style: const TextStyle(fontSize: 23, fontWeight: FontWeight.w700, letterSpacing: -0.7),
          ),
          const SizedBox(height: 18),
          if (_error != null && fields.isEmpty) ErrorBanner(message: messageFor(context, _error!)),
          if (others.isNotEmpty) ErrorBanner(message: others.join('\n')),
          TextField(
            key: const Key('medicine_name'),
            controller: _name,
            textCapitalization: TextCapitalization.sentences,
            onChanged: (_) => setState(() {}),
            decoration: InputDecoration(labelText: context.t('care.medicine_name'), errorText: _error?.firstError('name')),
          ),
          const SizedBox(height: 14),
          TextField(
            key: const Key('medicine_dosage'),
            controller: _dosage,
            decoration: InputDecoration(labelText: context.t('care.dosage'), errorText: _error?.firstError('dosage')),
          ),
          const SizedBox(height: 18),
          Text(context.t('care.times'), style: const TextStyle(fontWeight: FontWeight.w700)),
          const SizedBox(height: 10),
          Wrap(
            spacing: 8,
            runSpacing: 8,
            children: [
              for (final time in _times)
                InputChip(
                  label: Text(time, style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 16)),
                  onPressed: () => _pickTime(time),
                  onDeleted: _times.length < 2 ? null : () => setState(() => _times = [..._times]..remove(time)),
                ),
              if (_times.length < _maxTimes)
                ActionChip(
                  avatar: Icon(Icons.add, color: context.hd.blue, size: 19),
                  label: Text(context.t('care.add_time'), style: TextStyle(color: context.hd.blue, fontWeight: FontWeight.w700)),
                  onPressed: _pickTime,
                ),
            ],
          ),
          const SizedBox(height: 18),
          _date(context.t('care.starts_on'), formatDate(context, _starts), () => _pickDate(end: false)),
          const SizedBox(height: 14),
          _date(
            context.t('care.ends_on'),
            formatDate(context, _ends),
            () => _pickDate(end: true),
            onClear: _ends == null ? null : () => setState(() => _ends = null),
          ),
          const SizedBox(height: 6),
          Text(context.t('care.ends_hint'), style: TextStyle(color: context.hd.soft, fontSize: 13)),
          const SizedBox(height: 20),
          BusyButton(key: const Key('save_medicine'), busy: _busy, onPressed: _name.text.trim().isEmpty ? null : _save, label: context.t('care.save')),
        ],
      ),
    );
  }
}
