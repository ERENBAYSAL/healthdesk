class BookableDoctor {
  const BookableDoctor({
    required this.id,
    required this.name,
    required this.specialty,
    required this.specialtyLabel,
    this.photoUrl,
    this.bio,
  });

  final int id;
  final String name;
  final String specialty;

  /// Sunucu seçili dilde çevirip gönderir.
  final String specialtyLabel;
  final String? photoUrl;
  final String? bio;

  factory BookableDoctor.fromJson(Map<String, dynamic> json) => BookableDoctor(
        id: (json['id'] as num).toInt(),
        name: '${json['name'] ?? ''}',
        specialty: '${json['specialty'] ?? ''}',
        specialtyLabel: '${json['specialty_label'] ?? json['specialty'] ?? ''}',
        photoUrl: json['photo_url'] is String ? json['photo_url'] as String : null,
        bio: json['bio'] is String && (json['bio'] as String).trim().isNotEmpty ? json['bio'] as String : null,
      );

  String get label => specialtyLabel.isEmpty ? name : '$name — $specialtyLabel';
}

class TimeSlot {
  const TimeSlot({required this.time, required this.startsAt});

  /// Ekranda görünen saat (HH:mm).
  final String time;

  /// Sunucuya gönderilen, saat dilimi bilgili tarih-saat.
  final String startsAt;

  factory TimeSlot.fromJson(Map<String, dynamic> json) => TimeSlot(
        time: '${json['time'] ?? ''}',
        startsAt: '${json['starts_at'] ?? ''}',
      );
}

class SlotsResult {
  const SlotsResult({required this.slots, required this.message});

  final List<TimeSlot> slots;

  /// Gün kapalıysa ya da doktor izindeyse sunucunun açıklaması.
  final String? message;

  factory SlotsResult.fromJson(Map<String, dynamic> json) {
    final raw = json['slots'];
    final slots = raw is List
        ? raw.whereType<Map>().map((item) => TimeSlot.fromJson(Map<String, dynamic>.from(item))).toList()
        : <TimeSlot>[];
    final message = json['message'];

    return SlotsResult(
      slots: slots,
      message: message is String && message.isNotEmpty ? message : null,
    );
  }
}
