<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Doctor;
use App\Models\Invoice;
use App\Models\Patient;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Lang;
use Tests\Concerns\CreatesClinicData;
use Tests\TestCase;

class AdminDeleteRulesTest extends TestCase
{
    use CreatesClinicData, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        app()->setLocale('tr');
    }

    private function blockedMessage(int $count): string
    {
        return trans('flash.delete_blocked_upcoming', ['count' => $count], 'tr');
    }

    public function test_a_doctor_with_upcoming_active_appointments_cannot_be_deleted(): void
    {
        $admin = $this->makeUser('admin');
        $docUser = $this->makeUser('doctor');
        $doctor = $this->makeDoctor($docUser);
        $patient = $this->makePatient($this->makeUser('patient'));
        $this->makeAppointment($patient, $doctor, 'confirmed');
        $this->makeAppointment($patient, $doctor, 'pending');

        $this->actingAs($admin)->delete(route('admin.doctors.destroy', $doctor))
            ->assertRedirect(route('admin.doctors'))
            ->assertSessionHasErrors(['delete' => $this->blockedMessage(2)]);

        $this->assertNotNull(Doctor::find($doctor->id));
        $this->assertNotNull(User::find($docUser->id));
    }

    public function test_a_patient_with_upcoming_active_appointments_cannot_be_deleted(): void
    {
        $admin = $this->makeUser('admin');
        $doctor = $this->makeDoctor($this->makeUser('doctor'));
        $patientUser = $this->makeUser('patient');
        $patient = $this->makePatient($patientUser);
        $this->makeAppointment($patient, $doctor, 'confirmed');

        $this->actingAs($admin)->delete(route('admin.patients.destroy', $patient))
            ->assertRedirect(route('admin.patients'))
            ->assertSessionHasErrors(['delete' => $this->blockedMessage(1)]);

        $this->assertNotNull(Patient::find($patient->id));
        $this->assertNotNull(User::find($patientUser->id));
    }

    public function test_appointments_that_do_not_count_do_not_block_the_deletion(): void
    {
        $admin = $this->makeUser('admin');
        $docUser = $this->makeUser('doctor');
        $doctor = $this->makeDoctor($docUser);
        $patient = $this->makePatient($this->makeUser('patient'));

        Appointment::create(['patient_id' => $patient->id, 'doctor_id' => $doctor->id, 'scheduled_at' => now()->subDay(), 'status' => 'confirmed']);
        $this->makeAppointment($patient, $doctor, 'cancelled');
        $this->makeAppointment($patient, $doctor, 'no_show');

        $this->actingAs($admin)->delete(route('admin.doctors.destroy', $doctor))
            ->assertRedirect(route('admin.doctors'))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('status', trans('flash.doctor_deleted', [], 'tr'));

        $this->assertNull(Doctor::find($doctor->id));
        $this->assertNotNull(Doctor::onlyTrashed()->find($doctor->id));

        $this->delete(route('admin.patients.destroy', $patient))
            ->assertRedirect(route('admin.patients'))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('status', trans('flash.patient_deleted', [], 'tr'));

        $this->assertNotNull(Patient::onlyTrashed()->find($patient->id));
    }

    public function test_cancelling_the_blocking_appointment_makes_the_deletion_possible(): void
    {
        $admin = $this->makeUser('admin');
        $doctor = $this->makeDoctor($this->makeUser('doctor'));
        $patient = $this->makePatient($this->makeUser('patient'));
        $appointment = $this->makeAppointment($patient, $doctor, 'confirmed');

        $this->actingAs($admin)->delete(route('admin.doctors.destroy', $doctor))->assertSessionHasErrors('delete');
        $this->assertNotNull(Doctor::find($doctor->id));

        $appointment->update(['status' => 'cancelled']);

        $this->delete(route('admin.doctors.destroy', $doctor))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('status', trans('flash.doctor_deleted', [], 'tr'));
        $this->assertNull(Doctor::find($doctor->id));
    }

    public function test_the_refusal_is_visible_on_both_list_pages(): void
    {
        $admin = $this->makeUser('admin');
        $doctor = $this->makeDoctor($this->makeUser('doctor'));
        $patient = $this->makePatient($this->makeUser('patient'));
        $this->makeAppointment($patient, $doctor, 'confirmed');

        $this->actingAs($admin)->followingRedirects()->delete(route('admin.doctors.destroy', $doctor))
            ->assertOk()
            ->assertSee($this->blockedMessage(1));

        $this->followingRedirects()->delete(route('admin.patients.destroy', $patient))
            ->assertOk()
            ->assertSee($this->blockedMessage(1));
    }

    public function test_the_payments_list_is_paginated(): void
    {
        $admin = $this->makeUser('admin');
        $doctor = $this->makeDoctor($this->makeUser('doctor'));
        $patient = $this->makePatient($this->makeUser('patient'));

        for ($i = 0; $i < 27; $i++) {
            $appointment = $this->makeAppointment($patient, $doctor, 'completed');
            Invoice::create([
                'appointment_id' => $appointment->id,
                'amount' => 100,
                'sgk_covered_amount' => 0,
                'patient_payable_amount' => 100,
                'status' => 'paid',
                'card_last_four' => '4242',
                'paid_at' => now()->subMinutes($i),
            ]);
        }

        $this->actingAs($admin)->get(route('admin.payments'))
            ->assertOk()
            ->assertViewHas('payments', fn ($p) => $p->count() === 25 && $p->total() === 27);

        $this->get(route('admin.payments', ['page' => 2]))
            ->assertViewHas('payments', fn ($p) => $p->count() === 2);
    }

    public function test_the_refusal_message_exists_in_every_language(): void
    {
        $missing = [];

        foreach (['tr', 'en', 'de', 'fr', 'ru', 'ar', 'es', 'it', 'zh', 'ja'] as $locale) {
            if (! Lang::hasForLocale('flash.delete_blocked_upcoming', $locale)) {
                $missing[] = $locale;
            }
        }

        $this->assertSame([], $missing, 'Eksik ceviri: ' . implode(', ', $missing));
    }
}
