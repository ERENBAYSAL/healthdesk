<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesClinicData;
use Tests\TestCase;

class AdminListingTest extends TestCase
{
    use CreatesClinicData, RefreshDatabase;

    public function test_appointment_list_applies_status_and_search_together(): void
    {
        $admin = $this->makeUser('admin');
        $alfa = $this->makeDoctor(User::factory()->create(['role' => 'doctor', 'name' => 'Dr. Alfa']));
        $beta = $this->makeDoctor(User::factory()->create(['role' => 'doctor', 'name' => 'Dr. Beta']), 'Dahiliye');
        $patient = $this->makePatient(User::factory()->create(['role' => 'patient', 'name' => 'Hasta Bir']));
        $done = $this->makeAppointment($patient, $alfa, 'completed');
        $this->makeAppointment($patient, $beta, 'confirmed');

        $rows = $this->actingAs($admin)
            ->get(route('admin.appointments', ['status' => 'completed', 'search' => 'Alfa']))
            ->assertOk()->viewData('appointments');
        $this->assertSame([$done->id], $rows->pluck('id')->all());

        $none = $this->get(route('admin.appointments', ['status' => 'completed', 'search' => 'Beta']))
            ->assertOk()->viewData('appointments');
        $this->assertCount(0, $none);
    }

    public function test_edit_form_keeps_no_show_selected(): void
    {
        $admin = $this->makeUser('admin');
        $doctor = $this->makeDoctor($this->makeUser('doctor'));
        $patient = $this->makePatient($this->makeUser('patient'));
        $appointment = $this->makeAppointment($patient, $doctor, 'no_show');

        $this->actingAs($admin)->get(route('admin.appointments.edit', $appointment))
            ->assertOk()
            ->assertSee('<option value="no_show" selected', false);
    }

    public function test_a_cancelled_slot_can_be_booked_again_but_active_duplicates_are_rejected(): void
    {
        $doctor = $this->makeDoctor($this->makeUser('doctor'));
        $first = $this->makePatient($this->makeUser('patient'));
        $second = $this->makePatient($this->makeUser('patient'));
        $appointment = $this->makeAppointment($first, $doctor, 'confirmed');
        $slot = $appointment->scheduled_at;

        $appointment->update(['status' => 'cancelled']);

        Appointment::create(['patient_id' => $second->id, 'doctor_id' => $doctor->id, 'scheduled_at' => $slot, 'status' => 'confirmed']);
        $this->assertSame(2, Appointment::where('doctor_id', $doctor->id)->where('scheduled_at', $slot)->count());

        $this->expectException(QueryException::class);
        Appointment::create(['patient_id' => $first->id, 'doctor_id' => $doctor->id, 'scheduled_at' => $slot, 'status' => 'pending']);
    }
}
