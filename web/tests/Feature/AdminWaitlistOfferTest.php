<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Doctor;
use App\Models\WaitlistEntry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\Concerns\CreatesClinicData;
use Tests\TestCase;

class AdminWaitlistOfferTest extends TestCase
{
    use CreatesClinicData, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        app()->setLocale('tr');
    }

    /** @return array{0: Doctor, 1: Appointment, 2: WaitlistEntry} */
    private function scene(): array
    {
        $doctor = $this->makeDoctor($this->makeUser('doctor'));
        $appointment = $this->makeAppointment($this->makePatient($this->makeUser('patient')), $doctor);
        $entry = WaitlistEntry::create([
            'patient_id' => $this->makePatient($this->makeUser('patient'))->id,
            'doctor_id' => $doctor->id,
            'status' => 'waiting',
        ]);

        return [$doctor, $appointment, $entry];
    }

    private function edit(Appointment $appointment, array $override = [])
    {
        return $this->actingAs($this->makeUser('admin'))->patch(route('admin.appointments.update', $appointment), array_merge([
            'status' => $appointment->status,
            'scheduled_at' => $appointment->scheduled_at->format('Y-m-d\TH:i'),
        ], $override));
    }

    public function test_cancelling_a_future_appointment_offers_its_slot(): void
    {
        [, $appointment, $entry] = $this->scene();
        $slot = $appointment->scheduled_at->copy();

        $this->edit($appointment, ['status' => 'cancelled'])->assertRedirect(route('admin.appointments'));

        $entry->refresh();
        $this->assertSame('notified', $entry->status);
        $this->assertTrue($entry->freed_slot_at->equalTo($slot));
    }

    public function test_moving_an_appointment_offers_the_old_slot(): void
    {
        [, $appointment, $entry] = $this->scene();
        $old = $appointment->scheduled_at->copy();
        // Gecerli bir saat: iki hafta sonrasinin ilk acik gununun acilis saati (haftanin gunune bagli degil).
        $new = now()->addWeeks(2)->startOfWeek()->addDays(array_values(config('clinic.open_days'))[0] - 1)->setTimeFromTimeString(config('clinic.start_time'));

        $this->edit($appointment, ['scheduled_at' => $new->format('Y-m-d\TH:i')])->assertRedirect(route('admin.appointments'));

        $this->assertTrue($appointment->fresh()->scheduled_at->equalTo($new));

        $entry->refresh();
        $this->assertSame('notified', $entry->status);
        $this->assertTrue($entry->freed_slot_at->equalTo($old));
    }

    public function test_an_edit_that_changes_nothing_offers_nothing(): void
    {
        [, $appointment, $entry] = $this->scene();

        $this->edit($appointment)->assertRedirect(route('admin.appointments'));

        $this->assertSame('waiting', $entry->fresh()->status);
    }

    public function test_completing_an_appointment_does_not_offer_its_slot(): void
    {
        [, $appointment, $entry] = $this->scene();

        $this->edit($appointment, ['status' => 'completed'])->assertRedirect(route('admin.appointments'));

        $this->assertSame('completed', $appointment->fresh()->status);
        $this->assertSame('waiting', $entry->fresh()->status);
    }

    public function test_a_slot_that_already_passed_is_not_offered(): void
    {
        [, $appointment, $entry] = $this->scene();
        $this->travelTo($appointment->scheduled_at->copy()->addHour());

        $this->edit($appointment, ['status' => 'cancelled'])->assertRedirect(route('admin.appointments'));

        $this->assertSame('cancelled', $appointment->fresh()->status);
        $this->assertSame('waiting', $entry->fresh()->status);
    }
}
