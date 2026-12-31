import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../core/api_client.dart';
import '../../core/errors.dart';
import '../../core/l10n.dart';
import '../../widgets/error_banner.dart';
import '../../widgets/ui.dart';
import '../home/acting_banner.dart';
import 'health_profile.dart';
import 'health_profile_providers.dart';

class HealthProfileScreen extends ConsumerWidget {
  const HealthProfileScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final profile = ref.watch(healthProfileProvider);

    return Scaffold(
      appBar: AppBar(title: Text(context.t('nav.health_profile'))),
      body: profile.when(
        data: (value) => _HealthProfileForm(initial: value),
        loading: () => const Center(child: CircularProgressIndicator()),
        error: (error, _) => ListView(
          padding: const EdgeInsets.all(20),
          children: [RetryBox(error: error, onRetry: () => ref.invalidate(healthProfileProvider))],
        ),
      ),
    );
  }
}

class _HealthProfileForm extends ConsumerStatefulWidget {
  const _HealthProfileForm({required this.initial});

  final HealthProfile? initial;

  @override
  ConsumerState<_HealthProfileForm> createState() => _HealthProfileFormState();
}

class _HealthProfileFormState extends ConsumerState<_HealthProfileForm> {
  static const _genders = ['female', 'male', 'other'];
  static const _bloodTypes = ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', '0+', '0-'];
  static const _reminders = ['sms', 'email', 'none'];

  late final TextEditingController _tc;
  late final TextEditingController _birth;
  late final TextEditingController _phone;
  late final TextEditingController _address;
  late final TextEditingController _chronic;
  late final TextEditingController _surgeries;
  late final TextEditingController _family;
  late final TextEditingController _meds;
  late final TextEditingController _height;
  late final TextEditingController _weight;
  late final TextEditingController _emName;
  late final TextEditingController _emPhone;

  DateTime? _birthDate;
  String? _gender;
  String? _blood;
  String? _reminder;
  bool _organ = false;

  bool _busy = false;
  String? _error;
  Map<String, List<String>> _errors = const {};

  @override
  void initState() {
    super.initState();
    final p = widget.initial ?? const HealthProfile();

    _tc = TextEditingController(text: p.tcNo ?? '');
    _birth = TextEditingController(text: p.birthDate ?? '');
    _phone = TextEditingController(text: p.phone ?? '');
    _address = TextEditingController(text: p.address ?? '');
    _chronic = TextEditingController(text: p.chronicConditions ?? '');
    _surgeries = TextEditingController(text: p.pastSurgeries ?? '');
    _family = TextEditingController(text: p.familyHistory ?? '');
    _meds = TextEditingController(text: p.currentMedications ?? '');
    _height = TextEditingController(text: p.heightCm?.toString() ?? '');
    _weight = TextEditingController(text: p.weightKg?.toString() ?? '');
    _emName = TextEditingController(text: p.emergencyContactName ?? '');
    _emPhone = TextEditingController(text: p.emergencyContactPhone ?? '');

    _birthDate = DateTime.tryParse(p.birthDate ?? '');
    _gender = _genders.contains(p.gender) ? p.gender : null;
    _blood = _bloodTypes.contains(p.bloodType) ? p.bloodType : null;
    _reminder = _reminders.contains(p.reminderPreference) ? p.reminderPreference : null;
    _organ = p.organDonor;
  }

  @override
  void dispose() {
    for (final controller in [_tc, _birth, _phone, _address, _chronic, _surgeries, _family, _meds, _height, _weight, _emName, _emPhone]) {
      controller.dispose();
    }
    super.dispose();
  }

  String? _text(TextEditingController controller) {
    final value = controller.text.trim();
    return value.isEmpty ? null : value;
  }

  String? _error_(String field) {
    final list = _errors[field];
    return (list == null || list.isEmpty) ? null : list.first;
  }

  String _format(DateTime date) {
    String two(int n) => n.toString().padLeft(2, '0');
    return '${date.year}-${two(date.month)}-${two(date.day)}';
  }

  Future<void> _pickDate() async {
    final now = DateTime.now();
    final picked = await showDatePicker(
      context: context,
      initialDate: _birthDate ?? DateTime(now.year - 30),
      firstDate: DateTime(1900),
      lastDate: now,
    );

    if (picked == null) return;
    setState(() {
      _birthDate = picked;
      _birth.text = _format(picked);
    });
  }

  Future<void> _save() async {
    if (_busy) return;

    final navigator = Navigator.of(context);
    final messenger = ScaffoldMessenger.of(context);
    final savedText = context.t('account.saved');

    setState(() {
      _busy = true;
      _error = null;
      _errors = const {};
    });

    final profile = HealthProfile(
      tcNo: _text(_tc),
      birthDate: _birthDate == null ? null : _format(_birthDate!),
      phone: _text(_phone),
      address: _text(_address),
      gender: _gender,
      bloodType: _blood,
      chronicConditions: _text(_chronic),
      pastSurgeries: _text(_surgeries),
      familyHistory: _text(_family),
      currentMedications: _text(_meds),
      heightCm: int.tryParse(_height.text.trim()),
      weightKg: int.tryParse(_weight.text.trim()),
      emergencyContactName: _text(_emName),
      emergencyContactPhone: _text(_emPhone),
      reminderPreference: _reminder,
      organDonor: _organ,
    );

    try {
      await ref.read(healthProfileApiProvider).save(profile);
      if (!mounted) return;
      setState(() => _busy = false);
      ref.invalidate(healthProfileProvider);
      messenger.showSnackBar(SnackBar(content: Text(savedText)));
      await navigator.maybePop();
    } on ApiException catch (e) {
      if (!mounted) return;
      setState(() {
        _busy = false;
        _errors = e.fieldErrors;
        _error = e.fieldErrors.isEmpty ? messageFor(context, e) : null;
      });
    }
  }

  Widget _section(String key, {bool first = false}) => Padding(
        padding: EdgeInsets.only(top: first ? 4 : 28, bottom: 14),
        child: Text(context.t(key), style: const TextStyle(fontSize: 20, fontWeight: FontWeight.w700, letterSpacing: -0.5)),
      );

  Widget _gap() => const SizedBox(height: 14);

  Widget _dropdown({
    required String label,
    required String? value,
    required List<DropdownMenuItem<String?>> items,
    required ValueChanged<String?> onChanged,
    String? errorText,
  }) {
    return DropdownButtonFormField<String?>(
      initialValue: value,
      isExpanded: true,
      items: items,
      onChanged: _busy ? null : onChanged,
      decoration: InputDecoration(labelText: label, errorText: errorText),
    );
  }

  @override
  Widget build(BuildContext context) {
    return SingleChildScrollView(
      padding: const EdgeInsets.fromLTRB(20, 8, 20, 28),
      child: Center(
        child: ConstrainedBox(
          constraints: const BoxConstraints(maxWidth: 520),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              if (_error != null) ErrorBanner(message: _error!),
              const ActingBanner(),
              _section('patient.identity_section', first: true),
              TextField(
                key: const Key('tc_no'),
                controller: _tc,
                keyboardType: TextInputType.number,
                inputFormatters: [FilteringTextInputFormatter.digitsOnly, LengthLimitingTextInputFormatter(11)],
                decoration: InputDecoration(labelText: context.t('patient.tc_no'), errorText: _error_('tc_no')),
              ),
              _gap(),
              TextField(
                key: const Key('birth_date'),
                controller: _birth,
                readOnly: true,
                onTap: _busy ? null : _pickDate,
                decoration: InputDecoration(
                  labelText: context.t('patient.birth_date'),
                  errorText: _error_('birth_date'),
                  suffixIcon: const Icon(Icons.calendar_today_outlined),
                ),
              ),
              _gap(),
              TextField(
                key: const Key('phone'),
                controller: _phone,
                keyboardType: TextInputType.phone,
                decoration: InputDecoration(labelText: context.t('patient.phone'), errorText: _error_('phone')),
              ),
              _gap(),
              TextField(
                controller: _address,
                minLines: 1,
                maxLines: 3,
                decoration: InputDecoration(labelText: context.t('patient.address'), errorText: _error_('address')),
              ),
              _gap(),
              _dropdown(
                label: context.t('patient.gender'),
                value: _gender,
                errorText: _error_('gender'),
                onChanged: (value) => setState(() => _gender = value),
                items: [
                  DropdownMenuItem<String?>(value: null, child: Text(context.t('patient.gender_unspecified'))),
                  DropdownMenuItem<String?>(value: 'female', child: Text(context.t('patient.gender_female'))),
                  DropdownMenuItem<String?>(value: 'male', child: Text(context.t('patient.gender_male'))),
                  DropdownMenuItem<String?>(value: 'other', child: Text(context.t('patient.gender_other'))),
                ],
              ),
              _gap(),
              _dropdown(
                label: context.t('patient.blood_type'),
                value: _blood,
                errorText: _error_('blood_type'),
                onChanged: (value) => setState(() => _blood = value),
                items: [
                  DropdownMenuItem<String?>(value: null, child: Text(context.t('patient.blood_type_unknown'))),
                  for (final type in _bloodTypes) DropdownMenuItem<String?>(value: type, child: Text(type)),
                ],
              ),
              _section('patient.medical_section'),
              Row(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Expanded(
                    child: TextField(
                      controller: _height,
                      keyboardType: TextInputType.number,
                      inputFormatters: [FilteringTextInputFormatter.digitsOnly, LengthLimitingTextInputFormatter(3)],
                      decoration: InputDecoration(labelText: context.t('patient.height'), errorText: _error_('height_cm')),
                    ),
                  ),
                  const SizedBox(width: 12),
                  Expanded(
                    child: TextField(
                      controller: _weight,
                      keyboardType: TextInputType.number,
                      inputFormatters: [FilteringTextInputFormatter.digitsOnly, LengthLimitingTextInputFormatter(3)],
                      decoration: InputDecoration(labelText: context.t('patient.weight'), errorText: _error_('weight_kg')),
                    ),
                  ),
                ],
              ),
              _gap(),
              TextField(
                controller: _chronic,
                minLines: 2,
                maxLines: 4,
                decoration: InputDecoration(
                  labelText: context.t('patient.chronic_conditions'),
                  errorText: _error_('chronic_conditions'),
                ),
              ),
              _gap(),
              TextField(
                controller: _surgeries,
                minLines: 2,
                maxLines: 4,
                decoration: InputDecoration(labelText: context.t('patient.past_surgeries'), errorText: _error_('past_surgeries')),
              ),
              _gap(),
              TextField(
                controller: _family,
                minLines: 2,
                maxLines: 4,
                decoration: InputDecoration(labelText: context.t('patient.family_history'), errorText: _error_('family_history')),
              ),
              _gap(),
              TextField(
                controller: _meds,
                minLines: 2,
                maxLines: 4,
                decoration: InputDecoration(
                  labelText: context.t('patient.current_medications'),
                  errorText: _error_('current_medications'),
                ),
              ),
              _section('patient.admin_section'),
              TextField(
                controller: _emName,
                textCapitalization: TextCapitalization.words,
                decoration: InputDecoration(
                  labelText: context.t('patient.emergency_contact_name'),
                  errorText: _error_('emergency_contact_name'),
                ),
              ),
              _gap(),
              TextField(
                controller: _emPhone,
                keyboardType: TextInputType.phone,
                decoration: InputDecoration(
                  labelText: context.t('patient.emergency_contact_phone'),
                  errorText: _error_('emergency_contact_phone'),
                ),
              ),
              _gap(),
              _dropdown(
                label: context.t('patient.reminder_preference'),
                value: _reminder,
                errorText: _error_('reminder_preference'),
                onChanged: (value) => setState(() => _reminder = value),
                items: [
                  DropdownMenuItem<String?>(value: 'sms', child: Text(context.t('patient.reminder_sms'))),
                  DropdownMenuItem<String?>(value: 'email', child: Text(context.t('patient.reminder_email'))),
                  DropdownMenuItem<String?>(value: 'none', child: Text(context.t('patient.reminder_none'))),
                ],
              ),
              const SizedBox(height: 6),
              SwitchListTile(
                contentPadding: EdgeInsets.zero,
                title: Text(context.t('patient.organ_donor')),
                value: _organ,
                onChanged: _busy ? null : (value) => setState(() => _organ = value),
              ),
              const SizedBox(height: 12),
              BusyButton(key: const Key('save'), busy: _busy, onPressed: _save, label: context.t('patient.save')),
            ],
          ),
        ),
      ),
    );
  }
}
