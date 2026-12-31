import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../core/providers.dart';
import 'health_profile.dart';
import 'health_profile_api.dart';

final healthProfileApiProvider = Provider<HealthProfileApi>(
  (ref) => HttpHealthProfileApi(ref.watch(apiClientProvider)),
);

final healthProfileProvider = FutureProvider.autoDispose<HealthProfile?>((ref) {
  ref.watch(identityProvider);
  return ref.watch(healthProfileApiProvider).get();
});
