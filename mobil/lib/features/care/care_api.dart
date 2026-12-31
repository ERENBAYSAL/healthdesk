import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../core/api_client.dart';
import '../../core/format.dart';
import '../../core/providers.dart';
import 'care.dart';

abstract class CareApi {
  Future<Tracking> tracking();
  Future<Measurement> addMeasurement({required MeasureType type, required double value, double? value2, String? context, required DateTime at});
  Future<void> deleteMeasurement(int id);

  Future<Medications> medications();

  /// İlacı ekler; `plan.id` doluysa günceller.
  Future<Medications> saveMedicine(MedicinePlan plan);
  Future<Medications> finishMedicine(int id);
  Future<Medications> markDose(int planId, String time, {required bool taken});

  Future<List<Child>> children();
  Future<List<Child>> addChild({required String name, required String tcNo, required DateTime birthDate, String? gender, required bool confirmed});
  Future<List<Child>> removeChild(int id);

  Future<Sharing> sharing();
  Future<Sharing> shareByDefault(bool allowed);
  Future<Sharing> shareWith(int doctorId, bool allowed);

  Future<List<TriageCategory>> triageCategories();
  Future<TriageOutcome> triage({required String category, required Map<String, bool> answers, required String duration, required String severity});
}

class HttpCareApi implements CareApi {
  HttpCareApi(this._client);

  final ApiClient _client;

  static Map<String, dynamic> _map(dynamic data) => data is Map ? Map<String, dynamic>.from(data) : <String, dynamic>{};

  @override
  Future<Tracking> tracking() async => Tracking.fromJson(_map(await _client.get('/tracking')));

  @override
  Future<Measurement> addMeasurement({required MeasureType type, required double value, double? value2, String? context, required DateTime at}) async =>
      Measurement.fromJson(_map(await _client.post('/tracking', data: {
        'type': type.name,
        'value': value,
        'value2': value2,
        'context': context,
        'measured_at': at.toUtc().toIso8601String(),
      })));

  @override
  Future<void> deleteMeasurement(int id) => _client.delete('/tracking/$id');

  @override
  Future<Medications> medications() async => Medications.fromJson(_map(await _client.get('/medications')));

  @override
  Future<Medications> saveMedicine(MedicinePlan plan) async {
    final data = {
      'name': plan.name,
      'dosage': plan.dosage,
      'times': plan.times,
      'starts_on': isoDate(plan.startsOn ?? DateTime.now()),
      'ends_on': plan.endsOn == null ? null : isoDate(plan.endsOn!),
      if (plan.prescriptionItemId != null) 'prescription_item_id': plan.prescriptionItemId,
    };

    return Medications.fromJson(_map(
      plan.id == null ? await _client.post('/medications', data: data) : await _client.patch('/medications/${plan.id}', data: data),
    ));
  }

  @override
  Future<Medications> finishMedicine(int id) async => Medications.fromJson(_map(await _client.patch('/medications/$id/finish')));

  @override
  Future<Medications> markDose(int planId, String time, {required bool taken}) async =>
      Medications.fromJson(_map(await _client.patch('/medications/$planId/take', data: {'time': time, 'taken': taken})));

  @override
  Future<List<Child>> children() async => Child.listFrom(await _client.get('/family'));

  @override
  Future<List<Child>> addChild({required String name, required String tcNo, required DateTime birthDate, String? gender, required bool confirmed}) async =>
      Child.listFrom(await _client.post('/family', data: {
        'name': name,
        'tc_no': tcNo,
        'birth_date': isoDate(birthDate),
        'gender': gender,
        'guardian_confirm': confirmed,
      }));

  @override
  Future<List<Child>> removeChild(int id) async => Child.listFrom(await _client.delete('/family/$id'));

  @override
  Future<Sharing> sharing() async => Sharing.fromJson(_map(await _client.get('/sharing')));

  @override
  Future<Sharing> shareByDefault(bool allowed) async => Sharing.fromJson(_map(await _client.patch('/sharing', data: {'allowed': allowed})));

  @override
  Future<Sharing> shareWith(int doctorId, bool allowed) async =>
      Sharing.fromJson(_map(await _client.patch('/sharing/$doctorId', data: {'allowed': allowed})));

  @override
  Future<List<TriageCategory>> triageCategories() async => TriageCategory.listFrom(await _client.get('/triage'));

  @override
  Future<TriageOutcome> triage({required String category, required Map<String, bool> answers, required String duration, required String severity}) async =>
      TriageOutcome.fromJson(_map(await _client.post('/triage', data: {
        'category': category,
        'answers': answers.map((key, yes) => MapEntry(key, yes ? 'yes' : 'no')),
        'duration': duration,
        'severity': severity,
      })));
}

final careApiProvider = Provider<CareApi>((ref) => HttpCareApi(ref.watch(apiClientProvider)));

final trackingProvider = FutureProvider.autoDispose<Tracking>((ref) {
  ref.watch(identityProvider);
  return ref.watch(careApiProvider).tracking();
});

/// Her işlemde sunucu ilaç ekranının son halini döner; liste onunla değiştirilir.
class MedicationsController extends AutoDisposeAsyncNotifier<Medications> {
  @override
  Future<Medications> build() {
    ref.watch(identityProvider);
    return ref.watch(careApiProvider).medications();
  }

  Future<void> run(Future<Medications> Function(CareApi api) action) async {
    state = AsyncData(await action(ref.read(careApiProvider)));
  }
}

final medicationsProvider = AsyncNotifierProvider.autoDispose<MedicationsController, Medications>(MedicationsController.new);

/// Çocuk listesi hesabın sahibine aittir; işlem yapılan kişi değişse de aynı kalır.
final childrenProvider = FutureProvider.autoDispose<List<Child>>((ref) {
  ref.watch(sessionProvider.select((session) => session.token));
  return ref.watch(careApiProvider).children();
});

final sharingProvider = FutureProvider.autoDispose<Sharing>((ref) {
  ref.watch(identityProvider);
  return ref.watch(careApiProvider).sharing();
});

final triageCategoriesProvider = FutureProvider.autoDispose<List<TriageCategory>>((ref) {
  ref.watch(localeProvider);
  return ref.watch(careApiProvider).triageCategories();
});
