// Hastanın kendi takibi: ölçümler, ilaçlar, çocuklar, veri izni ve hızlı değerlendirme.

double? _num(dynamic value) => value is num ? value.toDouble() : double.tryParse('$value');

String? _str(dynamic value) => value == null || '$value'.trim().isEmpty ? null : '$value';

List<T> _list<T>(dynamic raw, T Function(Map<String, dynamic>) parse) =>
    raw is List ? raw.whereType<Map>().map((item) => parse(Map<String, dynamic>.from(item))).toList() : <T>[];

enum MeasureType { pressure, glucose, weight }

class Measurement {
  const Measurement({required this.id, required this.type, required this.value, this.value2, this.context, required this.label, required this.at, this.warning});

  final int id;
  final MeasureType type;
  final double value;
  final double? value2;
  final String? context;

  /// Birimiyle birlikte hazır yazı: 120/80 mmHg
  final String label;
  final DateTime at;

  /// Yalnızca yeni eklenen ve dikkat gerektiren değerde dolu gelir.
  final String? warning;

  factory Measurement.fromJson(Map<String, dynamic> json) => Measurement(
        id: (json['id'] as num).toInt(),
        type: MeasureType.values.byName('${json['type']}'),
        value: _num(json['value']) ?? 0,
        value2: _num(json['value2']),
        context: _str(json['context']),
        label: '${json['label'] ?? ''}',
        at: DateTime.parse('${json['measured_at']}').toLocal(),
        warning: _str(json['warning']),
      );
}

class TrendPoint {
  const TrendPoint(this.at, this.value);

  final DateTime at;
  final double value;
}

class LabTrend {
  const LabTrend({required this.name, required this.unit, required this.range, this.low, this.high, required this.points});

  final String name;
  final String unit;
  final String range;
  final double? low;
  final double? high;
  final List<TrendPoint> points;

  factory LabTrend.fromJson(Map<String, dynamic> json) => LabTrend(
        name: '${json['name'] ?? ''}',
        unit: '${json['unit'] ?? ''}',
        range: '${json['range'] ?? ''}',
        low: _num(json['low']),
        high: _num(json['high']),
        points: _list(json['points'], (point) => TrendPoint(DateTime.parse('${point['at']}').toLocal(), _num(point['value']) ?? 0)),
      );
}

class Tracking {
  const Tracking({this.measurements = const [], this.pressureReference, this.trends = const []});

  /// En yeni önce.
  final List<Measurement> measurements;
  final String? pressureReference;
  final List<LabTrend> trends;

  List<Measurement> of(MeasureType type) => measurements.where((item) => item.type == type).toList();

  factory Tracking.fromJson(Map<String, dynamic> json) => Tracking(
        measurements: _list(json['measurements'], Measurement.fromJson),
        pressureReference: _str(json['pressure_reference']),
        trends: _list(json['lab_trends'], LabTrend.fromJson),
      );
}

class Dose {
  const Dose({required this.planId, required this.name, this.dosage, required this.time, required this.taken, required this.late});

  final int planId;
  final String name;
  final String? dosage;
  final String time;
  final bool taken;
  final bool late;

  factory Dose.fromJson(Map<String, dynamic> json) => Dose(
        planId: (json['plan_id'] as num).toInt(),
        name: '${json['name'] ?? ''}',
        dosage: _str(json['dosage']),
        time: '${json['time'] ?? ''}',
        taken: json['taken'] == true,
        late: json['late'] == true,
      );
}

class DoseDay {
  const DoseDay({required this.date, required this.taken, required this.total});

  final DateTime date;
  final int taken;
  final int total;

  factory DoseDay.fromJson(Map<String, dynamic> json) => DoseDay(
        date: DateTime.parse('${json['date']}'),
        taken: (json['taken'] as num).toInt(),
        total: (json['total'] as num).toInt(),
      );
}

/// Kayıtlı ilaç; `id` null ise reçeteden gelen ve henüz saati ayarlanmamış öneridir.
class MedicinePlan {
  const MedicinePlan({this.id, this.prescriptionItemId, required this.name, this.dosage, this.times = const [], this.startsOn, this.endsOn, this.doctorName});

  final int? id;
  final int? prescriptionItemId;
  final String name;
  final String? dosage;
  final List<String> times;
  final DateTime? startsOn;
  final DateTime? endsOn;
  final String? doctorName;

  factory MedicinePlan.fromJson(Map<String, dynamic> json) => MedicinePlan(
        id: (json['id'] as num?)?.toInt(),
        prescriptionItemId: (json['prescription_item_id'] as num?)?.toInt(),
        name: '${json['name'] ?? ''}',
        dosage: _str(json['dosage']),
        times: json['times'] is List ? [for (final time in json['times'] as List) '$time'] : const [],
        startsOn: DateTime.tryParse('${json['starts_on']}'),
        endsOn: DateTime.tryParse('${json['ends_on']}'),
        doctorName: _str(json['doctor_name']),
      );
}

class Medications {
  const Medications({this.today = const [], this.week = const [], this.plans = const [], this.suggestions = const []});

  final List<Dose> today;
  final List<DoseDay> week;
  final List<MedicinePlan> plans;
  final List<MedicinePlan> suggestions;

  factory Medications.fromJson(Map<String, dynamic> json) => Medications(
        today: _list(json['today'], Dose.fromJson),
        week: _list(json['week'], DoseDay.fromJson),
        plans: _list(json['plans'], MedicinePlan.fromJson),
        suggestions: _list(json['suggestions'], MedicinePlan.fromJson),
      );
}

class Child {
  const Child({required this.id, required this.name, required this.birthDate, required this.isMinor});

  final int id;
  final String name;
  final DateTime? birthDate;

  /// 18 yaşını dolduran çocuk adına artık işlem yapılamaz.
  final bool isMinor;

  factory Child.fromJson(Map<String, dynamic> json) => Child(
        id: (json['id'] as num).toInt(),
        name: '${json['name'] ?? ''}',
        birthDate: DateTime.tryParse('${json['birth_date']}'),
        isMinor: json['is_minor'] == true,
      );

  static List<Child> listFrom(dynamic raw) => _list(raw, Child.fromJson);
}

class SharedDoctor {
  const SharedDoctor({required this.id, required this.name, required this.specialty, this.photoUrl, required this.allowed});

  final int id;
  final String name;
  final String specialty;
  final String? photoUrl;
  final bool allowed;

  factory SharedDoctor.fromJson(Map<String, dynamic> json) => SharedDoctor(
        id: (json['id'] as num).toInt(),
        name: '${json['name'] ?? ''}',
        specialty: '${json['specialty_label'] ?? ''}',
        photoUrl: _str(json['photo_url']),
        allowed: json['allowed'] == true,
      );
}

class Sharing {
  const Sharing({required this.byDefault, required this.doctors});

  final bool byDefault;
  final List<SharedDoctor> doctors;

  factory Sharing.fromJson(Map<String, dynamic> json) => Sharing(
        byDefault: json['share_by_default'] == true,
        doctors: _list(json['doctors'], SharedDoctor.fromJson),
      );
}

class TriageCategory {
  const TriageCategory({required this.key, required this.label, required this.questions});

  final String key;
  final String label;

  /// soru anahtarı => soru
  final Map<String, String> questions;

  static List<TriageCategory> listFrom(dynamic raw) => _list(
        raw,
        (json) => TriageCategory(
          key: '${json['key']}',
          label: '${json['label'] ?? ''}',
          questions: {
            for (final question in (json['questions'] as List? ?? const []).whereType<Map>()) '${question['key']}': '${question['text']}',
          },
        ),
      );
}

class TriageOutcome {
  const TriageOutcome({required this.urgency, required this.level, required this.recommendation, required this.specialty, required this.specialtyLabel, required this.steps});

  /// low, moderate ya da critical
  final String urgency;
  final String level;
  final String recommendation;
  final String specialty;
  final String specialtyLabel;
  final List<String> steps;

  factory TriageOutcome.fromJson(Map<String, dynamic> json) => TriageOutcome(
        urgency: '${json['urgency']}',
        level: '${json['level_label'] ?? ''}',
        recommendation: '${json['recommendation'] ?? ''}',
        specialty: '${json['specialty'] ?? ''}',
        specialtyLabel: '${json['specialty_label'] ?? ''}',
        steps: [for (final step in (json['steps'] as List? ?? const [])) '$step'],
      );
}
