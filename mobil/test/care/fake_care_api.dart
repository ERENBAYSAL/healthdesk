import 'package:healthdesk_mobile/features/care/care.dart';
import 'package:healthdesk_mobile/features/care/care_api.dart';

/// Bellekte çalışan sahte sunucu; yapılan istekleri `calls` listesinde tutar.
class FakeCareApi implements CareApi {
  FakeCareApi({this.track = const Tracking(), this.meds = const Medications(), this.family = const [], this.share = const Sharing(byDefault: true, doctors: []), this.categories = const [], this.outcome});

  Tracking track;
  Medications meds;
  List<Child> family;
  Sharing share;
  List<TriageCategory> categories;
  TriageOutcome? outcome;
  final List<String> calls = [];

  @override
  Future<Tracking> tracking() async => track;

  @override
  Future<Measurement> addMeasurement({required MeasureType type, required double value, double? value2, String? context, required DateTime at}) async {
    calls.add('add ${type.name} $value/$value2 $context');
    final item = Measurement(id: 9, type: type, value: value, value2: value2, label: '$value/$value2', at: at, warning: value >= 180 ? 'Çok yüksek, 112' : null);
    track = Tracking(measurements: [item, ...track.measurements]);
    return item;
  }

  @override
  Future<void> deleteMeasurement(int id) async => calls.add('delete $id');

  @override
  Future<Medications> medications() async => meds;

  @override
  Future<Medications> saveMedicine(MedicinePlan plan) async {
    calls.add('save ${plan.id} ${plan.name} ${plan.times} ${plan.prescriptionItemId}');
    return meds;
  }

  @override
  Future<Medications> finishMedicine(int id) async {
    calls.add('finish $id');
    return meds = const Medications();
  }

  @override
  Future<Medications> markDose(int planId, String time, {required bool taken}) async {
    calls.add('dose $planId $time $taken');
    return meds = Medications(
      today: [
        for (final dose in meds.today)
          dose.planId == planId && dose.time == time ? Dose(planId: planId, name: dose.name, time: time, taken: taken, late: false) : dose,
      ],
      plans: meds.plans,
    );
  }

  @override
  Future<List<Child>> children() async => family;

  @override
  Future<List<Child>> addChild({required String name, required String tcNo, required DateTime birthDate, String? gender, required bool confirmed}) async {
    calls.add('child $name $tcNo $confirmed');
    return family;
  }

  @override
  Future<List<Child>> removeChild(int id) async => family;

  @override
  Future<Sharing> sharing() async => share;

  @override
  Future<Sharing> shareByDefault(bool allowed) async {
    calls.add('default $allowed');
    return share = Sharing(byDefault: allowed, doctors: share.doctors);
  }

  @override
  Future<Sharing> shareWith(int doctorId, bool allowed) async {
    calls.add('share $doctorId $allowed');
    return share = Sharing(
      byDefault: share.byDefault,
      doctors: [for (final doctor in share.doctors) SharedDoctor(id: doctor.id, name: doctor.name, specialty: doctor.specialty, allowed: doctor.id == doctorId ? allowed : doctor.allowed)],
    );
  }

  @override
  Future<List<TriageCategory>> triageCategories() async => categories;

  @override
  Future<TriageOutcome> triage({required String category, required Map<String, bool> answers, required String duration, required String severity}) async {
    calls.add('triage $category $answers $duration $severity');
    return outcome!;
  }
}
