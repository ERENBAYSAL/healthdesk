<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Doctor;
use App\Models\TimeOff;
use App\Models\User;
use App\Models\WaitlistEntry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\CreatesClinicData;
use Tests\TestCase;

class TimeOffTest extends TestCase
{
    use CreatesClinicData, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        app()->setLocale('tr');
    }

    private function monday(): Carbon
    {
        return now()->next(Carbon::MONDAY)->startOfDay();
    }

    private function book($patientUser, Doctor $doctor, Carbon $at)
    {
        return $this->actingAs($patientUser)->post(route('appointments.store'), [
            'doctor_id' => $doctor->id,
            'scheduled_at' => $at->format('Y-m-d\TH:i'),
        ]);
    }

    private function leave(?Doctor $doctor, Carbon $from, ?Carbon $to = null): TimeOff
    {
        return TimeOff::create([
            'doctor_id' => $doctor?->id,
            'starts_on' => $from->toDateString(),
            'ends_on' => ($to ?? $from)->toDateString(),
        ]);
    }

    private function payload(?Doctor $doctor, Carbon $from, Carbon $to): array
    {
        return ['doctor_id' => $doctor?->id, 'starts_on' => $from->toDateString(), 'ends_on' => $to->toDateString(), 'reason' => 'Test'];
    }

    public function test_only_admins_can_manage_time_offs(): void
    {
        $doctor = $this->makeDoctor($this->makeUser('doctor'));
        $off = $this->leave($doctor, $this->monday());

        foreach (['doctor', 'patient'] as $role) {
            $this->actingAs($this->makeUser($role));
            $this->get(route('admin.time-offs.index'))->assertForbidden();
            $this->post(route('admin.time-offs.store'), $this->payload($doctor, $this->monday(), $this->monday()))->assertForbidden();
            $this->delete(route('admin.time-offs.destroy', $off))->assertForbidden();
        }

        $this->assertSame(1, TimeOff::count());
        $this->actingAs($this->makeUser('admin'))->get(route('admin.time-offs.index'))->assertOk();
    }

    public function test_admin_can_add_and_remove_a_doctor_leave(): void
    {
        $admin = $this->makeUser('admin');
        $doctor = $this->makeDoctor(User::factory()->create(['role' => 'doctor', 'name' => 'Dr. Izinli Kisi']));
        $from = $this->monday();

        $this->actingAs($admin)->post(route('admin.time-offs.store'), $this->payload($doctor, $from, $from->copy()->addDays(2)))
            ->assertRedirect(route('admin.time-offs.index'));

        $off = TimeOff::firstOrFail();
        $this->assertSame($doctor->id, $off->doctor_id);

        $this->get(route('admin.time-offs.index'))->assertOk()->assertSee('Dr. Izinli Kisi');

        $this->delete(route('admin.time-offs.destroy', $off))->assertRedirect(route('admin.time-offs.index'));
        $this->assertSame(0, TimeOff::count());
    }

    public function test_time_off_input_is_validated(): void
    {
        $admin = $this->makeUser('admin');
        $doctor = $this->makeDoctor($this->makeUser('doctor'));
        $from = $this->monday();
        $this->actingAs($admin);

        $this->post(route('admin.time-offs.store'), $this->payload($doctor, $from->copy()->addDays(2), $from))->assertSessionHasErrors('ends_on');
        $this->post(route('admin.time-offs.store'), $this->payload($doctor, now()->subDays(2), now()->subDay()))->assertSessionHasErrors('starts_on');
        $this->post(route('admin.time-offs.store'), ['doctor_id' => 9999, 'starts_on' => $from->toDateString(), 'ends_on' => $from->toDateString()])->assertSessionHasErrors('doctor_id');

        $this->assertSame(0, TimeOff::count());
    }

    public function test_leave_is_refused_while_future_appointments_exist(): void
    {
        $admin = $this->makeUser('admin');
        $doctorA = $this->makeDoctor($this->makeUser('doctor'));
        $doctorB = $this->makeDoctor($this->makeUser('doctor'), 'Dahiliye');
        $monday = $this->monday();
        $slot = $monday->copy()->setTime(10, 0);

        $a = Appointment::create(['patient_id' => $this->makePatient($this->makeUser('patient'))->id, 'doctor_id' => $doctorA->id, 'scheduled_at' => $slot, 'status' => 'confirmed']);
        Appointment::create(['patient_id' => $this->makePatient($this->makeUser('patient'))->id, 'doctor_id' => $doctorB->id, 'scheduled_at' => $slot, 'status' => 'confirmed']);

        $this->actingAs($admin);
        $this->post(route('admin.time-offs.store'), $this->payload($doctorA, $monday, $monday))->assertSessionHasErrors('starts_on');
        $this->assertSame(0, TimeOff::count());

        $a->update(['status' => 'cancelled']);
        $this->post(route('admin.time-offs.store'), $this->payload($doctorA, $monday, $monday))->assertRedirect(route('admin.time-offs.index'));
        $this->assertSame(1, TimeOff::count());

        $this->post(route('admin.time-offs.store'), $this->payload(null, $monday, $monday))->assertSessionHasErrors('starts_on');
        $this->assertSame(1, TimeOff::count());
    }

    public function test_booking_is_blocked_on_leave_days_including_first_and_last_day(): void
    {
        $doctorA = $this->makeDoctor($this->makeUser('doctor'));
        $doctorB = $this->makeDoctor($this->makeUser('doctor'), 'Dahiliye');
        $patientUser = $this->makeUser('patient');
        $this->makePatient($patientUser);
        $monday = $this->monday();
        $this->leave($doctorA, $monday, $monday->copy()->addDay());

        $this->book($patientUser, $doctorA, $monday->copy()->setTime(10, 0))->assertSessionHasErrors('scheduled_at');
        $this->book($patientUser, $doctorA, $monday->copy()->addDay()->setTime(10, 0))->assertSessionHasErrors('scheduled_at');
        $this->assertSame(0, Appointment::count());

        $this->book($patientUser, $doctorA, $monday->copy()->addDays(2)->setTime(10, 0))->assertRedirect(route('dashboard'));
        $this->book($patientUser, $doctorB, $monday->copy()->setTime(10, 0))->assertRedirect(route('dashboard'));
        $this->assertSame(2, Appointment::count());
    }

    public function test_clinic_wide_holiday_blocks_every_doctor(): void
    {
        $doctorA = $this->makeDoctor($this->makeUser('doctor'));
        $doctorB = $this->makeDoctor($this->makeUser('doctor'), 'Dahiliye');
        $patientUser = $this->makeUser('patient');
        $this->makePatient($patientUser);
        $monday = $this->monday();
        $this->leave(null, $monday);

        foreach ([$doctorA, $doctorB] as $doctor) {
            $this->book($patientUser, $doctor, $monday->copy()->setTime(10, 0))->assertSessionHasErrors('scheduled_at');
        }
        $this->assertSame(0, Appointment::count());
    }

    public function test_api_booking_respects_leave(): void
    {
        $doctor = $this->makeDoctor($this->makeUser('doctor'));
        $patientUser = $this->makeUser('patient');
        $this->makePatient($patientUser);
        $monday = $this->monday();
        $this->leave($doctor, $monday);

        Sanctum::actingAs($patientUser);
        $this->postJson('/api/appointments', ['doctor_id' => $doctor->id, 'scheduled_at' => $monday->copy()->setTime(10, 0)->format('Y-m-d H:i:s')])
            ->assertStatus(422)
            ->assertJsonFragment(['message' => trans('flash.doctor_on_leave')]);
        $this->assertSame(0, Appointment::count());
    }

    public function test_api_appointments_are_confirmed_automatically(): void
    {
        $doctor = $this->makeDoctor($this->makeUser('doctor'));
        $patientUser = $this->makeUser('patient');
        $this->makePatient($patientUser);

        Sanctum::actingAs($patientUser);
        $this->postJson('/api/appointments', ['doctor_id' => $doctor->id, 'scheduled_at' => $this->monday()->setTime(11, 0)->format('Y-m-d H:i:s')])
            ->assertStatus(201)
            ->assertJsonFragment(['status' => 'confirmed']);
    }

    public function test_booking_wizard_receives_the_off_days(): void
    {
        $doctor = $this->makeDoctor($this->makeUser('doctor'));
        $patientUser = $this->makeUser('patient');
        $this->makePatient($patientUser);
        $date = $this->monday();

        $this->actingAs($patientUser)->get(route('appointments.book'))->assertOk()->assertDontSee($date->toDateString());

        $this->leave($doctor, $date);
        $this->get(route('appointments.book'))->assertOk()->assertSee($date->toDateString());
    }

    public function test_waitlist_booking_is_blocked_when_a_leave_is_added_afterwards(): void
    {
        $doctor = $this->makeDoctor($this->makeUser('doctor'));
        $patientUser = $this->makeUser('patient');
        $patient = $this->makePatient($patientUser);
        $monday = $this->monday();
        $entry = WaitlistEntry::create([
            'patient_id' => $patient->id,
            'doctor_id' => $doctor->id,
            'status' => 'notified',
            'notified_at' => now(),
            'freed_slot_at' => $monday->copy()->setTime(10, 0),
        ]);
        $this->leave($doctor, $monday);

        $this->actingAs($patientUser)->followingRedirects()->post(route('waitlist.bookNow', $entry))
            ->assertOk()
            ->assertSee(trans('flash.doctor_on_leave', [], 'tr'));

        $this->assertSame(0, Appointment::count());
        $this->assertSame('notified', $entry->fresh()->status);
    }
}
