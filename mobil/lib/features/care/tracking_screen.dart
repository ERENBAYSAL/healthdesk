import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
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
import 'line_chart.dart';

const _lineColors = [Color(0xFF2B76F5), Color(0xFFE0651A)];

class TrackingScreen extends ConsumerStatefulWidget {
  const TrackingScreen({super.key});

  @override
  ConsumerState<TrackingScreen> createState() => _TrackingScreenState();
}

class _TrackingScreenState extends ConsumerState<TrackingScreen> {
  /// null: tahliller
  MeasureType? _type = MeasureType.pressure;

  Future<void> _add() async {
    final saved = await showModalBottomSheet<Measurement>(
      context: context,
      isScrollControlled: true,
      showDragHandle: true,
      builder: (_) => MeasurementForm(type: _type ?? MeasureType.pressure),
    );

    if (saved == null || !mounted) return;
    ref.invalidate(trackingProvider);

    if (saved.warning != null) {
      await showDialog<void>(
        context: context,
        builder: (dialogContext) => AlertDialog(
          icon: Icon(Icons.warning_amber_rounded, color: context.hd.red, size: 40),
          title: Text(saved.label),
          content: Text(saved.warning!, key: const Key('care_warning')),
          actions: [TextButton(onPressed: () => Navigator.of(dialogContext).pop(), child: Text(dialogContext.t('waitlist.dismiss')))],
        ),
      );
    } else {
      showMessage(context, context.t('care.measurement_saved'));
    }
  }

  Future<void> _delete(Measurement item) async {
    final yes = await confirmDialog(context, title: context.t('care.delete_measurement'), body: '${item.label}, ${formatDateTime(context, item.at)}', yes: context.t('care.delete'));
    if (!yes || !mounted) return;

    try {
      await ref.read(careApiProvider).deleteMeasurement(item.id);
      ref.invalidate(trackingProvider);
    } on ApiException catch (e) {
      if (mounted) showMessage(context, messageFor(context, e));
    }
  }

  @override
  Widget build(BuildContext context) {
    final tracking = ref.watch(trackingProvider);

    return Scaffold(
      appBar: AppBar(title: Text(context.t('care.tracking_title'))),
      floatingActionButton: _type == null
          ? null
          : FloatingActionButton.extended(
              key: const Key('add_measurement'),
              backgroundColor: hdPrimary,
              foregroundColor: Colors.white,
              onPressed: _add,
              icon: const Icon(Icons.add),
              label: Text(context.t('care.add_measurement'), style: const TextStyle(fontWeight: FontWeight.w700)),
            ),
      body: AsyncPage<Tracking>(
        value: tracking,
        onRefresh: () => ref.refresh(trackingProvider.future),
        builder: (data) => [
          const ActingBanner(),
          SingleChildScrollView(
            scrollDirection: Axis.horizontal,
            clipBehavior: Clip.none,
            child: Row(
              children: [
                for (final type in [...MeasureType.values, null])
                  Padding(
                    padding: const EdgeInsetsDirectional.only(end: 8),
                    child: ChoiceChip(
                      key: Key('type_${type?.name ?? 'labs'}'),
                      padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 11),
                      label: Text(context.t('care.type_${type?.name ?? 'labs'}')),
                      labelStyle: TextStyle(fontFamily: 'Onest', fontWeight: FontWeight.w700, color: _type == type ? Colors.white : context.hd.ink),
                      selected: _type == type,
                      onSelected: (_) => setState(() => _type = type),
                    ),
                  ),
              ],
            ),
          ),
          const SizedBox(height: 16),
          if (_type == null) ..._labs(data) else ..._values(data, _type!),
          const SizedBox(height: 18),
          Text(context.t('care.tracking_note'), style: TextStyle(color: context.hd.soft, fontSize: 13, height: 1.45)),
          const SizedBox(height: 56),
        ],
      ),
    );
  }

  List<Widget> _values(Tracking data, MeasureType type) {
    final rows = data.of(type);

    if (rows.isEmpty) {
      return [HdCard(child: EmptyState(icon: Icons.monitor_heart_outlined, text: context.t('care.no_measurements')))];
    }

    final points = rows.take(30).toList().reversed.toList();
    final pressure = type == MeasureType.pressure;

    return [
      HdCard(
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(context.t('care.latest'), style: TextStyle(color: context.hd.soft)),
            Text(rows.first.label, style: const TextStyle(fontSize: 34, fontWeight: FontWeight.w700, letterSpacing: -1.4, height: 1.25)),
            const SizedBox(height: 14),
            if (points.length < 2)
              Text(context.t('care.one_more'), style: TextStyle(color: context.hd.soft))
            else ...[
              HdLineChart(
                lines: [
                  [for (final row in points) TrendPoint(row.at, row.value)],
                  if (pressure) [for (final row in points) TrendPoint(row.at, row.value2 ?? 0)],
                ],
                colors: _lineColors,
              ),
              if (pressure) ...[
                const SizedBox(height: 12),
                Wrap(
                  spacing: 18,
                  runSpacing: 6,
                  children: [
                    for (final (i, key) in ['care.systolic', 'care.diastolic'].indexed)
                      Row(
                        mainAxisSize: MainAxisSize.min,
                        children: [
                          Container(width: 10, height: 10, decoration: BoxDecoration(color: _lineColors[i], shape: BoxShape.circle)),
                          const SizedBox(width: 7),
                          Text(context.t(key), style: const TextStyle(fontSize: 13)),
                        ],
                      ),
                  ],
                ),
              ],
            ],
            if (pressure && data.pressureReference != null) ...[
              const SizedBox(height: 10),
              Text(context.t('care.reference', {'range': data.pressureReference}), style: TextStyle(color: context.hd.soft, fontSize: 13)),
            ],
          ],
        ),
      ),
      SectionTitle(context.t('care.history')),
      HdCard(
        padding: const EdgeInsetsDirectional.fromSTEB(20, 6, 8, 6),
        child: Column(
          children: [
            for (final (index, row) in rows.indexed) ...[
              if (index > 0) const Divider(),
              Row(
                children: [
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(formatDateTime(context, row.at), style: TextStyle(color: context.hd.soft, fontSize: 14)),
                        if (row.context != null) Text(context.t('care.${row.context}'), style: TextStyle(color: context.hd.soft, fontSize: 13)),
                      ],
                    ),
                  ),
                  Text(row.label, style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 16)),
                  IconButton(
                    tooltip: context.t('care.delete'),
                    onPressed: () => _delete(row),
                    icon: Icon(Icons.delete_outline, color: context.hd.soft, size: 21),
                  ),
                ],
              ),
            ],
          ],
        ),
      ),
    ];
  }

  List<Widget> _labs(Tracking data) => [
        if (data.trends.isEmpty) HdCard(child: EmptyState(icon: Icons.science_outlined, text: context.t('care.no_trends'))),
        for (final trend in data.trends)
          Padding(
            padding: const EdgeInsets.only(bottom: 14),
            child: HdCard(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(trend.name, style: const TextStyle(fontSize: 19, fontWeight: FontWeight.w700, letterSpacing: -0.5)),
                  if (trend.range.isNotEmpty)
                    Text(context.t('care.reference', {'range': '${trend.range} ${trend.unit}'}), style: TextStyle(color: context.hd.soft, fontSize: 13)),
                  const SizedBox(height: 14),
                  HdLineChart(lines: [trend.points], colors: _lineColors, low: trend.low, high: trend.high, unit: trend.unit, height: 160),
                ],
              ),
            ),
          ),
      ];
}

/// Yeni ölçüm; kaydedilince kaydı geri döndürür.
class MeasurementForm extends ConsumerStatefulWidget {
  const MeasurementForm({super.key, required this.type});

  final MeasureType type;

  @override
  ConsumerState<MeasurementForm> createState() => _MeasurementFormState();
}

class _MeasurementFormState extends ConsumerState<MeasurementForm> {
  final _value = TextEditingController();
  final _value2 = TextEditingController();
  String _context = 'fasting';
  DateTime _at = DateTime.now();
  bool _busy = false;
  ApiException? _error;

  @override
  void dispose() {
    _value.dispose();
    _value2.dispose();
    super.dispose();
  }

  static double? _number(TextEditingController controller) => double.tryParse(controller.text.trim().replaceAll(',', '.'));

  Future<void> _pickTime() async {
    final now = DateTime.now();
    final day = await showDatePicker(context: context, initialDate: _at, firstDate: DateTime(now.year - 5, now.month, now.day + 1), lastDate: now);
    if (day == null || !mounted) return;
    final time = await showTimePicker(context: context, initialTime: TimeOfDay.fromDateTime(_at));
    if (time == null || !mounted) return;
    final picked = DateTime(day.year, day.month, day.day, time.hour, time.minute);
    setState(() => _at = picked.isAfter(DateTime.now()) ? DateTime.now() : picked);
  }

  Future<void> _save() async {
    final value = _number(_value);
    final value2 = _number(_value2);
    if (value == null || (widget.type == MeasureType.pressure && value2 == null)) return;

    setState(() {
      _busy = true;
      _error = null;
    });

    try {
      final saved = await ref.read(careApiProvider).addMeasurement(
            type: widget.type,
            value: value,
            value2: widget.type == MeasureType.pressure ? value2 : null,
            context: widget.type == MeasureType.glucose ? _context : null,
            at: _at,
          );
      if (mounted) Navigator.of(context).pop(saved);
    } on ApiException catch (e) {
      if (!mounted) return;
      setState(() {
        _busy = false;
        _error = e;
      });
    }
  }

  Widget _field(String key, TextEditingController controller, String label, String field, {bool autofocus = false}) => TextField(
        key: Key(key),
        controller: controller,
        autofocus: autofocus,
        keyboardType: const TextInputType.numberWithOptions(decimal: true),
        inputFormatters: [FilteringTextInputFormatter.allow(RegExp(r'[0-9.,]')), LengthLimitingTextInputFormatter(5)],
        style: const TextStyle(fontSize: 22, fontWeight: FontWeight.w700),
        decoration: InputDecoration(labelText: label, errorText: _error?.firstError(field)),
      );

  @override
  Widget build(BuildContext context) {
    final pressure = widget.type == MeasureType.pressure;
    final unit = switch (widget.type) {
      MeasureType.pressure => 'mmHg',
      MeasureType.glucose => 'mg/dL',
      MeasureType.weight => 'kg',
    };

    return SafeArea(
      child: SingleChildScrollView(
        padding: EdgeInsets.fromLTRB(20, 0, 20, 20 + MediaQuery.viewInsetsOf(context).bottom),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            Text(context.t('care.type_${widget.type.name}'), style: const TextStyle(fontSize: 23, fontWeight: FontWeight.w700, letterSpacing: -0.7)),
            const SizedBox(height: 18),
            if (_error != null && _error!.fieldErrors.isEmpty) ErrorBanner(message: messageFor(context, _error!)),
            Row(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Expanded(child: _field('value', _value, pressure ? context.t('care.systolic') : '${context.t('care.value')} ($unit)', 'value', autofocus: true)),
                if (pressure) ...[
                  const SizedBox(width: 12),
                  Expanded(child: _field('value2', _value2, context.t('care.diastolic'), 'value2')),
                ],
              ],
            ),
            if (widget.type == MeasureType.glucose) ...[
              const SizedBox(height: 14),
              HdSegments(
                labels: [context.t('care.fasting'), context.t('care.after_meal')],
                selected: _context == 'fasting' ? 0 : 1,
                onSelected: (index) => setState(() => _context = index == 0 ? 'fasting' : 'after_meal'),
              ),
            ],
            const SizedBox(height: 14),
            OutlinedButton.icon(
              onPressed: _pickTime,
              icon: const Icon(Icons.schedule),
              label: Text(formatDateTime(context, _at)),
            ),
            if (_error?.firstError('measured_at') case final message?) ...[const SizedBox(height: 8), ErrorBanner(message: message)],
            const SizedBox(height: 16),
            BusyButton(key: const Key('save_measurement'), busy: _busy, onPressed: _save, label: context.t('care.save')),
          ],
        ),
      ),
    );
  }
}
