<?php

namespace Tests\Feature;

use App\Models\Doctor;
use App\Models\Invoice;
use App\Models\Patient;
use App\Models\Prescription;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesClinicData;
use Tests\TestCase;

class DataIntegrityTest extends TestCase
{
    use CreatesClinicData, RefreshDatabase;

    private function assertRejected(callable $insert, string $label): void
    {
        try {
            $insert();
        } catch (QueryException) {
            $this->addToAssertionCount(1);

            return;
        }

        $this->fail("{$label}: veritabani tekrar kaydi reddetmedi");
    }

    public function test_database_rejects_duplicate_relations(): void
    {
        $docUser = $this->makeUser('doctor');
        $doctor = $this->makeDoctor($docUser);
        $patientUser = $this->makeUser('patient');
        $patient = $this->makePatient($patientUser);
        $appointment = $this->makeAppointment($patient, $doctor, 'completed');

        $invoice = ['appointment_id' => $appointment->id, 'amount' => 100, 'sgk_covered_amount' => 0, 'patient_payable_amount' => 100, 'status' => 'unpaid'];
        Invoice::create($invoice);
        Prescription::create(['appointment_id' => $appointment->id]);

        $this->assertRejected(fn () => Doctor::create(['user_id' => $docUser->id, 'specialty' => 'Dahiliye']), 'doctors.user_id');
        $this->assertRejected(fn () => $this->makePatient($patientUser), 'patients.user_id');
        $this->assertRejected(fn () => Invoice::create($invoice), 'invoices.appointment_id');
        $this->assertRejected(fn () => Prescription::create(['appointment_id' => $appointment->id]), 'prescriptions.appointment_id');
    }

    public function test_web_prescription_cannot_be_written_twice(): void
    {
        $docUser = $this->makeUser('doctor');
        $doctor = $this->makeDoctor($docUser);
        $patient = $this->makePatient($this->makeUser('patient'));
        $appointment = $this->makeAppointment($patient, $doctor, 'completed');
        $url = route('prescriptions.store', $appointment);

        $this->actingAs($docUser)->post($url, ['medicine_name' => ['Parol'], 'dosage' => ['Gunde 2']])->assertRedirect(route('dashboard'));
        $this->assertSame(1, Prescription::count());

        $this->actingAs($docUser)->post($url, ['medicine_name' => ['Aspirin'], 'dosage' => ['Gunde 1']])->assertRedirect(route('dashboard'));
        $this->assertSame(1, Prescription::count());
        $this->assertSame('Parol', Prescription::firstOrFail()->items()->firstOrFail()->medicine_name);
    }

    public function test_prescription_with_mismatched_rows_is_rejected(): void
    {
        $docUser = $this->makeUser('doctor');
        $doctor = $this->makeDoctor($docUser);
        $patient = $this->makePatient($this->makeUser('patient'));
        $appointment = $this->makeAppointment($patient, $doctor, 'completed');

        $this->actingAs($docUser)->post(route('prescriptions.store', $appointment), [
            'medicine_name' => ['Parol', 'Aspirin'],
            'dosage' => ['Gunde 2'],
        ])->assertSessionHasErrors('dosage');

        $this->assertSame(0, Prescription::count());
    }

    public function test_second_patient_profile_creation_does_not_duplicate_the_patient(): void
    {
        $user = $this->makeUser('patient');
        $patient = $this->makePatient($user);

        $this->actingAs($user)->post(route('patient.profile.store'), [
            'tc_no' => '99999999999',
            'birth_date' => '1991-01-01',
            'phone' => '5551112233',
        ])->assertRedirect(route('patient.profile.edit'));

        $this->assertSame(1, Patient::count());
        $this->assertNotSame('99999999999', $patient->fresh()->tc_no);
    }

    public function test_profile_update_without_a_profile_redirects_instead_of_failing(): void
    {
        $user = $this->makeUser('patient');

        $this->actingAs($user)->patch(route('patient.profile.update'), [
            'tc_no' => '99999999999',
            'birth_date' => '1991-01-01',
            'phone' => '5551112233',
        ])->assertRedirect(route('patient.profile.create'));

        $this->assertSame(0, Patient::count());
    }
}
