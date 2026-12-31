<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Doctor;
use App\Models\Encounter;
use App\Models\Invoice;
use App\Models\LabResult;
use App\Models\Patient;
use App\Models\Prescription;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\CreatesClinicData;
use Tests\TestCase;

class PatientTimelineTest extends TestCase
{
    use CreatesClinicData, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        app()->setLocale('tr');
    }

    private function timeline(User $user, array $query = [])
    {
        return $this->withSession(['locale' => 'tr'])->actingAs($user->fresh())->get(route('medical-records.timeline', $query));
    }

    private function fullRecordSet(Patient $patient, Doctor $doctor, string $tag): void
    {
        $appointment = $this->makeAppointment($patient, $doctor, 'completed');

        Encounter::create(['appointment_id' => $appointment->id, 'patient_id' => $patient->id, 'doctor_id' => $doctor->id, 'chief_complaint' => 'x', 'diagnosis' => "{$tag}Tani"]);

        $prescription = Prescription::create(['appointment_id' => $appointment->id]);
        $prescription->items()->create(['medicine_name' => "{$tag}Ilac", 'dosage' => '1']);

        Invoice::create(['appointment_id' => $appointment->id, 'amount' => 555.55, 'sgk_covered_amount' => 0, 'patient_payable_amount' => 555.55, 'status' => 'unpaid']);

        LabResult::create(['patient_id' => $patient->id, 'doctor_id' => $doctor->id, 'appointment_id' => $appointment->id, 'test_name' => "{$tag}Tetkik", 'result' => 'Normal', 'tested_at' => now()->toDateString()]);
    }

    public function test_the_timeline_lists_every_record_type_newest_first(): void
    {
        $doctor = $this->makeDoctor(User::factory()->create(['role' => 'doctor', 'name' => 'Dr. Zaman']), 'Üroloji');
        $patientUser = $this->makeUser('patient');
        $patient = $this->makePatient($patientUser);
        $base = now()->startOfDay();

        $appointment = Appointment::create([
            'patient_id' => $patient->id,
            'doctor_id' => $doctor->id,
            'scheduled_at' => $base->copy()->subDays(10)->setTime(10, 0),
            'status' => 'no_show',
        ]);

        $this->travelTo($base->copy()->subDays(9)->setTime(12, 0));
        Encounter::create(['appointment_id' => $appointment->id, 'patient_id' => $patient->id, 'doctor_id' => $doctor->id, 'chief_complaint' => 'x', 'diagnosis' => 'Tani-T']);

        $this->travelTo($base->copy()->subDays(8)->setTime(12, 0));
        $prescription = Prescription::create(['appointment_id' => $appointment->id]);
        $prescription->items()->create(['medicine_name' => 'Ilac-T', 'dosage' => '1']);

        $this->travelTo($base->copy()->subDays(7)->setTime(12, 0));
        Invoice::create(['appointment_id' => $appointment->id, 'amount' => 777.77, 'sgk_covered_amount' => 0, 'patient_payable_amount' => 777.77, 'status' => 'unpaid']);
        $this->travelBack();

        LabResult::create(['patient_id' => $patient->id, 'doctor_id' => $doctor->id, 'appointment_id' => $appointment->id, 'test_name' => 'Tetkik-T', 'result' => 'Normal', 'tested_at' => $base->copy()->subDays(6)->toDateString()]);

        $html = $this->timeline($patientUser)->assertOk()->assertSee('Dr. Zaman')->getContent();

        $needles = ['Tetkik-T', '777.77', 'Ilac-T', 'Tani-T', 'hd-badge--no_show'];
        $positions = array_map(fn ($needle) => strpos($html, $needle), $needles);

        $this->assertNotContains(false, $positions, 'Her kayit turu listede gorunmeli: ' . json_encode(array_combine($needles, $positions)));

        $sorted = $positions;
        sort($sorted);
        $this->assertSame($sorted, $positions, 'Sira yeniden eskiye olmali (tetkik, fatura, recete, not, randevu)');
    }

    public function test_other_patients_events_are_never_shown(): void
    {
        $doctor = $this->makeDoctor($this->makeUser('doctor'));
        $patientUser = $this->makeUser('patient');
        $own = $this->makePatient($patientUser);
        $other = $this->makePatient($this->makeUser('patient'));

        $this->fullRecordSet($own, $doctor, 'Benim');
        $this->fullRecordSet($other, $doctor, 'Baska');

        $this->timeline($patientUser)->assertOk()
            ->assertSee('BenimTani')->assertSee('BenimIlac')->assertSee('BenimTetkik')
            ->assertDontSee('BaskaTani')->assertDontSee('BaskaIlac')->assertDontSee('BaskaTetkik');
    }

    public function test_doctors_admins_and_guests_cannot_open_it(): void
    {
        $doctorUser = $this->makeUser('doctor');
        $this->makeDoctor($doctorUser);

        $this->actingAs($doctorUser)->get(route('medical-records.timeline'))->assertForbidden();
        $this->actingAs($this->makeUser('admin'))->get(route('medical-records.timeline'))->assertForbidden();

        auth()->logout();
        $this->get(route('medical-records.timeline'))->assertRedirect(route('login'));
    }

    public function test_the_timeline_is_paginated_and_page_numbers_are_clamped(): void
    {
        $doctor = $this->makeDoctor($this->makeUser('doctor'));
        $patientUser = $this->makeUser('patient');
        $patient = $this->makePatient($patientUser);

        for ($i = 0; $i < 25; $i++) {
            $this->makeAppointment($patient, $doctor, 'confirmed');
        }

        $first = $this->timeline($patientUser)->assertOk()->assertViewHas('events', fn ($e) => $e->count() === 20);
        $this->assertStringContainsString('page=2', $first->getContent());
        $this->assertStringNotContainsString('page=0', $first->getContent());

        $second = $this->timeline($patientUser, ['page' => 2])->assertOk()->assertViewHas('events', fn ($e) => $e->count() === 5);
        $this->assertStringContainsString('page=1', $second->getContent());

        $this->timeline($patientUser, ['page' => 99])->assertViewHas('page', 2)->assertViewHas('events', fn ($e) => $e->count() === 5);
        $this->timeline($patientUser, ['page' => 0])->assertViewHas('page', 1);
    }

    public function test_the_empty_state_is_shown_with_and_without_a_patient_profile(): void
    {
        $withProfile = $this->makeUser('patient');
        $this->makePatient($withProfile);
        $withoutProfile = $this->makeUser('patient');

        foreach ([$withProfile, $withoutProfile] as $user) {
            $this->timeline($user)->assertOk()->assertSee(trans('records.timeline_empty', [], 'tr'));
        }
    }

    public function test_the_records_page_links_to_the_timeline(): void
    {
        $patientUser = $this->makeUser('patient');
        $this->makePatient($patientUser);

        $this->actingAs($patientUser)->get(route('medical-records'))
            ->assertOk()
            ->assertSee(route('medical-records.timeline'), false);
    }

    public function test_opening_the_timeline_clears_the_sidebar_count(): void
    {
        $doctor = $this->makeDoctor($this->makeUser('doctor'));
        $patientUser = $this->makeUser('patient');
        $patient = $this->makePatient($patientUser);
        $appointment = $this->makeAppointment($patient, $doctor, 'completed');
        Encounter::create(['appointment_id' => $appointment->id, 'patient_id' => $patient->id, 'doctor_id' => $doctor->id, 'chief_complaint' => 'x', 'diagnosis' => 'y']);

        $this->actingAs($patientUser)->get(route('dashboard'))->assertViewHas('medicalRecordsNotificationCount', 1);

        $this->get(route('medical-records.timeline'))->assertOk();

        $this->get(route('dashboard'))->assertViewHas('medicalRecordsNotificationCount', 0);
    }

    public function test_the_query_count_does_not_grow_with_the_number_of_records(): void
    {
        $doctor = $this->makeDoctor($this->makeUser('doctor'));
        $patientUser = $this->makeUser('patient');
        $patient = $this->makePatient($patientUser);

        $this->fullRecordSet($patient, $doctor, 'A');
        $few = $this->queriesFor($patientUser);

        for ($i = 0; $i < 4; $i++) {
            $this->fullRecordSet($patient, $doctor, 'B' . $i);
        }
        $many = $this->queriesFor($patientUser);

        $this->assertSame($few, $many, "Sorgu sayisi kayit sayisiyla artiyor: 1 kayit setinde {$few}, 5 kayit setinde {$many}");
    }

    private function queriesFor(User $user): int
    {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->timeline($user)->assertOk();
        $count = count(DB::getQueryLog());
        DB::disableQueryLog();

        return $count;
    }
}
