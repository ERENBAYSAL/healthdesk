<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Tests\Concerns\CreatesClinicData;
use Tests\TestCase;

class AdminMoveRulesTest extends TestCase
{
    use CreatesClinicData, RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        app()->setLocale('tr');
        $this->admin = $this->makeUser('admin');
    }

    private function openDays(): array
    {
        return array_values(array_map('intval', config('clinic.open_days')));
    }

    /** Iki hafta sonrasinda, verilen gunde (ISO 1-7) ve saatte. */
    private function slotOn(int $isoDay, string $time): Carbon
    {
        [$hour, $minute] = array_map('intval', explode(':', $time));

        return now()->addWeeks(2)->startOfWeek()->addDays($isoDay - 1)->setTime($hour, $minute);
    }

    private function freeSlot(): Carbon
    {
        return $this->slotOn($this->openDays()[0], config('clinic.start_time'));
    }

    private function appointment(): Appointment
    {
        $doctor = $this->makeDoctor($this->makeUser('doctor'));

        return $this->makeAppointment($this->makePatient($this->makeUser('patient')), $doctor, 'confirmed');
    }

    private function edit(Appointment $appointment, array $override = [])
    {
        return $this->actingAs($this->admin)->patch(route('admin.appointments.update', $appointment), array_merge([
            'status' => $appointment->status,
            'scheduled_at' => $appointment->scheduled_at->format('Y-m-d\TH:i'),
        ], $override));
    }

    public function test_moving_to_a_valid_free_slot_works(): void
    {
        $appointment = $this->appointment();
        $target = $this->freeSlot();

        $this->edit($appointment, ['scheduled_at' => $target->format('Y-m-d\TH:i')])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('admin.appointments'));

        $this->assertTrue($appointment->fresh()->scheduled_at->equalTo($target));
    }

    public function test_moving_outside_the_opening_hours_is_refused(): void
    {
        $appointment = $this->appointment();
        $original = $appointment->scheduled_at->copy();

        $this->edit($appointment, ['scheduled_at' => $this->slotOn($this->openDays()[0], '23:30')->format('Y-m-d\TH:i')])
            ->assertSessionHasErrors(['scheduled_at' => __('flash.booking_outside_hours')]);

        $this->assertTrue($appointment->fresh()->scheduled_at->equalTo($original));
    }

    public function test_moving_to_a_closed_day_is_refused(): void
    {
        $closed = collect(range(1, 7))->first(fn (int $day) => ! in_array($day, $this->openDays(), true));

        if ($closed === null) {
            $this->markTestSkipped('Klinik haftanin her gunu acik.');
        }

        $appointment = $this->appointment();
        $original = $appointment->scheduled_at->copy();

        $this->edit($appointment, ['scheduled_at' => $this->slotOn($closed, config('clinic.start_time'))->format('Y-m-d\TH:i')])
            ->assertSessionHasErrors(['scheduled_at' => __('flash.booking_outside_hours')]);

        $this->assertTrue($appointment->fresh()->scheduled_at->equalTo($original));
    }

    public function test_moving_to_a_time_between_slots_is_refused(): void
    {
        $slot = (int) config('clinic.slot_minutes');

        if ($slot <= 1) {
            $this->markTestSkipped('Saat araligi 1 dakika.');
        }

        $appointment = $this->appointment();
        $original = $appointment->scheduled_at->copy();

        $this->edit($appointment, ['scheduled_at' => $this->freeSlot()->addMinute()->format('Y-m-d\TH:i')])
            ->assertSessionHasErrors(['scheduled_at' => __('flash.booking_invalid_slot', ['minutes' => $slot])]);

        $this->assertTrue($appointment->fresh()->scheduled_at->equalTo($original));
    }

    public function test_moving_onto_another_appointment_of_the_same_patient_is_refused(): void
    {
        $appointment = $this->appointment();
        $target = $this->freeSlot();
        $otherDoctor = $this->makeDoctor($this->makeUser('doctor'));

        Appointment::create([
            'patient_id' => $appointment->patient_id,
            'doctor_id' => $otherDoctor->id,
            'scheduled_at' => $target,
            'status' => 'confirmed',
        ]);

        $original = $appointment->scheduled_at->copy();

        $this->edit($appointment, ['scheduled_at' => $target->format('Y-m-d\TH:i')])
            ->assertSessionHasErrors(['scheduled_at' => __('flash.patient_double_booked')]);

        $this->assertTrue($appointment->fresh()->scheduled_at->equalTo($original));
    }

    public function test_a_status_change_or_a_cancellation_is_never_blocked_by_the_slot_rules(): void
    {
        $cancelled = $this->appointment();

        $this->edit($cancelled, ['status' => 'cancelled', 'scheduled_at' => $this->slotOn($this->openDays()[0], '23:30')->format('Y-m-d\TH:i')])
            ->assertSessionHasNoErrors();
        $this->assertSame('cancelled', $cancelled->fresh()->status);

        $completed = $this->appointment();

        $this->edit($completed, ['status' => 'completed'])->assertSessionHasNoErrors();
        $this->assertSame('completed', $completed->fresh()->status);
    }
}
