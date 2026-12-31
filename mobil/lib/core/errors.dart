import 'package:flutter/widgets.dart';

import 'api_client.dart';
import 'l10n.dart';

/// Turns an API failure into a message in the app's language.
String messageFor(BuildContext context, ApiException error) {
  if (error.isNetwork) return context.t('mobile.no_connection');
  // 5xx yanıtındaki teknik metin hastaya gösterilmez.
  if (error.message.isNotEmpty && (error.statusCode ?? 0) < 500) return error.message;
  return context.t('mobile.error_generic');
}
