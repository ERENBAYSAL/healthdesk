<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Invoice;
use App\Models\LabResult;
use App\Models\Prescription;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesClinicData;
use Tests\TestCase;

class AdminOperationsTest extends TestCase
{
    use CreatesClinicData, RefreshDatabase;

    private function invoiceFor(Appointment $appointment, string $status = 'unpaid'): Invoice
    {
        return Invoice::create([
            'appointment_id' => $appointment->id,
            'amount' => 450,
            'sgk_covered_amount' => 0,
            'patient_payable_amount' => 450,
            'status' => $status,
        ]);
    }

    public function test_non_admins_cannot_use_admin_routes(): void
    {
        $doctor = $this->makeDoctor($this->makeUser('doctor'));
        $patient = $this->makePatient($this->makeUser('patient'));
        $appointment = $this->makeAppointment($patient, $doctor, 'completed');
        $pages = ['admin.dashboard', 'admin.patients', 'admin.doctors', 'admin.appointments', 'admin.payments', 'admin.trash',
            'admin.patients.export', 'admin.doctors.export', 'admin.appointments.export'];

        foreach (['patient', 'doctor'] as $role) {
            $this->actingAs($this->makeUser($role));
            foreach ($pages as $name) {
                $this->get(route($name))->assertForbidden();
            }
            $this->delete(route('admin.appointments.destroy', $appointment))->assertForbidden();
        }

        $this->assertNotNull(Appointment::find($appointment->id));
    }

    public function test_marking_paid_sets_paid_at_and_is_idempotent(): void
    {
        $doctor = $this->makeDoctor($this->makeUser('doctor'));
        $patient = $this->makePatient($this->makeUser('patient'));
        $invoice = $this->invoiceFor($this->makeAppointment($patient, $doctor, 'completed'));

        $this->actingAs($this->makeUser('admin'))
            ->patch(route('admin.invoices.markPaid', $invoice))
            ->assertRedirect(route('admin.appointments'));

        $first = $invoice->fresh()->paid_at;
        $this->assertSame('paid', $invoice->fresh()->status);
        $this->assertNotNull($first);

        $this->travel(10)->minutes();
        $this->patch(route('admin.invoices.markPaid', $invoice))->assertRedirect(route('admin.appointments'));
        $this->assertTrue($invoice->fresh()->paid_at->equalTo($first));
    }

    public function test_appointment_with_clinical_or_financial_records_cannot_be_deleted(): void
    {
        $admin = $this->makeUser('admin');
        $doctor = $this->makeDoctor($this->makeUser('doctor'));
        $patient = $this->makePatient($this->makeUser('patient'));

        foreach (['invoice', 'prescription', 'lab'] as $kind) {
            $appointment = $this->makeAppointment($patient, $doctor, 'completed');
            match ($kind) {
                'invoice' => $this->invoiceFor($appointment),
                'prescription' => Prescription::create(['appointment_id' => $appointment->id]),
                'lab' => LabResult::create([
                    'patient_id' => $patient->id,
                    'doctor_id' => $doctor->id,
                    'appointment_id' => $appointment->id,
                    'test_name' => 'EKG',
                    'result' => 'Normal',
                    'tested_at' => now()->toDateString(),
                ]),
            };

            $this->actingAs($admin)->delete(route('admin.appointments.destroy', $appointment))
                ->assertRedirect(route('admin.appointments'))
                ->assertSessionHas('status');

            $this->assertNotNull(Appointment::find($appointment->id), "{$kind} kaydi olan randevu silindi");
        }

        $this->assertSame(1, Invoice::count());
        $this->assertSame(1, Prescription::count());
        $this->assertSame(1, LabResult::count());
    }

    public function test_appointment_without_records_is_deleted(): void
    {
        $admin = $this->makeUser('admin');
        $doctor = $this->makeDoctor($this->makeUser('doctor'));
        $patient = $this->makePatient($this->makeUser('patient'));
        $appointment = $this->makeAppointment($patient, $doctor, 'completed');

        $this->actingAs($admin)->delete(route('admin.appointments.destroy', $appointment))
            ->assertRedirect(route('admin.appointments'));

        $this->assertNull(Appointment::find($appointment->id));
    }

    public function test_admin_edit_accepts_no_show_and_reports_slot_conflicts(): void
    {
        $admin = $this->makeUser('admin');
        $doctor = $this->makeDoctor($this->makeUser('doctor'));
        $a = $this->makeAppointment($this->makePatient($this->makeUser('patient')), $doctor, 'confirmed');
        $b = $this->makeAppointment($this->makePatient($this->makeUser('patient')), $doctor, 'confirmed');
        $url = route('admin.appointments.update', $a);

        $this->actingAs($admin)
            ->patch($url, ['status' => 'no_show', 'scheduled_at' => $a->scheduled_at->format('Y-m-d H:i:s')])
            ->assertRedirect(route('admin.appointments'));
        $this->assertSame('no_show', $a->fresh()->status);

        $before = $a->fresh()->scheduled_at;
        $this->patch($url, ['status' => 'confirmed', 'scheduled_at' => $b->scheduled_at->format('Y-m-d H:i:s')])
            ->assertSessionHasErrors('scheduled_at');
        $this->assertTrue($a->fresh()->scheduled_at->equalTo($before));
    }

    public function test_exports_start_with_a_bom_and_neutralize_spreadsheet_formulas(): void
    {
        $admin = $this->makeUser('admin');
        foreach (['=SUM(1+1)', '@evil'] as $name) {
            $this->makePatient(User::factory()->create(['role' => 'patient', 'name' => $name]));
        }

        $content = $this->actingAs($admin)->get(route('admin.patients.export'))->assertOk()->streamedContent();

        $this->assertStringStartsWith("\xEF\xBB\xBF", $content);
        $this->assertStringContainsString("'=SUM(1+1);", $content);
        $this->assertStringContainsString("'@evil;", $content);
        $this->assertStringNotContainsString("\n=SUM(1+1)", $content);
        $this->assertStringNotContainsString("\n@evil", $content);
    }

    public function test_appointment_export_applies_status_and_search_together(): void
    {
        $admin = $this->makeUser('admin');
        $alfa = $this->makeDoctor(User::factory()->create(['role' => 'doctor', 'name' => 'Dr. Alfa']));
        $beta = $this->makeDoctor(User::factory()->create(['role' => 'doctor', 'name' => 'Dr. Beta']), 'Dahiliye');
        $patient = $this->makePatient(User::factory()->create(['role' => 'patient', 'name' => 'Hasta Bir']));
        $this->makeAppointment($patient, $alfa, 'completed');
        $this->makeAppointment($patient, $beta, 'confirmed');

        $both = $this->actingAs($admin)
            ->get(route('admin.appointments.export', ['status' => 'completed', 'search' => 'Alfa']))
            ->streamedContent();
        $this->assertStringContainsString('Dr. Alfa', $both);
        $this->assertStringNotContainsString('Dr. Beta', $both);

        $none = $this->get(route('admin.appointments.export', ['status' => 'completed', 'search' => 'Beta']))->streamedContent();
        $this->assertStringNotContainsString('Dr. Beta', $none);
        $this->assertStringNotContainsString('Dr. Alfa', $none);
    }
}
