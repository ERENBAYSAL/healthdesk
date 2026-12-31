<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Invoice;
use App\Models\LabResult;
use App\Models\Prescription;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\CreatesClinicData;
use Tests\TestCase;

class ClinicalRecordRulesTest extends TestCase
{
    use CreatesClinicData, RefreshDatabase;

    private const BLOCKED = ['pending', 'cancelled', 'no_show'];

    private const ALLOWED = ['confirmed', 'completed'];

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        Storage::fake('local');
        Storage::fake('public');
        app()->setLocale('tr');
    }

    /** @return array{0: User, 1: Appointment} */
    private function doctorAndAppointment(string $status): array
    {
        $docUser = $this->makeUser('doctor');
        $doctor = $this->makeDoctor($docUser);
        $patient = $this->makePatient($this->makeUser('patient'));

        return [$docUser, $this->makeAppointment($patient, $doctor, $status)];
    }

    /** @return array<string, array<string, mixed>> */
    private function webPayloads(): array
    {
        return [
            'prescriptions.store' => ['medicine_name' => ['Parol'], 'dosage' => ['Gunde 2']],
            'lab-results.store' => ['test_name' => 'EKG', 'result' => 'Normal', 'tested_at' => now()->toDateString()],
        ];
    }

    private function recordCount(): int
    {
        return Prescription::count() + Invoice::count() + LabResult::count();
    }

    public function test_web_records_are_refused_for_appointments_that_are_not_active(): void
    {
        foreach (self::BLOCKED as $status) {
            [$docUser, $appointment] = $this->doctorAndAppointment($status);
            $this->actingAs($docUser);

            foreach ($this->webPayloads() as $route => $payload) {
                $this->post(route($route, $appointment), $payload)
                    ->assertRedirect(route('dashboard'))
                    ->assertSessionHasErrors('records');
            }

            foreach (['prescriptions.create', 'lab-results.create'] as $route) {
                $this->get(route($route, $appointment))->assertRedirect(route('dashboard'));
            }
        }

        $this->assertSame(0, $this->recordCount());
    }

    public function test_web_records_are_accepted_for_confirmed_and_completed_appointments(): void
    {
        foreach (self::ALLOWED as $status) {
            [$docUser, $appointment] = $this->doctorAndAppointment($status);
            $this->actingAs($docUser);

            $this->post(route('prescriptions.store', $appointment), ['medicine_name' => ['Parol'], 'dosage' => ['Gunde 2']])
                ->assertRedirect(route('dashboard'))
                ->assertSessionHasNoErrors();
        }

        $this->assertSame(2, Prescription::count());
        $this->assertSame(0, Invoice::count());
    }

    public function test_a_foreign_doctor_or_a_patient_gets_403_not_a_status_message(): void
    {
        [, $appointment] = $this->doctorAndAppointment('cancelled');

        $otherDoctor = $this->makeUser('doctor');
        $this->makeDoctor($otherDoctor);
        $patientUser = $this->makeUser('patient');
        $this->makePatient($patientUser);

        foreach ($this->webPayloads() as $route => $payload) {
            $this->actingAs($otherDoctor)->post(route($route, $appointment), $payload)->assertForbidden();
            $this->actingAs($patientUser)->post(route($route, $appointment), $payload)->assertForbidden();
        }

        $this->assertSame(0, $this->recordCount());
    }

    public function test_the_api_refuses_records_for_appointments_that_are_not_active(): void
    {
        foreach (self::BLOCKED as $status) {
            [$docUser, $appointment] = $this->doctorAndAppointment($status);
            Sanctum::actingAs($docUser);

            $this->postJson('/api/prescriptions', [
                'appointment_id' => $appointment->id,
                'items' => [['medicine_name' => 'Parol', 'dosage' => 'Gunde 2']],
            ])->assertStatus(422)->assertJsonFragment(['message' => trans('flash.records_not_allowed')]);

            $this->postJson('/api/lab-results', [
                'appointment_id' => $appointment->id,
                'test_name' => 'EKG',
                'result' => 'Normal',
                'tested_at' => '2026-10-01',
            ])->assertStatus(422);
        }

        $this->assertSame(0, $this->recordCount());
    }

    public function test_only_the_appointments_own_doctor_passes_the_policy(): void
    {
        [$docUser, $appointment] = $this->doctorAndAppointment('confirmed');
        $otherDoctor = $this->makeUser('doctor');
        $this->makeDoctor($otherDoctor);
        $patientUser = $this->makeUser('patient');
        $this->makePatient($patientUser);
        $admin = $this->makeUser('admin');

        $this->assertTrue(Gate::forUser($docUser)->allows('manageRecords', $appointment));

        foreach ([$otherDoctor, $patientUser, $admin] as $user) {
            $this->assertFalse(Gate::forUser($user)->allows('manageRecords', $appointment));
        }
    }

    public function test_the_model_knows_which_statuses_accept_records(): void
    {
        foreach (self::ALLOWED as $status) {
            $this->assertTrue((new Appointment(['status' => $status]))->acceptsClinicalRecords(), $status);
        }

        foreach (self::BLOCKED as $status) {
            $this->assertFalse((new Appointment(['status' => $status]))->acceptsClinicalRecords(), $status);
        }
    }

    public function test_the_refusal_message_exists_in_every_language(): void
    {
        $missing = [];

        foreach (['tr', 'en', 'de', 'fr', 'ru', 'ar', 'es', 'it', 'zh', 'ja'] as $locale) {
            if (! Lang::hasForLocale('flash.records_not_allowed', $locale)) {
                $missing[] = $locale;
            }
        }

        $this->assertSame([], $missing, 'Eksik ceviri: ' . implode(', ', $missing));
    }
}
