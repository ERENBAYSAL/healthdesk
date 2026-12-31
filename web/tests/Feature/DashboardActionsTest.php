<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Doctor;
use App\Models\Patient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Facades\Mail;
use Tests\Concerns\CreatesClinicData;
use Tests\TestCase;

class DashboardActionsTest extends TestCase
{
    use CreatesClinicData, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        app()->setLocale('tr');
    }

    private function at(Patient $patient, Doctor $doctor, Carbon $when, string $status = 'confirmed'): Appointment
    {
        return Appointment::create([
            'patient_id' => $patient->id,
            'doctor_id' => $doctor->id,
            'scheduled_at' => $when,
            'status' => $status,
        ]);
    }

    public function test_doctor_sees_complete_and_no_show_only_after_the_appointment_starts(): void
    {
        $docUser = $this->makeUser('doctor');
        $doctor = $this->makeDoctor($docUser);
        $patient = $this->makePatient($this->makeUser('patient'));
        $appointment = $this->at($patient, $doctor, now()->addDays(2)->setTime(10, 0));

        $this->withSession(['locale' => 'tr'])->actingAs($docUser)->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('<input type="hidden" name="status" value="completed">', false)
            ->assertDontSee('<input type="hidden" name="status" value="no_show">', false)
            ->assertSee('<input type="hidden" name="status" value="cancelled">', false);

        $this->travelTo($appointment->scheduled_at->copy()->addMinutes(5));

        $this->actingAs($docUser)->get(route('dashboard'))
            ->assertSee('<input type="hidden" name="status" value="completed">', false)
            ->assertSee('<input type="hidden" name="status" value="no_show">', false);
    }

    public function test_patient_sees_the_cancel_button_only_for_upcoming_appointments(): void
    {
        $patientUser = $this->makeUser('patient');
        $patient = $this->makePatient($patientUser);
        $doctor = $this->makeDoctor($this->makeUser('doctor'));
        $future = $this->at($patient, $doctor, now()->addDays(3)->setTime(10, 0));
        $started = $this->at($patient, $doctor, now()->subDay()->setTime(10, 0));

        $this->actingAs($patientUser)->get(route('dashboard'))
            ->assertOk()
            ->assertSee(route('appointments.cancel', $future), false)
            ->assertDontSee(route('appointments.cancel', $started), false);
    }

    public function test_a_rejected_cancellation_is_visible_after_the_redirect(): void
    {
        $patientUser = $this->makeUser('patient');
        $patient = $this->makePatient($patientUser);
        $doctor = $this->makeDoctor($this->makeUser('doctor'));
        $started = $this->at($patient, $doctor, now()->subDay()->setTime(10, 0));

        $this->assertTrue(Lang::hasForLocale('flash.appointment_cannot_cancel', 'tr'));

        $this->actingAs($patientUser)->followingRedirects()->from(route('dashboard'))
            ->patch(route('appointments.cancel', $started))
            ->assertOk()
            ->assertSee(trans('flash.appointment_cannot_cancel', [], 'tr'));

        $this->assertSame('confirmed', $started->fresh()->status);
    }

    public function test_countdown_labels_for_today_tomorrow_and_later_days(): void
    {
        $this->travelTo(now()->startOfDay()->setTime(9, 0));

        $patientUser = $this->makeUser('patient');
        $patient = $this->makePatient($patientUser);
        $doctor = $this->makeDoctor($this->makeUser('doctor'));
        $this->at($patient, $doctor, now()->setTime(15, 0));
        $this->at($patient, $doctor, now()->addDay()->setTime(10, 0));
        $this->at($patient, $doctor, now()->addDays(3)->setTime(10, 0));

        $page = $this->withSession(['locale' => 'tr'])->actingAs($patientUser)->get(route('dashboard'))->assertOk();

        $page->assertSee(trans('dashboard.countdown_today', [], 'tr'));
        $page->assertSee(trans('dashboard.countdown_tomorrow', [], 'tr'));
        $page->assertSee(trans('dashboard.countdown_days', ['count' => 3], 'tr'));
        $page->assertDontSee(trans('dashboard.countdown_days', ['count' => 0], 'tr'));
        $page->assertDontSee(trans('dashboard.countdown_days', ['count' => 1], 'tr'));
    }
}
