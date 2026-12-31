<?php

namespace Tests\Feature;

use App\Mail\InvoiceCreatedMail;
use App\Models\Appointment;
use App\Models\AuditLog;
use App\Models\Doctor;
use App\Models\Invoice;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\CreatesClinicData;
use Tests\TestCase;

class AutoInvoiceTest extends TestCase
{
    use CreatesClinicData, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        app()->setLocale('tr');
    }

    /** @return array{0: User, 1: User, 2: Appointment} doktor, hasta, randevu */
    private function scene(float $fee = 450, bool $sgk = false, string $status = 'confirmed'): array
    {
        $docUser = $this->makeUser('doctor');
        $doctor = $this->makeDoctor($docUser);
        $doctor->forceFill(['consultation_fee' => $fee])->save();

        $patientUser = $this->makeUser('patient');
        $patient = $this->makePatient($patientUser);
        $patient->forceFill(['has_sgk' => $sgk])->save();

        return [$docUser, $patientUser, $this->makeAppointment($patient, $doctor, $status)];
    }

    private function complete(User $docUser, Appointment $appointment): void
    {
        $this->travelTo($appointment->scheduled_at->copy()->addMinutes(5));

        $this->actingAs($docUser)->patch(route('appointments.updateStatus', $appointment), ['status' => 'completed'])
            ->assertRedirect(route('dashboard'));
    }

    public function test_completing_an_appointment_creates_the_invoice_from_the_doctors_fee(): void
    {
        [$docUser, , $appointment] = $this->scene(450, false);

        $this->complete($docUser, $appointment);

        $invoice = Invoice::where('appointment_id', $appointment->id)->firstOrFail();
        $this->assertSame(450.0, (float) $invoice->amount);
        $this->assertSame(0.0, (float) $invoice->sgk_covered_amount);
        $this->assertSame(450.0, (float) $invoice->patient_payable_amount);
        $this->assertSame('unpaid', $invoice->status);
    }

    public function test_the_sgk_share_is_applied_for_insured_patients(): void
    {
        [$docUser, , $appointment] = $this->scene(450, true);

        $this->complete($docUser, $appointment);

        $invoice = Invoice::where('appointment_id', $appointment->id)->firstOrFail();
        $this->assertSame(315.0, (float) $invoice->sgk_covered_amount);
        $this->assertSame(135.0, (float) $invoice->patient_payable_amount);
    }

    public function test_the_patient_gets_the_invoice_email(): void
    {
        [$docUser, $patientUser, $appointment] = $this->scene();

        $this->complete($docUser, $appointment);

        Mail::assertQueued(InvoiceCreatedMail::class, 1);
        Mail::assertQueued(InvoiceCreatedMail::class, fn ($mail) => $mail->hasTo($patientUser->email));
    }

    public function test_completing_through_the_api_creates_the_invoice_too(): void
    {
        [$docUser, , $appointment] = $this->scene(600);
        $this->travelTo($appointment->scheduled_at->copy()->addMinutes(5));

        Sanctum::actingAs($docUser);
        $this->patchJson("/api/appointments/{$appointment->id}", ['status' => 'completed'])->assertOk();

        $this->assertSame(600.0, (float) Invoice::where('appointment_id', $appointment->id)->firstOrFail()->amount);
    }

    public function test_an_existing_invoice_is_left_alone(): void
    {
        [$docUser, , $appointment] = $this->scene(450);
        Invoice::create(['appointment_id' => $appointment->id, 'amount' => 999, 'sgk_covered_amount' => 0, 'patient_payable_amount' => 999, 'status' => 'unpaid']);

        $this->complete($docUser, $appointment);

        $this->assertSame(1, Invoice::where('appointment_id', $appointment->id)->count());
        $this->assertSame(999.0, (float) Invoice::where('appointment_id', $appointment->id)->first()->amount);
        Mail::assertNotQueued(InvoiceCreatedMail::class);
    }

    public function test_a_zero_fee_creates_no_invoice(): void
    {
        [$docUser, , $appointment] = $this->scene(0);

        $this->complete($docUser, $appointment);

        $this->assertSame('completed', $appointment->fresh()->status);
        $this->assertDatabaseCount('invoices', 0);
    }

    public function test_cancelled_and_missed_appointments_create_no_invoice(): void
    {
        [$docUser, , $cancelled] = $this->scene();
        $this->actingAs($docUser)->patch(route('appointments.updateStatus', $cancelled), ['status' => 'cancelled'])
            ->assertRedirect(route('dashboard'));

        [$docUser2, , $missed] = $this->scene();
        $this->travelTo($missed->scheduled_at->copy()->addMinutes(5));
        $this->actingAs($docUser2)->patch(route('appointments.updateStatus', $missed), ['status' => 'no_show'])
            ->assertRedirect(route('dashboard'));

        $this->assertDatabaseCount('invoices', 0);
    }

    public function test_a_failing_invoice_never_blocks_the_completion(): void
    {
        Log::spy();
        [$docUser, , $appointment] = $this->scene();

        Invoice::creating(function () {
            throw new \RuntimeException('fatura servisi kapali');
        });

        try {
            $this->complete($docUser, $appointment);
        } finally {
            Invoice::flushEventListeners();
        }

        $this->assertSame('completed', $appointment->fresh()->status);
        $this->assertDatabaseCount('invoices', 0);
        Log::shouldHaveReceived('error');
    }

    public function test_the_automatic_invoice_is_audited_with_the_doctor_as_actor(): void
    {
        [$docUser, , $appointment] = $this->scene();

        $this->complete($docUser, $appointment);

        $log = AuditLog::where('subject_type', 'invoice')->where('action', 'created')->firstOrFail();
        $this->assertSame($docUser->id, (int) $log->user_id);
        $this->assertSame('doctor', $log->actor_role);
    }

    public function test_appointments_created_as_completed_do_not_get_an_invoice(): void
    {
        $this->scene(450, false, 'completed');

        $this->assertDatabaseCount('invoices', 0);
    }

    public function test_new_doctors_start_with_the_default_fee(): void
    {
        $doctor = $this->makeDoctor($this->makeUser('doctor'));

        $this->assertSame(500.0, $doctor->fresh()->consultation_fee);
    }

    public function test_the_demo_doctors_have_specialty_based_fees(): void
    {
        $this->seed(DemoSeeder::class);

        $this->assertSame(450.0, Doctor::find(3)->consultation_fee);
        $this->assertSame(600.0, Doctor::find(11)->consultation_fee);
        $this->assertSame(700.0, Doctor::find(13)->consultation_fee);
        $this->assertSame(0, Doctor::where('consultation_fee', '<=', 0)->count());
    }
}
