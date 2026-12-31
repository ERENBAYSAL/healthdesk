import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../core/api_client.dart';
import '../../core/errors.dart';
import '../../core/l10n.dart';
import '../../core/theme.dart';
import '../../widgets/ui.dart';
import 'care.dart';
import 'care_api.dart';

/// Bugünün ilaçları; dokununca alındı / alınmadı olur. Ana sayfa ve ilaçlar sayfası ortak kullanır.
class DoseList extends ConsumerStatefulWidget {
  const DoseList({super.key, required this.doses});

  final List<Dose> doses;

  @override
  ConsumerState<DoseList> createState() => _DoseListState();
}

class _DoseListState extends ConsumerState<DoseList> {
  Dose? _busy;

  Future<void> _toggle(Dose dose) async {
    if (_busy != null) return;
    setState(() => _busy = dose);

    try {
      await ref.read(medicationsProvider.notifier).run((api) => api.markDose(dose.planId, dose.time, taken: !dose.taken));
    } on ApiException catch (e) {
      if (mounted) showMessage(context, messageFor(context, e));
    }

    if (mounted) setState(() => _busy = null);
  }

  @override
  Widget build(BuildContext context) {
    final hd = context.hd;

    return Column(
      children: [
        for (final (index, dose) in widget.doses.indexed) ...[
          if (index > 0) const Divider(),
          Padding(
            padding: const EdgeInsets.symmetric(vertical: 12),
            child: Row(
              children: [
                SizedBox(
                  width: 58,
                  child: Text(
                    dose.time,
                    style: TextStyle(fontWeight: FontWeight.w700, fontSize: 17, color: dose.taken ? hd.soft : (dose.late ? hd.orange : hd.blue)),
                  ),
                ),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(dose.name, style: TextStyle(fontWeight: FontWeight.w700, color: dose.taken ? hd.soft : hd.ink)),
                      if (dose.late)
                        Text(context.t('care.late'), style: TextStyle(color: hd.orange, fontSize: 13))
                      else if (dose.dosage != null)
                        Text(dose.dosage!, style: TextStyle(color: hd.soft, fontSize: 13)),
                    ],
                  ),
                ),
                const SizedBox(width: 10),
                Semantics(
                  button: true,
                  child: OutlinedButton.icon(
                    key: Key('dose_${dose.planId}_${dose.time}'),
                    style: OutlinedButton.styleFrom(
                      minimumSize: const Size(0, 44),
                      padding: const EdgeInsets.symmetric(horizontal: 14),
                      backgroundColor: dose.taken ? hd.green.withValues(alpha: 0.12) : null,
                      foregroundColor: dose.taken ? hd.green : hd.blue,
                      side: BorderSide(color: dose.taken ? Colors.transparent : hd.line),
                      textStyle: const TextStyle(fontFamily: 'Onest', fontWeight: FontWeight.w700, fontSize: 14),
                    ),
                    onPressed: _busy == null ? () => _toggle(dose) : null,
                    icon: Icon(dose.taken ? Icons.check_circle : Icons.circle_outlined, size: 18),
                    label: Text(context.t(dose.taken ? 'care.taken' : 'care.take')),
                  ),
                ),
              ],
            ),
          ),
        ],
      ],
    );
  }
}
