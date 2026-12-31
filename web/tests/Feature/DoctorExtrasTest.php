<?php

namespace Tests\Feature;

use App\Models\Doctor;
use App\Models\Encounter;
use App\Models\Patient;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\Concerns\CreatesClinicData;
use Tests\TestCase;

class DoctorExtrasTest extends TestCase
{
    use CreatesClinicData, RefreshDatabase;

    private Doctor $doctor;

    protected function setUp(): void
    {
        parent::setUp();
        app()->setLocale('tr');
        Carbon::setTestNow('2027-03-10 12:00');
        $this->doctor = $this->makeDoctor(User::factory()->create(['role' => 'doctor', 'name' => 'Dr. Deneme']));
        $this->actingAs($this->doctor->user);
    }

    private function visit(string $name, string $at, string $status, ?Doctor $doctor = null): Patient
    {
        $patient = $this->makePatient(User::factory()->create(['role' => 'patient', 'name' => $name]));
        $this->makeAppointment($patient, $doctor ?? $this->doctor, $status)->update(['scheduled_at' => $at]);

        return $patient;
    }

    public function test_patients_not_seen_for_three_months_are_listed(): void
    {
        $this->visit('Eski Hasta', '2026-11-01 10:00', 'completed');
        $this->visit('Yeni Hasta', '2027-02-20 10:00', 'completed');
        $back = $this->visit('Donecek Hasta', '2026-11-02 10:00', 'completed');
        $this->makeAppointment($back, $this->doctor)->update(['scheduled_at' => '2027-03-20 10:00']);

        $this->get(route('doctor.patients', ['filter' => 'away']))->assertOk()
            ->assertViewHas('rows', fn ($rows) => $rows->map(fn ($row) => $row['patient']->user->name)->all() === ['Eski Hasta']);
    }

    public function test_the_panel_lists_recent_visits_without_a_note(): void
    {
        $this->visit('Notsuz Hasta', '2027-03-08 10:00', 'completed');
        $this->visit('Eski Notsuz', '2027-01-08 10:00', 'completed');
        $done = $this->visit('Notlu Hasta', '2027-03-08 11:00', 'completed');
        Encounter::create(['appointment_id' => $done->appointments()->value('id'), 'patient_id' => $done->id, 'doctor_id' => $this->doctor->id, 'chief_complaint' => 'a', 'diagnosis' => 'b']);

        $this->get(route('dashboard'))->assertOk()
            ->assertViewHas('withoutNote', fn ($visits) => $visits->map(fn ($visit) => $visit->patient->user->name)->all() === ['Notsuz Hasta']);
    }

    public function test_the_list_download_holds_only_the_doctors_own_visits(): void
    {
        $other = $this->makeDoctor($this->makeUser('doctor'), 'Dahiliye');
        $this->visit('Bugun Hasta', '2027-03-10 15:00', 'confirmed');
        $this->visit('Yarin Hasta', '2027-03-11 15:00', 'confirmed');
        $this->visit('Baska Doktorun', '2027-03-10 16:00', 'confirmed', $other);

        $all = $this->get(route('doctor.appointments.export'))->assertOk()->streamedContent();
        $this->assertStringContainsString('Bugun Hasta', $all);
        $this->assertStringContainsString('Yarin Hasta', $all);
        $this->assertStringNotContainsString('Baska Doktorun', $all);

        $today = $this->get(route('doctor.appointments.export', ['when' => 'today']))->streamedContent();
        $this->assertStringContainsString('Bugun Hasta', $today);
        $this->assertStringNotContainsString('Yarin Hasta', $today);

        $this->assertStringStartsWith('%PDF', $this->get(route('doctor.appointments.export-pdf', ['when' => 'today']))->assertOk()->getContent());
        $this->assertStringStartsWith('PK', $this->get(route('doctor.appointments.export-excel'))->assertOk()->getContent());

        foreach (['patient', 'staff', 'admin'] as $role) {
            $this->actingAs($this->makeUser($role))->get(route('doctor.appointments.export'))->assertForbidden();
        }
    }

    public function test_the_profile_shows_the_numbers_of_the_doctor(): void
    {
        $this->visit('Bir', '2027-03-08 10:00', 'completed');
        $this->visit('Iki', '2027-03-11 10:00', 'confirmed');

        $this->get(route('doctor.profile.show'))->assertOk()
            ->assertViewHas('total', 2)->assertViewHas('completed', 1)->assertViewHas('patients', 2)
            ->assertViewHas('week', fn ($week) => $week->pluck('value')->all() === [0, 1, 0, 0, 0, 0, 0])
            ->assertSee('Iki');
    }
}
