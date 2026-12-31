import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../core/providers.dart';
import 'account_api.dart';

final accountApiProvider = Provider<AccountApi>(
  (ref) => HttpAccountApi(ref.watch(apiClientProvider)),
);
