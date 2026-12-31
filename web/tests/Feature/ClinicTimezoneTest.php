<?php

namespace Tests\Feature;

use App\Models\Appointment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Tests\Concerns\CreatesClinicData;
use Tests\TestCase;

class ClinicTimezoneTest extends TestCase
{
    use CreatesClinicData, RefreshDatabase;

    public function test_app_and_clinic_time_zones_match(): void
    {
        $this->assertSame(config('clinic.timezone'), config('app.timezone'));
        $this->assertSame(config('app.timezone'), now()->timezoneName);
    }

    public function test_booking_rejects_a_slot_that_already_passed_today(): void
    {
        Mail::fake();
        $doctor = $this->makeDoctor($this->makeUser('doctor'));
        $patientUser = $this->makeUser('patient');
        $this->makePatient($patientUser);

        $day = now()->next(Carbon::MONDAY)->startOfDay();
        $this->travelTo($day->copy()->setTime(10, 0));

        $this->actingAs($patientUser);

        $this->post(route('appointments.store'), [
            'doctor_id' => $doctor->id,
            'scheduled_at' => $day->copy()->setTime(8, 0)->format('Y-m-d\TH:i'),
        ])->assertSessionHasErrors('scheduled_at');
        $this->assertSame(0, Appointment::count());

        $this->post(route('appointments.store'), [
            'doctor_id' => $doctor->id,
            'scheduled_at' => $day->copy()->setTime(11, 0)->format('Y-m-d\TH:i'),
        ])->assertRedirect(route('dashboard'));
        $this->assertSame(1, Appointment::count());
    }
}
