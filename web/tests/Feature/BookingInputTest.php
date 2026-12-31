<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Patient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Facades\Mail;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\CreatesClinicData;
use Tests\TestCase;

class BookingInputTest extends TestCase
{
    use CreatesClinicData, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        app()->setLocale('tr');
    }

    private function slot(): Carbon
    {
        return now()->next(Carbon::MONDAY)->startOfDay()->setTime(10, 0);
    }

    public function test_a_deleted_doctor_cannot_be_booked_on_the_web(): void
    {
        $doctor = $this->makeDoctor($this->makeUser('doctor'));
        $doctor->delete();
        $patientUser = $this->makeUser('patient');
        $this->makePatient($patientUser);

        $this->actingAs($patientUser)->post(route('appointments.store'), [
            'doctor_id' => $doctor->id,
            'scheduled_at' => $this->slot()->format('Y-m-d\TH:i'),
        ])->assertSessionHasErrors('doctor_id');

        $this->assertSame(0, Appointment::count());
    }

    public function test_a_deleted_doctor_cannot_be_booked_through_the_api(): void
    {
        $doctor = $this->makeDoctor($this->makeUser('doctor'));
        $doctor->delete();
        $patientUser = $this->makeUser('patient');
        $this->makePatient($patientUser);

        Sanctum::actingAs($patientUser);
        $this->postJson('/api/appointments', [
            'doctor_id' => $doctor->id,
            'scheduled_at' => $this->slot()->format('Y-m-d H:i:s'),
        ])->assertStatus(422)->assertJsonValidationErrors('doctor_id');

        $this->assertSame(0, Appointment::count());
    }

    public function test_the_slot_conflict_message_is_translated(): void
    {
        $doctor = $this->makeDoctor($this->makeUser('doctor'));
        $first = $this->makeUser('patient');
        $this->makePatient($first);
        $second = $this->makeUser('patient');
        $this->makePatient($second);
        $payload = ['doctor_id' => $doctor->id, 'scheduled_at' => $this->slot()->format('Y-m-d\TH:i')];

        $this->withSession(['locale' => 'en'])->actingAs($first)->post(route('appointments.store'), $payload)
            ->assertRedirect(route('dashboard'));

        $this->actingAs($second)->post(route('appointments.store'), $payload)
            ->assertSessionHasErrors(['scheduled_at' => trans('flash.slot_taken', [], 'en')]);

        $this->assertSame(1, Appointment::count());
    }

    public function test_the_patient_profile_form_rejects_bad_tc_numbers_and_future_birth_dates(): void
    {
        $user = $this->makeUser('patient');
        $this->actingAs($user);
        $base = ['tc_no' => '12345678901', 'birth_date' => '1990-01-01', 'phone' => '5551234567', 'reminder_preference' => 'email'];

        foreach (['abcdefghijk', '1234567890', '123456789012', '1234567890a'] as $tc) {
            $this->post(route('patient.profile.store'), array_merge($base, ['tc_no' => $tc]))->assertSessionHasErrors('tc_no');
        }

        $this->post(route('patient.profile.store'), array_merge($base, ['birth_date' => now()->addDay()->toDateString()]))
            ->assertSessionHasErrors('birth_date');
        $this->assertSame(0, Patient::count());

        $this->post(route('patient.profile.store'), $base)->assertSessionHasNoErrors()->assertRedirect(route('dashboard'));
        $this->assertSame('12345678901', Patient::firstOrFail()->tc_no);
    }

    public function test_the_patient_profile_api_rejects_bad_tc_numbers_and_future_birth_dates(): void
    {
        $user = $this->makeUser('patient');
        Sanctum::actingAs($user);
        $base = ['tc_no' => '12345678901', 'birth_date' => '1990-01-01', 'phone' => '5551234567'];

        foreach (['abcdefghijk', '1234567890'] as $tc) {
            $this->postJson('/api/patient/profile', array_merge($base, ['tc_no' => $tc]))
                ->assertStatus(422)->assertJsonValidationErrors('tc_no');
        }

        $this->postJson('/api/patient/profile', array_merge($base, ['birth_date' => now()->addDay()->toDateString()]))
            ->assertStatus(422)->assertJsonValidationErrors('birth_date');
        $this->assertSame(0, Patient::count());

        $this->postJson('/api/patient/profile', $base)->assertStatus(201);
    }

    public function test_the_slot_taken_message_exists_in_every_language(): void
    {
        $missing = [];

        foreach (['tr', 'en', 'de', 'fr', 'ru', 'ar', 'es', 'it', 'zh', 'ja'] as $locale) {
            if (! Lang::hasForLocale('flash.slot_taken', $locale)) {
                $missing[] = $locale;
            }
        }

        $this->assertSame([], $missing, 'Eksik ceviri: ' . implode(', ', $missing));
    }
}
