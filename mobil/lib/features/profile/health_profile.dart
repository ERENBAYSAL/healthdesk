class HealthProfile {
  const HealthProfile({
    this.tcNo,
    this.birthDate,
    this.phone,
    this.address,
    this.gender,
    this.bloodType,
    this.chronicConditions,
    this.pastSurgeries,
    this.familyHistory,
    this.currentMedications,
    this.heightCm,
    this.weightKg,
    this.emergencyContactName,
    this.emergencyContactPhone,
    this.reminderPreference,
    this.organDonor = false,
  });

  final String? tcNo;

  /// yyyy-MM-dd
  final String? birthDate;
  final String? phone;
  final String? address;
  final String? gender;
  final String? bloodType;
  final String? chronicConditions;
  final String? pastSurgeries;
  final String? familyHistory;
  final String? currentMedications;
  final int? heightCm;
  final int? weightKg;
  final String? emergencyContactName;
  final String? emergencyContactPhone;
  final String? reminderPreference;
  final bool organDonor;

  static String? _text(dynamic value) {
    if (value == null) return null;
    final text = '$value'.trim();
    return text.isEmpty ? null : text;
  }

  static int? _int(dynamic value) {
    if (value == null) return null;
    if (value is num) return value.toInt();
    return int.tryParse('$value');
  }

  factory HealthProfile.fromJson(Map<String, dynamic> json) {
    final birth = _text(json['birth_date']);

    return HealthProfile(
      tcNo: _text(json['tc_no']),
      birthDate: birth == null ? null : (birth.length >= 10 ? birth.substring(0, 10) : birth),
      phone: _text(json['phone']),
      address: _text(json['address']),
      gender: _text(json['gender']),
      bloodType: _text(json['blood_type']),
      chronicConditions: _text(json['chronic_conditions']),
      pastSurgeries: _text(json['past_surgeries']),
      familyHistory: _text(json['family_history']),
      currentMedications: _text(json['current_medications']),
      heightCm: _int(json['height_cm']),
      weightKg: _int(json['weight_kg']),
      emergencyContactName: _text(json['emergency_contact_name']),
      emergencyContactPhone: _text(json['emergency_contact_phone']),
      reminderPreference: _text(json['reminder_preference']),
      organDonor: json['organ_donor'] == true || json['organ_donor'] == 1,
    );
  }

  /// Boş alanlar null gider; sunucu null'ı "alanı temizle" olarak uygular.
  Map<String, dynamic> toJson() => {
        'tc_no': tcNo,
        'birth_date': birthDate,
        'phone': phone,
        'address': address,
        'gender': gender,
        'blood_type': bloodType,
        'chronic_conditions': chronicConditions,
        'past_surgeries': pastSurgeries,
        'family_history': familyHistory,
        'current_medications': currentMedications,
        'height_cm': heightCm,
        'weight_kg': weightKg,
        'emergency_contact_name': emergencyContactName,
        'emergency_contact_phone': emergencyContactPhone,
        'reminder_preference': reminderPreference,
        'organ_donor': organDonor,
      };
}
