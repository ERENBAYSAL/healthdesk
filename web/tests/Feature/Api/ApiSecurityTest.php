<?php

namespace Tests\Feature\Api;

use App\Models\Appointment;
use App\Models\Doctor;
use App\Models\Invoice;
use App\Models\LabResult;
use App\Models\Patient;
use App\Models\Prescription;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ApiSecurityTest extends TestCase
{
    use RefreshDatabase;

    private int $seq = 0;

    private function user(string $role): User
    {
        return User::factory()->create(['role' => $role]);
    }

    private function patientFor(User $user, bool $sgk = false): Patient
    {
        $this->seq++;
        $data = [
            'user_id' => $user->id,
            'tc_no' => (string) (10000000000 + $this->seq),
            'birth_date' => '1990-01-01',
            'phone' => '5550000000',
            'organ_donor' => false,
            'has_sgk' => $sgk,
        ];

        $col = collect(Schema::getColumns('patients'))->firstWhere('name', 'reminder_preference');
        if ($col && ! $col['nullable'] && ($col['default'] ?? null) === null) {
            $data['reminder_preference'] = 'email';
        }

        return Patient::create($data);
    }

    private function doctorFor(User $user): Doctor
    {
        return Doctor::create(['user_id' => $user->id, 'specialty' => 'Kardiyoloji']);
    }

    private function appointment(Patient $patient, Doctor $doctor, string $status = 'confirmed'): Appointment
    {
        $this->seq++;

        return Appointment::create([
            'patient_id' => $patient->id,
            'doctor_id' => $doctor->id,
            'scheduled_at' => now()->addDays(2)->setTime(10, 0)->addMinutes(30 * $this->seq),
            'status' => $status,
        ]);
    }

    // ---------- Kayit ve oturum ----------

    public function test_register_ignores_client_supplied_role(): void
    {
        $response = $this->postJson('/api/register', [
            'name' => 'Test Kullanici',
            'email' => 'yeni@example.com',
            'password' => 'Zx7Qm2Kp9Lw',
            'role' => 'admin',
            'terms' => true,
        ]);

        $response->assertStatus(201)->assertJsonStructure(['user', 'token']);

        $user = User::where('email', 'yeni@example.com')->firstOrFail();
        $this->assertSame('patient', $user->role);
        $this->assertNotNull($user->terms_accepted_at);
    }

    public function test_register_rejects_weak_password_and_missing_terms(): void
    {
        $base = ['name' => 'Test Kullanici', 'email' => 'zayif@example.com'];

        $this->postJson('/api/register', $base + ['password' => '123456', 'terms' => true])->assertStatus(422);
        $this->postJson('/api/register', $base + ['password' => 'Zx7Qm2Kp9Lw'])->assertStatus(422);
        $this->assertSame(0, User::count());
    }

    public function test_api_tokens_expire(): void
    {
        $this->postJson('/api/register', [
            'name' => 'Test Kullanici',
            'email' => 'sure@example.com',
            'password' => 'Zx7Qm2Kp9Lw',
            'terms' => true,
        ])->assertStatus(201);

        $this->assertSame(1, DB::table('personal_access_tokens')->whereNotNull('expires_at')->count());
    }

    public function test_register_is_rate_limited(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/register', [])->assertStatus(422);
        }

        $this->postJson('/api/register', [])->assertStatus(429);
    }

    public function test_protected_endpoints_require_authentication(): void
    {
        $this->getJson('/api/doctors')->assertStatus(401);
        $this->patchJson('/api/invoices/1/pay')->assertStatus(401);
    }

    // ---------- Randevu durumu ----------

    public function test_patient_cannot_change_another_patients_appointment(): void
    {
        $doctor = $this->doctorFor($this->user('doctor'));
        $owner = $this->patientFor($this->user('patient'));
        $attackerUser = $this->user('patient');
        $this->patientFor($attackerUser);
        $appointment = $this->appointment($owner, $doctor);

        Sanctum::actingAs($attackerUser);
        $this->patchJson("/api/appointments/{$appointment->id}", ['status' => 'cancelled'])->assertStatus(403);

        $this->assertSame('confirmed', $appointment->fresh()->status);
    }

    public function test_patient_can_cancel_own_appointment_but_not_complete_it(): void
    {
        $doctor = $this->doctorFor($this->user('doctor'));
        $patientUser = $this->user('patient');
        $patient = $this->patientFor($patientUser);
        $appointment = $this->appointment($patient, $doctor);

        Sanctum::actingAs($patientUser);
        $this->patchJson("/api/appointments/{$appointment->id}", ['status' => 'completed'])->assertStatus(403);
        $this->assertSame('confirmed', $appointment->fresh()->status);

        $this->patchJson("/api/appointments/{$appointment->id}", ['status' => 'cancelled'])->assertStatus(200);
        $this->assertSame('cancelled', $appointment->fresh()->status);
    }

    public function test_only_the_appointments_doctor_or_admin_can_complete_it(): void
    {
        $docUser = $this->user('doctor');
        $doctor = $this->doctorFor($docUser);
        $otherDocUser = $this->user('doctor');
        $this->doctorFor($otherDocUser);
        $patient = $this->patientFor($this->user('patient'));
        $appointment = $this->appointment($patient, $doctor);

        Sanctum::actingAs($otherDocUser);
        $this->patchJson("/api/appointments/{$appointment->id}", ['status' => 'completed'])->assertStatus(403);
        $this->assertSame('confirmed', $appointment->fresh()->status);

        $this->travelTo($appointment->scheduled_at->copy()->addMinutes(5));

        Sanctum::actingAs($docUser);
        $this->patchJson("/api/appointments/{$appointment->id}", ['status' => 'completed'])->assertStatus(200);
        $this->assertSame('completed', $appointment->fresh()->status);

        Sanctum::actingAs($this->user('admin'));
        $this->patchJson("/api/appointments/{$appointment->id}", ['status' => 'cancelled'])->assertStatus(200);
    }

    // ---------- Recete ----------

    public function test_only_the_appointments_doctor_can_write_a_prescription(): void
    {
        $docUser = $this->user('doctor');
        $doctor = $this->doctorFor($docUser);
        $otherDocUser = $this->user('doctor');
        $this->doctorFor($otherDocUser);
        $patientUser = $this->user('patient');
        $patient = $this->patientFor($patientUser);
        $appointment = $this->appointment($patient, $doctor);
        $payload = [
            'appointment_id' => $appointment->id,
            'items' => [['medicine_name' => 'Parol', 'dosage' => 'Gunde 2']],
        ];

        Sanctum::actingAs($patientUser);
        $this->postJson('/api/prescriptions', $payload)->assertStatus(403);

        Sanctum::actingAs($otherDocUser);
        $this->postJson('/api/prescriptions', $payload)->assertStatus(403);
        $this->assertSame(0, Prescription::count());

        Sanctum::actingAs($docUser);
        $this->postJson('/api/prescriptions', $payload)->assertStatus(201);
        $this->assertSame(1, Prescription::count());
    }

    public function test_prescription_can_only_be_read_by_its_patient_doctor_or_admin(): void
    {
        $docUser = $this->user('doctor');
        $doctor = $this->doctorFor($docUser);
        $otherDocUser = $this->user('doctor');
        $this->doctorFor($otherDocUser);
        $patientUser = $this->user('patient');
        $patient = $this->patientFor($patientUser);
        $strangerUser = $this->user('patient');
        $this->patientFor($strangerUser);
        $appointment = $this->appointment($patient, $doctor);
        $prescription = Prescription::create(['appointment_id' => $appointment->id]);
        $prescription->items()->create(['medicine_name' => 'Parol', 'dosage' => 'Gunde 2']);
        $url = "/api/appointments/{$appointment->id}/prescription";

        Sanctum::actingAs($strangerUser);
        $this->getJson($url)->assertStatus(403);

        Sanctum::actingAs($otherDocUser);
        $this->getJson($url)->assertStatus(403);

        Sanctum::actingAs($patientUser);
        $this->getJson($url)->assertStatus(200);

        Sanctum::actingAs($docUser);
        $this->getJson($url)->assertStatus(200);

        Sanctum::actingAs($this->user('admin'));
        $this->getJson($url)->assertStatus(200);
    }

    // ---------- Tetkik ----------

    public function test_lab_result_requires_the_appointments_doctor_and_ignores_injected_fields(): void
    {
        $docUser = $this->user('doctor');
        $doctor = $this->doctorFor($docUser);
        $otherDocUser = $this->user('doctor');
        $this->doctorFor($otherDocUser);
        $patientUser = $this->user('patient');
        $patient = $this->patientFor($patientUser);
        $victim = $this->patientFor($this->user('patient'));
        $appointment = $this->appointment($patient, $doctor);
        $payload = [
            'appointment_id' => $appointment->id,
            'test_name' => 'Tam Kan Sayimi',
            'result' => 'Normal',
            'tested_at' => '2026-10-01',
            'patient_id' => $victim->id,
            'file_path' => 'lab-reports/baskasinin.pdf',
            'image_path' => 'images/lab-samples/mr.jpg',
        ];

        Sanctum::actingAs($patientUser);
        $this->postJson('/api/lab-results', $payload)->assertStatus(403);

        Sanctum::actingAs($otherDocUser);
        $this->postJson('/api/lab-results', $payload)->assertStatus(403);
        $this->assertSame(0, LabResult::count());

        Sanctum::actingAs($docUser);
        $this->postJson('/api/lab-results', $payload)->assertStatus(201);

        $lab = LabResult::firstOrFail();
        $this->assertSame($patient->id, $lab->patient_id);
        $this->assertSame($doctor->id, $lab->doctor_id);
        $this->assertNull($lab->file_path);
        $this->assertNull($lab->image_path);
    }

    // ---------- Fatura ----------

    public function test_doctors_cannot_issue_invoices_through_the_api_any_more(): void
    {
        $docUser = $this->user('doctor');
        $doctor = $this->doctorFor($docUser);
        $patient = $this->patientFor($this->user('patient'), true);
        $appointment = $this->appointment($patient, $doctor);

        Sanctum::actingAs($docUser);
        $this->postJson('/api/invoices', ['appointment_id' => $appointment->id, 'amount' => 450])->assertStatus(405);

        $this->assertSame(0, Invoice::count());
    }

    public function test_only_admin_can_mark_an_invoice_paid(): void
    {
        $doctor = $this->doctorFor($this->user('doctor'));
        $patientUser = $this->user('patient');
        $patient = $this->patientFor($patientUser);
        $appointment = $this->appointment($patient, $doctor);
        $invoice = Invoice::create([
            'appointment_id' => $appointment->id,
            'amount' => 450,
            'sgk_covered_amount' => 0,
            'patient_payable_amount' => 450,
            'status' => 'unpaid',
        ]);

        Sanctum::actingAs($patientUser);
        $this->patchJson("/api/invoices/{$invoice->id}/pay")->assertStatus(403);
        $this->assertSame('unpaid', $invoice->fresh()->status);

        Sanctum::actingAs($this->user('admin'));
        $this->patchJson("/api/invoices/{$invoice->id}/pay")->assertStatus(200);

        $this->assertSame('paid', $invoice->fresh()->status);
        $this->assertNotNull($invoice->fresh()->paid_at);
    }

    // ---------- Profiller ----------

    public function test_doctor_profile_requires_doctor_role_and_known_specialty(): void
    {
        $patientUser = $this->user('patient');
        $docUser = $this->user('doctor');

        Sanctum::actingAs($patientUser);
        $this->postJson('/api/doctor/profile', ['specialty' => 'Kardiyoloji'])->assertStatus(403);
        $this->assertSame(0, Doctor::count());

        Sanctum::actingAs($docUser);
        $this->postJson('/api/doctor/profile', ['specialty' => 'Hacker'])->assertStatus(422);
        $this->postJson('/api/doctor/profile', ['specialty' => 'Kardiyoloji'])->assertStatus(201);
        $this->assertSame(1, Doctor::count());
    }

    public function test_patient_profile_requires_patient_role(): void
    {
        $docUser = $this->user('doctor');
        $patientUser = $this->user('patient');
        $payload = ['tc_no' => '12345678901', 'birth_date' => '1990-01-01', 'phone' => '5550000000'];

        Sanctum::actingAs($docUser);
        $this->postJson('/api/patient/profile', $payload)->assertStatus(403);
        $this->assertSame(0, Patient::count());

        Sanctum::actingAs($patientUser);
        $this->postJson('/api/patient/profile', $payload)->assertStatus(201);
        $this->postJson('/api/patient/profile', $payload)->assertStatus(201);
        $this->assertSame(1, Patient::count());
    }

    public function test_doctor_list_does_not_expose_emails(): void
    {
        $docUser = $this->user('doctor');
        $this->doctorFor($docUser);

        Sanctum::actingAs($this->user('patient'));
        $response = $this->getJson('/api/doctors')->assertStatus(200);

        $this->assertStringNotContainsString($docUser->email, $response->getContent());
        $response->assertJsonFragment(['specialty' => 'Kardiyoloji']);
    }
}
