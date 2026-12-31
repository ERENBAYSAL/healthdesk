import 'dart:math' as math;

import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../core/l10n.dart';
import '../../core/theme.dart';
import '../../widgets/ui.dart';
import '../profile/health_profile_providers.dart';

/// Web'deki HealthCalculator ile aynı formüller (yetişkinler için).
class HealthCalculator {
  const HealthCalculator({required this.male, required this.age, required this.cm, required this.kg, required this.activity});

  static const Map<String, double> activities = {'sedentary': 1.2, 'light': 1.375, 'moderate': 1.55, 'active': 1.725, 'very_active': 1.9};

  final bool male;
  final int age;
  final double cm;
  final double kg;
  final String activity;

  static double _round1(double value) => (value * 10).round() / 10;

  double get bmi => _round1(kg / math.pow(cm / 100, 2));

  String get category => switch (bmi) {
        < 18.5 => 'underweight',
        < 25 => 'normal',
        < 30 => 'overweight',
        < 35 => 'obese_1',
        < 40 => 'obese_2',
        _ => 'obese_3',
      };

  (double, double) get healthyRange => (_round1(18.5 * math.pow(cm / 100, 2)), _round1(24.9 * math.pow(cm / 100, 2)));
  int get bmr => (10 * kg + 6.25 * cm - 5 * age + (male ? 5 : -161)).round();
  int get calories => (bmr * activities[activity]!).round();
  double get ideal => _round1((male ? 50 : 45.5) + 2.3 * math.max(0, cm / 2.54 - 60));
  (int, int) get pulse => (((220 - age) * 0.5).round(), ((220 - age) * 0.7).round());
  double get water => male ? 2.5 : 2;
}

class CalculatorScreen extends ConsumerStatefulWidget {
  const CalculatorScreen({super.key});

  @override
  ConsumerState<CalculatorScreen> createState() => _CalculatorScreenState();
}

class _CalculatorScreenState extends ConsumerState<CalculatorScreen> {
  bool _filled = false;
  bool _male = false;
  double _age = 35;
  double _cm = 170;
  double _kg = 70;
  String _activity = 'light';

  /// Profildeki değerler bir kez doldurulur; sonrası hastanın kaydırdığı gibidir.
  void _fill() {
    final profile = ref.watch(healthProfileProvider).valueOrNull;
    if (_filled || profile == null) return;
    _filled = true;
    final birth = DateTime.tryParse(profile.birthDate ?? '');
    final now = DateTime.now();

    _male = profile.gender == 'male';
    if (birth != null) {
      final hadBirthday = now.month > birth.month || (now.month == birth.month && now.day >= birth.day);
      _age = (now.year - birth.year - (hadBirthday ? 0 : 1)).clamp(1, 100).toDouble();
    }
    if (profile.heightCm != null) _cm = profile.heightCm!.clamp(100, 220).toDouble();
    if (profile.weightKg != null) _kg = profile.weightKg!.clamp(20, 200).toDouble();
  }

  Widget _slider(String label, double value, double min, double max, ValueChanged<double> onChanged) => Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Expanded(child: Text(label, style: TextStyle(color: context.hd.soft))),
              Text('${value.round()}', style: const TextStyle(fontSize: 21, fontWeight: FontWeight.w700, letterSpacing: -0.5)),
            ],
          ),
          Slider(
            value: value,
            min: min,
            max: max,
            divisions: (max - min).round(),
            label: '${value.round()}',
            padding: const EdgeInsets.symmetric(vertical: 14, horizontal: 4),
            onChanged: (next) => setState(() => onChanged(next.roundToDouble())),
          ),
        ],
      );

  Widget _result(IconData icon, String title, String value, String note) => Padding(
        padding: const EdgeInsets.only(bottom: 12),
        child: HdCard(
          padding: const EdgeInsets.all(18),
          child: Row(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              IconTile(icon),
              const SizedBox(width: 14),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(title, style: TextStyle(color: context.hd.soft)),
                    Text(value, style: const TextStyle(fontSize: 24, fontWeight: FontWeight.w700, letterSpacing: -0.8, height: 1.3)),
                    if (note.isNotEmpty) Text(note, style: TextStyle(color: context.hd.soft, fontSize: 13.5, height: 1.4)),
                  ],
                ),
              ),
            ],
          ),
        ),
      );

  @override
  Widget build(BuildContext context) {
    _fill();
    final result = HealthCalculator(male: _male, age: _age.round(), cm: _cm, kg: _kg, activity: _activity);
    final (low, high) = result.healthyRange;
    final (slow, fast) = result.pulse;

    return Scaffold(
      appBar: AppBar(title: Text(context.t('health.title'))),
      body: ListView(
        padding: const EdgeInsets.fromLTRB(20, 8, 20, 36),
        children: [
          HdCard(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                HdSegments(
                  labels: [context.t('health.female'), context.t('health.male')],
                  selected: _male ? 1 : 0,
                  onSelected: (index) => setState(() => _male = index == 1),
                ),
                const SizedBox(height: 18),
                _slider(context.t('health.age'), _age, 1, 100, (value) => _age = value),
                _slider(context.t('health.height'), _cm, 100, 220, (value) => _cm = value),
                _slider(context.t('health.weight'), _kg, 20, 200, (value) => _kg = value),
                const SizedBox(height: 6),
                DropdownButtonFormField<String>(
                  initialValue: _activity,
                  isExpanded: true,
                  decoration: InputDecoration(labelText: context.t('health.activity')),
                  items: [
                    for (final key in HealthCalculator.activities.keys)
                      DropdownMenuItem(value: key, child: Text(context.t('health.activity_$key'), overflow: TextOverflow.ellipsis)),
                  ],
                  onChanged: (value) => setState(() => _activity = value ?? _activity),
                ),
              ],
            ),
          ),
          const SizedBox(height: 14),
          if (_age < 18)
            HdCard(child: Text(context.t('health.under18'), style: const TextStyle(height: 1.5)))
          else ...[
            HdHero(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(context.t('health.bmi_title'), style: const TextStyle(color: Color(0xFFDCEBFF))),
                  Text('${result.bmi}', key: const Key('bmi'), style: const TextStyle(fontSize: 54, fontWeight: FontWeight.w700, letterSpacing: -2.5, height: 1.15)),
                  Text(context.t('health.bmi_${result.category}'), style: const TextStyle(fontSize: 20, fontWeight: FontWeight.w700)),
                  const SizedBox(height: 10),
                  Text(context.t('health.healthy_range', {'min': low, 'max': high}), style: const TextStyle(height: 1.4)),
                ],
              ),
            ),
            const SizedBox(height: 14),
            _result(Icons.local_fire_department_outlined, context.t('health.calories_title'), '${result.calories} kcal', context.t('health.calories_result', {'kcal': result.calories, 'bmr': result.bmr})),
            _result(Icons.balance_outlined, context.t('health.ideal_title'), '${result.ideal} kg', context.t('health.ideal_result', {'kg': result.ideal})),
            _result(Icons.favorite_outline, context.t('care.pulse_title'), '$slow-$fast', context.t('care.pulse_result')),
            _result(Icons.water_drop_outlined, context.t('care.water_title'), '${result.water} L', context.t('care.water_result')),
          ],
          const SizedBox(height: 6),
          Text(context.t('health.disclaimer'), style: TextStyle(color: context.hd.soft, fontSize: 13, height: 1.45)),
        ],
      ),
    );
  }
}
