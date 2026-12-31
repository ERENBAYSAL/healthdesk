import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../core/api_client.dart';
import '../../core/errors.dart';
import '../../core/l10n.dart';
import '../../core/theme.dart';
import '../../widgets/ui.dart';
import '../home/acting_banner.dart';
import 'care.dart';
import 'care_api.dart';

class SharingScreen extends ConsumerStatefulWidget {
  const SharingScreen({super.key});

  @override
  ConsumerState<SharingScreen> createState() => _SharingScreenState();
}

class _SharingScreenState extends ConsumerState<SharingScreen> {
  bool _busy = false;

  Future<void> _change(Future<Sharing> Function(CareApi api) action) async {
    if (_busy) return;
    setState(() => _busy = true);

    try {
      await action(ref.read(careApiProvider));
      ref.invalidate(sharingProvider);
      await ref.read(sharingProvider.future);
      if (mounted) showMessage(context, context.t('care.sharing_saved'));
    } on ApiException catch (e) {
      if (mounted) showMessage(context, messageFor(context, e));
    }

    if (mounted) setState(() => _busy = false);
  }

  Widget _row({required Key key, required Widget leading, required String title, required String subtitle, required bool value, required Future<Sharing> Function(CareApi, bool) onChanged}) =>
      Padding(
        padding: const EdgeInsets.symmetric(vertical: 14),
        child: MergeSemantics(
          child: Row(
            children: [
              leading,
              const SizedBox(width: 14),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(title, style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 16)),
                    Text(subtitle, style: TextStyle(color: value ? context.hd.blue : context.hd.soft, fontSize: 13.5)),
                  ],
                ),
              ),
              Switch(key: key, value: value, onChanged: _busy ? null : (next) => _change((api) => onChanged(api, next))),
            ],
          ),
        ),
      );

  @override
  Widget build(BuildContext context) {
    final hd = context.hd;

    return Scaffold(
      appBar: AppBar(title: Text(context.t('care.sharing_title'))),
      body: AsyncPage<Sharing>(
        value: ref.watch(sharingProvider),
        onRefresh: () => ref.refresh(sharingProvider.future),
        builder: (data) => [
          const ActingBanner(),
          Text(context.t('care.sharing_desc'), style: TextStyle(color: hd.soft, fontSize: 16, height: 1.45)),
          const SizedBox(height: 18),
          HdCard(
            padding: const EdgeInsets.symmetric(horizontal: 18, vertical: 4),
            child: Column(
              children: [
                if (data.doctors.isEmpty)
                  Padding(padding: const EdgeInsets.symmetric(vertical: 16), child: Text(context.t('care.no_doctors'), style: TextStyle(color: hd.soft))),
                for (final doctor in data.doctors) ...[
                  _row(
                    key: Key('share_${doctor.id}'),
                    leading: HdAvatar(name: doctor.name, photoUrl: doctor.photoUrl, size: 48),
                    title: doctor.name,
                    subtitle: context.t(doctor.allowed ? 'care.sees_all' : 'care.sees_own'),
                    value: doctor.allowed,
                    onChanged: (api, next) => api.shareWith(doctor.id, next),
                  ),
                  const Divider(),
                ],
                _row(
                  key: const Key('share_default'),
                  leading: const IconTile(Icons.person_add_alt_outlined, size: 48),
                  title: context.t('care.new_doctors'),
                  subtitle: context.t('care.new_doctors_desc'),
                  value: data.byDefault,
                  onChanged: (api, next) => api.shareByDefault(next),
                ),
              ],
            ),
          ),
          for (final key in ['care.sharing_hides', 'care.sharing_always']) ...[
            const SizedBox(height: 14),
            Text(context.t(key), style: TextStyle(color: hd.soft, height: 1.5)),
          ],
        ],
      ),
    );
  }
}
