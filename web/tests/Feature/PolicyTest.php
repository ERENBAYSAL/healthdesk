<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Invoice;
use App\Models\LabResult;
use App\Models\Prescription;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\Concerns\CreatesClinicData;
use Tests\TestCase;

class PolicyTest extends TestCase
{
    use CreatesClinicData, RefreshDatabase;

    /** @return array<string, User|Appointment> */
    private function world(string $status = 'completed'): array
    {
        $owner = $this->makeUser('patient');
        $patient = $this->makePatient($owner);
        $doctorUser = $this->makeUser('doctor');
        $doctor = $this->makeDoctor($doctorUser);
        $stranger = $this->makeUser('patient');
        $this->makePatient($stranger);
        $otherDoctor = $this->makeUser('doctor');
        $this->makeDoctor($otherDoctor, 'Dahiliye');

        return [
            'owner' => $owner,
            'doctor' => $doctorUser,
            'strangerPatient' => $stranger,
            'otherDoctor' => $otherDoctor,
            'admin' => $this->makeUser('admin'),
            'appointment' => $this->makeAppointment($patient, $doctor, $status),
        ];
    }

    private function allows(User $user, string $ability, $model): bool
    {
        return Gate::forUser($user->fresh())->allows($ability, $model);
    }

    public function test_the_invoice_policy_allows_only_the_owning_patient(): void
    {
        $w = $this->world();
        $invoice = Invoice::create([
            'appointment_id' => $w['appointment']->id,
            'amount' => 100,
            'sgk_covered_amount' => 0,
            'patient_payable_amount' => 100,
            'status' => 'unpaid',
        ]);

        foreach (['pay', 'view'] as $ability) {
            $this->assertTrue($this->allows($w['owner'], $ability, $invoice), "sahibi hasta: {$ability}");

            foreach (['doctor', 'strangerPatient', 'otherDoctor', 'admin'] as $who) {
                $this->assertFalse($this->allows($w[$who], $ability, $invoice), "{$who}: {$ability}");
            }
        }
    }

    public function test_the_prescription_policy_allows_only_the_owning_patient(): void
    {
        $w = $this->world();
        $prescription = Prescription::create(['appointment_id' => $w['appointment']->id]);

        $this->assertTrue($this->allows($w['owner'], 'view', $prescription));

        foreach (['doctor', 'strangerPatient', 'otherDoctor', 'admin'] as $who) {
            $this->assertFalse($this->allows($w[$who], 'view', $prescription), $who);
        }
    }

    public function test_the_lab_result_policy_matrix(): void
    {
        $w = $this->world();
        $lab = LabResult::create([
            'patient_id' => $w['appointment']->patient_id,
            'doctor_id' => $w['appointment']->doctor_id,
            'appointment_id' => $w['appointment']->id,
            'test_name' => 'EKG',
            'result' => 'Normal',
            'tested_at' => now()->toDateString(),
        ]);

        foreach (['owner', 'doctor', 'admin'] as $who) {
            $this->assertTrue($this->allows($w[$who], 'view', $lab), $who);
        }

        foreach (['strangerPatient', 'otherDoctor'] as $who) {
            $this->assertFalse($this->allows($w[$who], 'view', $lab), $who);
        }
    }
}
