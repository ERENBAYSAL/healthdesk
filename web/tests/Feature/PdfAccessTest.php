<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\Prescription;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesClinicData;
use Tests\TestCase;

class PdfAccessTest extends TestCase
{
    use CreatesClinicData, RefreshDatabase;

    /** @return array{0: User, 1: Prescription, 2: Invoice} */
    private function records(): array
    {
        $patientUser = $this->makeUser('patient');
        $patient = $this->makePatient($patientUser);
        $doctor = $this->makeDoctor($this->makeUser('doctor'));
        $appointment = $this->makeAppointment($patient, $doctor, 'completed');

        $prescription = Prescription::create(['appointment_id' => $appointment->id, 'notes' => 'Bol su icin']);
        $prescription->items()->create(['medicine_name' => 'Parol', 'dosage' => 'Gunde 2']);

        $invoice = Invoice::create([
            'appointment_id' => $appointment->id,
            'amount' => 450,
            'sgk_covered_amount' => 0,
            'patient_payable_amount' => 450,
            'status' => 'unpaid',
        ]);

        return [$patientUser, $prescription, $invoice];
    }

    public function test_patient_downloads_own_prescription_and_invoice_as_pdf(): void
    {
        [$patientUser, $prescription, $invoice] = $this->records();

        foreach ([route('prescriptions.pdf', $prescription), route('invoices.pdf', $invoice)] as $url) {
            $response = $this->actingAs($patientUser)->get($url)->assertOk();

            $this->assertStringContainsString('application/pdf', (string) $response->headers->get('content-type'));
            $this->assertStringStartsWith('%PDF', (string) $response->getContent());
        }
    }

    public function test_other_patients_doctors_and_admins_cannot_download(): void
    {
        [, $prescription, $invoice] = $this->records();

        $strangerUser = $this->makeUser('patient');
        $this->makePatient($strangerUser);
        $doctorUser = $this->makeUser('doctor');
        $this->makeDoctor($doctorUser);
        $adminUser = $this->makeUser('admin');

        foreach ([route('prescriptions.pdf', $prescription), route('invoices.pdf', $invoice)] as $url) {
            foreach ([$strangerUser, $doctorUser, $adminUser] as $user) {
                $this->actingAs($user)->get($url)->assertForbidden();
            }
        }
    }

    public function test_guests_are_sent_to_the_login_page(): void
    {
        [, $prescription, $invoice] = $this->records();

        $this->get(route('prescriptions.pdf', $prescription))->assertRedirect(route('login'));
        $this->get(route('invoices.pdf', $invoice))->assertRedirect(route('login'));
    }
}
