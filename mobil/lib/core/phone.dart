import 'package:flutter/material.dart';
import 'package:url_launcher/url_launcher.dart';

import 'l10n.dart';

/// 112'yi arama ekranını açar; aramayı kullanıcı kendisi başlatır.
class EmergencyButton extends StatelessWidget {
  const EmergencyButton({super.key});

  @override
  Widget build(BuildContext context) => FilledButton.icon(
        key: const Key('call_112'),
        style: FilledButton.styleFrom(backgroundColor: Colors.white, foregroundColor: const Color(0xFFB91C1C)),
        onPressed: () => launchUrl(Uri(scheme: 'tel', path: '112')),
        icon: const Icon(Icons.call),
        label: Text(context.t('mobile.call_112')),
      );
}
