<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Doctor;
use App\Models\Encounter;
use App\Models\Patient;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\Concerns\CreatesClinicData;
use Tests\TestCase;

class EncounterTest extends TestCase
{
    use CreatesClinicData, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        app()->setLocale('tr');
    }

    /** @return array{0: User, 1: Doctor, 2: Patient, 3: Appointment} */
    private function completed(): array
    {
        $docUser = $this->makeUser('doctor');
        $doctor = $this->makeDoctor($docUser);
        $patient = $this->makePatient($this->makeUser('patient'));
        $appointment = $this->makeAppointment($patient, $doctor, 'completed');

        return [$docUser, $doctor, $patient, $appointment];
    }

    private function payload(array $override = []): array
    {
        return array_merge([
            'chief_complaint' => 'Bas agrisi',
            'findings' => 'Norolojik muayene normal',
            'diagnosis' => 'Gerilim tipi bas agrisi',
            'plan' => 'Dinlenme ve kontrol',
        ], $override);
    }

    public function test_the_appointments_doctor_can_write_and_then_update_the_note(): void
    {
        [$docUser, $doctor, $patient, $appointment] = $this->completed();
        $this->actingAs($docUser);

        $this->put(route('encounters.save', $appointment), $this->payload())->assertRedirect(route('dashboard'));

        $note = Encounter::firstOrFail();
        $this->assertSame($appointment->id, $note->appointment_id);
        $this->assertSame($patient->id, $note->patient_id);
        $this->assertSame($doctor->id, $note->doctor_id);
        $this->assertSame('Gerilim tipi bas agrisi', $note->diagnosis);

        $this->put(route('encounters.save', $appointment), $this->payload(['diagnosis' => 'Migren']))->assertRedirect(route('dashboard'));

        $this->assertSame(1, Encounter::count());
        $this->assertSame('Migren', Encounter::firstOrFail()->diagnosis);
    }

    public function test_client_supplied_ownership_fields_are_ignored(): void
    {
        [$docUser, $doctor, $patient, $appointment] = $this->completed();

        $this->actingAs($docUser)->put(route('encounters.save', $appointment), $this->payload([
            'patient_id' => 99999,
            'doctor_id' => 99999,
            'appointment_id' => 99999,
        ]))->assertRedirect(route('dashboard'));

        $note = Encounter::firstOrFail();
        $this->assertSame($appointment->id, $note->appointment_id);
        $this->assertSame($patient->id, $note->patient_id);
        $this->assertSame($doctor->id, $note->doctor_id);
    }

    public function test_other_doctors_patients_and_admins_are_kept_out(): void
    {
        [, , , $appointment] = $this->completed();
        $edit = route('encounters.edit', $appointment);
        $save = route('encounters.save', $appointment);

        $otherDoctor = $this->makeUser('doctor');
        $this->makeDoctor($otherDoctor);
        $patientUser = $this->makeUser('patient');
        $this->makePatient($patientUser);

        foreach ([$otherDoctor, $patientUser, $this->makeUser('admin')] as $user) {
            $this->actingAs($user)->get($edit)->assertForbidden();
            $this->put($save, $this->payload())->assertForbidden();
        }

        $this->assertSame(0, Encounter::count());
    }

    public function test_guests_are_sent_to_the_login_page(): void
    {
        [, , , $appointment] = $this->completed();

        $this->get(route('encounters.edit', $appointment))->assertRedirect(route('login'));
        $this->put(route('encounters.save', $appointment), $this->payload())->assertRedirect(route('login'));
    }

    public function test_a_note_requires_a_completed_appointment(): void
    {
        $docUser = $this->makeUser('doctor');
        $doctor = $this->makeDoctor($docUser);
        $patient = $this->makePatient($this->makeUser('patient'));
        $appointment = $this->makeAppointment($patient, $doctor, 'confirmed');

        $this->actingAs($docUser)->get(route('encounters.edit', $appointment))->assertRedirect(route('dashboard'));
        $this->put(route('encounters.save', $appointment), $this->payload())
            ->assertRedirect(route('dashboard'))
            ->assertSessionHasErrors('encounter');

        $this->assertSame(0, Encounter::count());
    }

    public function test_complaint_and_diagnosis_are_required(): void
    {
        [$docUser, , , $appointment] = $this->completed();

        $this->actingAs($docUser)->put(route('encounters.save', $appointment), $this->payload(['chief_complaint' => '', 'diagnosis' => '']))
            ->assertSessionHasErrors(['chief_complaint', 'diagnosis']);

        $this->assertSame(0, Encounter::count());
    }

    public function test_the_note_is_locked_after_the_edit_window(): void
    {
        [$docUser, , , $appointment] = $this->completed();
        $this->actingAs($docUser);

        $this->put(route('encounters.save', $appointment), $this->payload())->assertRedirect(route('dashboard'));

        $this->travel(Encounter::EDIT_HOURS - 1)->hours();
        $this->put(route('encounters.save', $appointment), $this->payload(['diagnosis' => 'Guncel tani']))->assertRedirect(route('dashboard'));
        $this->assertSame('Guncel tani', Encounter::firstOrFail()->diagnosis);

        $this->travel(2)->hours();
        $this->put(route('encounters.save', $appointment), $this->payload(['diagnosis' => 'Gec tani']))
            ->assertRedirect(route('encounters.edit', $appointment))
            ->assertSessionHasErrors('encounter');
        $this->assertSame('Guncel tani', Encounter::firstOrFail()->diagnosis);

        $this->get(route('encounters.edit', $appointment))
            ->assertOk()
            ->assertSee(trans('clinical.encounter_locked', [], 'tr'));
    }

    public function test_completed_appointments_keep_their_record_actions_on_the_doctor_dashboard(): void
    {
        [$docUser, , , $appointment] = $this->completed();

        $this->withSession(['locale' => 'tr'])->actingAs($docUser)->get(route('dashboard'))
            ->assertOk()
            ->assertSee(route('lab-results.store', $appointment), false)
            ->assertSee(route('prescriptions.store', $appointment), false)
            ->assertSee(route('encounters.edit', $appointment), false)
            ->assertDontSee('<input type="hidden" name="status" value="cancelled">', false);
    }

    public function test_confirmed_appointments_keep_the_cancel_button_and_have_no_note_link(): void
    {
        $docUser = $this->makeUser('doctor');
        $doctor = $this->makeDoctor($docUser);
        $patient = $this->makePatient($this->makeUser('patient'));
        $appointment = $this->makeAppointment($patient, $doctor, 'confirmed');

        $this->withSession(['locale' => 'tr'])->actingAs($docUser)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('<input type="hidden" name="status" value="cancelled">', false)
            ->assertDontSee(route('encounters.edit', $appointment), false);
    }

    public function test_a_doctor_only_sees_their_own_notes_in_the_patient_history(): void
    {
        $docAUser = $this->makeUser('doctor');
        $docA = $this->makeDoctor($docAUser);
        $docB = $this->makeDoctor($this->makeUser('doctor'), 'Dahiliye');
        $patient = $this->makePatient($this->makeUser('patient'));
        $apA = $this->makeAppointment($patient, $docA, 'completed');
        $apB = $this->makeAppointment($patient, $docB, 'completed');

        Encounter::create(['appointment_id' => $apA->id, 'patient_id' => $patient->id, 'doctor_id' => $docA->id, 'chief_complaint' => 'Sikayet-A', 'diagnosis' => 'Tani-A']);
        Encounter::create(['appointment_id' => $apB->id, 'patient_id' => $patient->id, 'doctor_id' => $docB->id, 'chief_complaint' => 'Sikayet-B', 'diagnosis' => 'Tani-B']);

        $this->actingAs($docAUser)->get(route('doctor.patient-history', $patient))
            ->assertOk()
            ->assertSee('Tani-A')
            ->assertSee('Sikayet-A')
            ->assertDontSee('Tani-B')
            ->assertDontSee('Sikayet-B');
    }

    public function test_an_appointment_with_a_note_cannot_be_deleted_by_the_admin(): void
    {
        [, $doctor, $patient, $appointment] = $this->completed();
        Encounter::create(['appointment_id' => $appointment->id, 'patient_id' => $patient->id, 'doctor_id' => $doctor->id, 'chief_complaint' => 'x', 'diagnosis' => 'y']);

        $this->actingAs($this->makeUser('admin'))->delete(route('admin.appointments.destroy', $appointment))
            ->assertRedirect(route('admin.appointments'))
            ->assertSessionHas('status');

        $this->assertNotNull(Appointment::find($appointment->id));
        $this->assertSame(1, Encounter::count());
    }

    public function test_the_database_allows_only_one_note_per_appointment(): void
    {
        [, $doctor, $patient, $appointment] = $this->completed();
        $row = ['appointment_id' => $appointment->id, 'patient_id' => $patient->id, 'doctor_id' => $doctor->id, 'chief_complaint' => 'x', 'diagnosis' => 'y'];

        Encounter::create($row);

        $this->expectException(QueryException::class);
        Encounter::create($row);
    }
}
