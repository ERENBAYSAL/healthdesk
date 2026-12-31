<?php

namespace App\Support;

use App\Models\Appointment;
use App\Models\Doctor;
use App\Models\Encounter;
use App\Models\LabResult;
use App\Models\Measurement;
use App\Models\Patient;
use App\Models\Prescription;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/** Hastanin kayitlarini hastanelerin ortak veri bicimi olan HL7 FHIR R4 "Bundle" olarak hazirlar. */
class FhirExport
{
    private const LOINC = 'http://loinc.org';

    private const UNITS = 'http://unitsofmeasure.org';

    /** @var list<array<string, mixed>> */
    private array $entries = [];

    /** @var array<string, true> */
    private array $added = [];

    /** @return array<string, mixed> */
    public static function for(Patient $patient): array
    {
        $export = new self;
        $export->patient($patient);

        $visits = $patient->appointments()->with(['doctor.user', 'prescription.items'])->whereIn('status', ['confirmed', 'completed'])->orderBy('scheduled_at')->get();
        $notes = Encounter::where('patient_id', $patient->id)->get()->keyBy('appointment_id');

        foreach ($visits as $visit) {
            $export->visit($patient, $visit, $notes->get($visit->id));
        }

        $export->labs($patient, LabResult::with('doctor.user')->where('patient_id', $patient->id)->orderBy('tested_at')->get());
        $export->measurements($patient, Measurement::where('patient_id', $patient->id)->orderBy('measured_at')->get());

        return [
            'resourceType' => 'Bundle',
            'type' => 'collection',
            'timestamp' => now()->toIso8601String(),
            'entry' => $export->entries,
        ];
    }

    private function patient(Patient $patient): void
    {
        $this->add('Patient', $patient->id, [
            'identifier' => [['system' => config('app.url') . '/fhir/tc-no', 'value' => $patient->tc_no]],
            'active' => true,
            'name' => [self::name((string) $patient->user?->name)],
            'telecom' => $patient->phone ? [['system' => 'phone', 'value' => $patient->phone]] : null,
            'gender' => in_array($patient->gender, ['male', 'female', 'other'], true) ? $patient->gender : 'unknown',
            'birthDate' => $patient->birth_date ? Carbon::parse($patient->birth_date)->toDateString() : null,
            'address' => $patient->address ? [['text' => $patient->address]] : null,
        ]);

        if ($patient->chronic_conditions) {
            $this->condition($patient, 'summary-' . $patient->id, $patient->chronic_conditions, 'problem-list-item');
        }
    }

    private function visit(Patient $patient, Appointment $visit, ?Encounter $note): void
    {
        $doctor = $this->doctor($visit->doctor);

        $this->add('Encounter', $visit->id, [
            'status' => $visit->status === 'completed' ? 'finished' : 'planned',
            'class' => ['system' => 'http://terminology.hl7.org/CodeSystem/v3-ActCode', 'code' => 'AMB', 'display' => 'ambulatory'],
            'subject' => self::ref('Patient', $patient->id),
            'participant' => $doctor ? [['individual' => $doctor]] : null,
            'period' => ['start' => $visit->scheduled_at->toIso8601String()],
            'reasonCode' => $note?->chief_complaint ? [['text' => $note->chief_complaint]] : null,
        ]);

        if ($note?->diagnosis) {
            $this->condition($patient, 'visit-' . $visit->id, $note->diagnosis, 'encounter-diagnosis', $visit->id, $note->created_at);
        }

        $visit->prescription && $this->prescription($patient, $visit->prescription, $visit->id, $doctor);
    }

    /** @param array<string, string>|null $doctor */
    private function prescription(Patient $patient, Prescription $prescription, int $visitId, ?array $doctor): void
    {
        foreach ($prescription->items as $item) {
            $this->add('MedicationRequest', $item->id, [
                'status' => 'unknown',
                'intent' => 'order',
                'medicationCodeableConcept' => ['text' => $item->medicine_name],
                'subject' => self::ref('Patient', $patient->id),
                'encounter' => self::ref('Encounter', $visitId),
                'authoredOn' => $prescription->created_at?->toIso8601String(),
                'requester' => $doctor,
                'dosageInstruction' => $item->dosage ? [['text' => $item->dosage]] : null,
            ]);
        }
    }

    /** @param Collection<int, LabResult> $results */
    private function labs(Patient $patient, Collection $results): void
    {
        foreach ($results as $result) {
            $doctor = $this->doctor($result->doctor);

            $this->observation('lab-' . $result->id, 'laboratory', ['text' => $result->test_name], $patient, $result->tested_at->toDateString(), [
                'performer' => $doctor ? [$doctor] : null,
                'valueString' => $result->result,
            ]);
        }
    }

    /** @param Collection<int, Measurement> $measurements */
    private function measurements(Patient $patient, Collection $measurements): void
    {
        foreach ($measurements as $row) {
            [$category, $code, $values] = match ($row->type) {
                'pressure' => ['vital-signs', self::code('85354-9', 'Blood pressure panel'), ['component' => [
                    ['code' => self::code('8480-6', 'Systolic blood pressure'), 'valueQuantity' => self::quantity($row->value, 'mmHg', 'mm[Hg]')],
                    ['code' => self::code('8462-4', 'Diastolic blood pressure'), 'valueQuantity' => self::quantity($row->value2, 'mmHg', 'mm[Hg]')],
                ]]],
                'glucose' => ['laboratory', self::code('2339-0', 'Glucose [Mass/volume] in Blood'), ['valueQuantity' => self::quantity($row->value, 'mg/dL', 'mg/dL')]],
                default => ['vital-signs', self::code('29463-7', 'Body weight'), ['valueQuantity' => self::quantity($row->value, 'kg', 'kg')]],
            };

            // Hastanin evde kendi olctugu degerler: olcen kisi hastadir.
            $this->observation('home-' . $row->id, $category, $code, $patient, $row->measured_at->toIso8601String(), ['performer' => [self::ref('Patient', $patient->id)]] + $values);
        }
    }

    /** @param array<string, mixed> $code @param array<string, mixed> $values */
    private function observation(string $id, string $category, array $code, Patient $patient, string $at, array $values): void
    {
        $this->add('Observation', $id, [
            'status' => 'final',
            'category' => [['coding' => [['system' => 'http://terminology.hl7.org/CodeSystem/observation-category', 'code' => $category]]]],
            'code' => $code,
            'subject' => self::ref('Patient', $patient->id),
            'effectiveDateTime' => $at,
        ] + $values);
    }

    private function condition(Patient $patient, string $id, string $text, string $category, ?int $visitId = null, ?CarbonInterface $at = null): void
    {
        $this->add('Condition', $id, [
            'category' => [['coding' => [['system' => 'http://terminology.hl7.org/CodeSystem/condition-category', 'code' => $category]]]],
            'code' => ['text' => $text],
            'subject' => self::ref('Patient', $patient->id),
            'encounter' => $visitId ? self::ref('Encounter', $visitId) : null,
            'recordedDate' => $at?->toIso8601String(),
        ]);
    }

    /** @return array<string, string>|null */
    private function doctor(?Doctor $doctor): ?array
    {
        if ($doctor === null) {
            return null;
        }

        $this->add('Practitioner', $doctor->id, [
            'name' => [self::name((string) $doctor->user?->name)],
            'qualification' => [['code' => ['text' => __('specialties.' . $doctor->specialty)]]],
        ]);

        return self::ref('Practitioner', $doctor->id);
    }

    /** @param array<string, mixed> $fields */
    private function add(string $type, int|string $id, array $fields): void
    {
        if (isset($this->added["{$type}/{$id}"])) {
            return;
        }

        $this->added["{$type}/{$id}"] = true;
        $this->entries[] = [
            'fullUrl' => config('app.url') . "/fhir/{$type}/{$id}",
            'resource' => ['resourceType' => $type, 'id' => (string) $id] + array_filter($fields, fn ($value) => $value !== null),
        ];
    }

    /** @return array<string, string> */
    private static function ref(string $type, int|string $id): array
    {
        return ['reference' => "{$type}/{$id}"];
    }

    /** @return array<string, mixed> */
    private static function name(string $full): array
    {
        $plain = trim((string) preg_replace('/^Dr\.\s*/u', '', $full));

        return array_filter(['text' => $full, 'family' => Str::afterLast($plain, ' '), 'given' => str_contains($plain, ' ') ? explode(' ', Str::beforeLast($plain, ' ')) : null]);
    }

    /** @return array<string, mixed> */
    private static function code(string $code, string $text): array
    {
        return ['coding' => [['system' => self::LOINC, 'code' => $code, 'display' => $text]], 'text' => $text];
    }

    /** @return array<string, mixed> */
    private static function quantity(?float $value, string $unit, string $code): array
    {
        return ['value' => $value, 'unit' => $unit, 'system' => self::UNITS, 'code' => $code];
    }
}
