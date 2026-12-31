DateTime? _date(dynamic value) {
  if (value == null) return null;
  return DateTime.tryParse('$value')?.toLocal();
}

String? _text(dynamic value) {
  if (value == null) return null;
  final text = '$value'.trim();
  return text.isEmpty ? null : text;
}

double _number(dynamic value) {
  if (value is num) return value.toDouble();
  return double.tryParse('$value') ?? 0;
}

int _int(dynamic value) {
  if (value is num) return value.toInt();
  return int.tryParse('$value') ?? 0;
}

List<Map<String, dynamic>> _maps(dynamic raw) {
  if (raw is! List) return const [];
  return raw.whereType<Map>().map((item) => Map<String, dynamic>.from(item)).toList();
}

class Encounter {
  const Encounter({
    required this.id,
    this.date,
    this.doctorName,
    this.specialtyLabel,
    this.chiefComplaint,
    this.findings,
    this.diagnosis,
    this.plan,
  });

  final int id;
  final DateTime? date;
  final String? doctorName;
  final String? specialtyLabel;
  final String? chiefComplaint;
  final String? findings;
  final String? diagnosis;
  final String? plan;

  factory Encounter.fromJson(Map<String, dynamic> json) => Encounter(
        id: _int(json['id']),
        date: _date(json['date']),
        doctorName: _text(json['doctor_name']),
        specialtyLabel: _text(json['specialty_label']),
        chiefComplaint: _text(json['chief_complaint']),
        findings: _text(json['findings']),
        diagnosis: _text(json['diagnosis']),
        plan: _text(json['plan']),
      );
}

class PrescriptionLine {
  const PrescriptionLine({required this.medicineName, this.dosage});

  final String medicineName;
  final String? dosage;

  factory PrescriptionLine.fromJson(Map<String, dynamic> json) => PrescriptionLine(
        medicineName: _text(json['medicine_name']) ?? '',
        dosage: _text(json['dosage']),
      );

  String get label => dosage == null ? medicineName : '$medicineName — $dosage';
}

class Prescription {
  const Prescription({
    required this.id,
    this.date,
    this.doctorName,
    this.specialtyLabel,
    this.notes,
    this.items = const [],
  });

  final int id;
  final DateTime? date;
  final String? doctorName;
  final String? specialtyLabel;
  final String? notes;
  final List<PrescriptionLine> items;

  factory Prescription.fromJson(Map<String, dynamic> json) => Prescription(
        id: _int(json['id']),
        date: _date(json['date']),
        doctorName: _text(json['doctor_name']),
        specialtyLabel: _text(json['specialty_label']),
        notes: _text(json['notes']),
        items: _maps(json['items']).map(PrescriptionLine.fromJson).toList(),
      );
}

class LabResult {
  const LabResult({
    required this.id,
    required this.testName,
    this.result,
    this.testedAt,
    this.doctorName,
    this.hasFile = false,
  });

  final int id;
  final String testName;
  final String? result;
  final DateTime? testedAt;
  final String? doctorName;
  final bool hasFile;

  factory LabResult.fromJson(Map<String, dynamic> json) => LabResult(
        id: _int(json['id']),
        testName: _text(json['test_name']) ?? '',
        result: _text(json['result']),
        testedAt: _date(json['tested_at']),
        doctorName: _text(json['doctor_name']),
        hasFile: json['has_file'] == true,
      );
}

class Invoice {
  const Invoice({
    required this.id,
    this.date,
    this.doctorName,
    this.specialtyLabel,
    required this.amount,
    required this.sgkCovered,
    required this.payable,
    required this.status,
    this.paidAt,
    required this.canPay,
  });

  final int id;
  final DateTime? date;
  final String? doctorName;
  final String? specialtyLabel;
  final double amount;
  final double sgkCovered;
  final double payable;
  final String status;
  final DateTime? paidAt;
  final bool canPay;

  bool get isPaid => status == 'paid';

  factory Invoice.fromJson(Map<String, dynamic> json) => Invoice(
        id: _int(json['id']),
        date: _date(json['date']),
        doctorName: _text(json['doctor_name']),
        specialtyLabel: _text(json['specialty_label']),
        amount: _number(json['amount']),
        sgkCovered: _number(json['sgk_covered_amount']),
        payable: _number(json['patient_payable_amount']),
        status: _text(json['status']) ?? '',
        paidAt: _date(json['paid_at']),
        canPay: json['can_pay'] == true,
      );
}

class MedicalRecords {
  const MedicalRecords({
    required this.encounters,
    required this.prescriptions,
    required this.labResults,
    required this.invoices,
  });

  static const MedicalRecords empty = MedicalRecords(
    encounters: [],
    prescriptions: [],
    labResults: [],
    invoices: [],
  );

  final List<Encounter> encounters;
  final List<Prescription> prescriptions;
  final List<LabResult> labResults;
  final List<Invoice> invoices;

  factory MedicalRecords.fromJson(Map<String, dynamic> json) => MedicalRecords(
        encounters: _maps(json['encounters']).map(Encounter.fromJson).toList(),
        prescriptions: _maps(json['prescriptions']).map(Prescription.fromJson).toList(),
        labResults: _maps(json['lab_results']).map(LabResult.fromJson).toList(),
        invoices: _maps(json['invoices']).map(Invoice.fromJson).toList(),
      );
}
