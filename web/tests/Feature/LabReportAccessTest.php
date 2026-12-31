<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Doctor;
use App\Models\LabResult;
use App\Models\Patient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\CreatesClinicData;
use Tests\TestCase;

class LabReportAccessTest extends TestCase
{
    use CreatesClinicData, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Storage::fake('public');
    }

    private function lab(Patient $patient, Doctor $doctor, Appointment $appointment, ?string $path = 'lab-reports/test.pdf'): LabResult
    {
        return LabResult::create([
            'patient_id' => $patient->id,
            'doctor_id' => $doctor->id,
            'appointment_id' => $appointment->id,
            'test_name' => 'Tam Kan Sayimi',
            'result' => 'Normal',
            'tested_at' => now()->toDateString(),
            'file_path' => $path,
            'file_original_name' => 'rapor.pdf',
        ]);
    }

    public function test_report_is_served_only_to_its_patient_creating_doctor_and_admin(): void
    {
        $docUser = $this->makeUser('doctor');
        $doctor = $this->makeDoctor($docUser);
        $otherDocUser = $this->makeUser('doctor');
        $this->makeDoctor($otherDocUser);
        $patientUser = $this->makeUser('patient');
        $patient = $this->makePatient($patientUser);
        $strangerUser = $this->makeUser('patient');
        $this->makePatient($strangerUser);
        $lab = $this->lab($patient, $doctor, $this->makeAppointment($patient, $doctor));
        Storage::disk('local')->put('lab-reports/test.pdf', '%PDF-1.4 demo');
        $url = route('lab-results.file', $lab);

        $this->get($url)->assertRedirect(route('login'));

        $this->actingAs($strangerUser)->get($url)->assertForbidden();
        $this->actingAs($otherDocUser)->get($url)->assertForbidden();

        foreach ([$patientUser, $docUser, $this->makeUser('admin')] as $allowed) {
            $response = $this->actingAs($allowed)->get($url);
            $response->assertOk();
            $this->assertSame('%PDF-1.4 demo', $response->streamedContent());
        }
    }

    public function test_missing_or_out_of_scope_files_return_404(): void
    {
        $doctor = $this->makeDoctor($this->makeUser('doctor'));
        $patientUser = $this->makeUser('patient');
        $patient = $this->makePatient($patientUser);
        $appointment = $this->makeAppointment($patient, $doctor);

        $noFile = $this->lab($patient, $doctor, $appointment, null);
        $outside = $this->lab($patient, $doctor, $appointment, 'secrets/notes.txt');
        $gone = $this->lab($patient, $doctor, $appointment, 'lab-reports/gone.pdf');
        Storage::disk('local')->put('secrets/notes.txt', 'gizli');

        $this->actingAs($patientUser);
        $this->get(route('lab-results.file', $noFile))->assertNotFound();
        $this->get(route('lab-results.file', $outside))->assertNotFound();
        $this->get(route('lab-results.file', $gone))->assertNotFound();
    }

    public function test_new_lab_reports_are_stored_on_the_private_disk(): void
    {
        $docUser = $this->makeUser('doctor');
        $doctor = $this->makeDoctor($docUser);
        $patient = $this->makePatient($this->makeUser('patient'));
        $appointment = $this->makeAppointment($patient, $doctor);

        $this->actingAs($docUser)->post(route('lab-results.store', $appointment), [
            'test_name' => 'EKG',
            'result' => 'Normal',
            'tested_at' => now()->toDateString(),
            'interpretation' => 'normal',
        ])->assertRedirect(route('dashboard'));

        $lab = LabResult::firstOrFail();
        $this->assertNotNull($lab->file_path);
        $this->assertStringStartsWith('lab-reports/', $lab->file_path);
        Storage::disk('local')->assertExists($lab->file_path);
        $this->assertSame([], Storage::disk('public')->allFiles('lab-reports'));
    }

    public function test_command_moves_existing_public_reports_and_can_be_repeated(): void
    {
        $doctor = $this->makeDoctor($this->makeUser('doctor'));
        $patient = $this->makePatient($this->makeUser('patient'));
        $appointment = $this->makeAppointment($patient, $doctor);

        $this->lab($patient, $doctor, $appointment, 'lab-reports/a.pdf');
        $this->lab($patient, $doctor, $appointment, 'lab-reports/gone.pdf');
        Storage::disk('public')->put('lab-reports/a.pdf', 'A');
        Storage::disk('public')->put('lab-reports/orphan.pdf', 'O');

        $this->artisan('lab-reports:make-private')->assertSuccessful();

        $this->assertSame('A', Storage::disk('local')->get('lab-reports/a.pdf'));
        $this->assertSame('O', Storage::disk('local')->get('lab-reports/orphan.pdf'));
        $this->assertSame([], Storage::disk('public')->allFiles('lab-reports'));

        $this->artisan('lab-reports:make-private')->assertSuccessful();
        $this->assertSame('A', Storage::disk('local')->get('lab-reports/a.pdf'));
    }
}
