class Appointment {
  const Appointment({
    required this.id,
    required this.scheduledAt,
    required this.status,
    required this.doctorName,
    required this.specialty,
    required this.canCancel,
    this.photoUrl,
    this.attendanceOpen = false,
    this.attendanceConfirmed = false,
  });

  final int id;
  final DateTime scheduledAt;
  final String status;
  final String doctorName;
  final String specialty;
  final bool canCancel;
  final String? photoUrl;

  /// "Gelecek misiniz?" sorusu açık mı (randevudan bir gün önce açılır).
  final bool attendanceOpen;
  final bool attendanceConfirmed;

  factory Appointment.fromJson(Map<String, dynamic> json) {
    final doctor = json['doctor'];
    final user = doctor is Map ? doctor['user'] : null;

    return Appointment(
      id: (json['id'] as num).toInt(),
      scheduledAt: DateTime.parse('${json['scheduled_at']}').toLocal(),
      status: '${json['status'] ?? ''}',
      doctorName: user is Map ? '${user['name'] ?? ''}' : '',
      specialty: doctor is Map ? '${doctor['specialty'] ?? ''}' : '',
      canCancel: json['can_cancel'] == true,
      photoUrl: doctor is Map && doctor['photo_url'] is String ? doctor['photo_url'] as String : null,
      attendanceOpen: json['attendance_open'] == true,
      attendanceConfirmed: json['attendance_confirmed_at'] != null,
    );
  }

  /// Bekleyen ya da onaylı randevu.
  bool get isActive => status == 'pending' || status == 'confirmed';
}

class AppointmentGroups {
  const AppointmentGroups({required this.upcoming, required this.past});

  final List<Appointment> upcoming;
  final List<Appointment> past;

  /// Yaklaşan: aktif ve henüz gelmemiş randevular (en yakın önce).
  /// Geçmiş: geri kalan her şey (en yeni önce).
  factory AppointmentGroups.from(List<Appointment> all, DateTime now) {
    bool isUpcoming(Appointment a) => a.isActive && !a.scheduledAt.isBefore(now);

    final upcoming = all.where(isUpcoming).toList()..sort((a, b) => a.scheduledAt.compareTo(b.scheduledAt));
    final past = all.where((a) => !isUpcoming(a)).toList()..sort((a, b) => b.scheduledAt.compareTo(a.scheduledAt));

    return AppointmentGroups(upcoming: upcoming, past: past);
  }
}
