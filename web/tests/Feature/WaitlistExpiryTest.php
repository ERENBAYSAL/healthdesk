<?php

namespace Tests\Feature;

use App\Mail\WaitlistSlotMail;
use App\Models\Appointment;
use App\Models\Doctor;
use App\Models\Patient;
use App\Models\TimeOff;
use App\Models\WaitlistEntry;
use App\Services\WaitlistNotifier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Facades\Mail;
use Tests\Concerns\CreatesClinicData;
use Tests\TestCase;

class WaitlistExpiryTest extends TestCase
{
    use CreatesClinicData, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        app()->setLocale('tr');
    }

    private function entry(Patient $patient, Doctor $doctor, string $status, ?Carbon $notifiedAt = null, ?Carbon $slot = null): WaitlistEntry
    {
        return WaitlistEntry::create([
            'patient_id' => $patient->id,
            'doctor_id' => $doctor->id,
            'status' => $status,
            'notified_at' => $notifiedAt,
            'freed_slot_at' => $slot,
        ]);
    }

    private function newPatient(): Patient
    {
        return $this->makePatient($this->makeUser('patient'));
    }

    public function test_command_expires_old_offers_and_passes_the_slot_to_the_next_patient(): void
    {
        $doctor = $this->makeDoctor($this->makeUser('doctor'));
        $slot = now()->addDays(2)->setTime(10, 0);

        $stale = $this->entry($this->newPatient(), $doctor, 'notified', now()->subHours(7), $slot);
        $next = $this->entry($this->newPatient(), $doctor, 'waiting');

        $this->artisan('waitlist:expire')->assertSuccessful();

        $this->assertSame('cancelled', $stale->fresh()->status);
        $this->assertSame('notified', $next->fresh()->status);
        $this->assertTrue(Carbon::parse($next->fresh()->freed_slot_at)->equalTo($slot));
        Mail::assertQueued(WaitlistSlotMail::class, 1);
    }

    public function test_an_offer_inside_its_window_is_left_alone(): void
    {
        $doctor = $this->makeDoctor($this->makeUser('doctor'));
        $slot = now()->addDays(2)->setTime(10, 0);

        $fresh = $this->entry($this->newPatient(), $doctor, 'notified', now()->subHours(2), $slot);
        $waiting = $this->entry($this->newPatient(), $doctor, 'waiting');

        $this->artisan('waitlist:expire')->assertSuccessful();

        $this->assertSame('notified', $fresh->fresh()->status);
        $this->assertSame('waiting', $waiting->fresh()->status);
        Mail::assertNothingOutgoing();
    }

    public function test_a_lapsed_offer_is_not_passed_on_when_the_slot_is_gone(): void
    {
        $slot = now()->addDays(2)->setTime(10, 0);
        $cases = [];

        $doctorA = $this->makeDoctor($this->makeUser('doctor'));
        $cases['taken'] = [
            $this->entry($this->newPatient(), $doctorA, 'notified', now()->subHours(7), $slot),
            $this->entry($this->newPatient(), $doctorA, 'waiting'),
        ];
        Appointment::create(['patient_id' => $this->newPatient()->id, 'doctor_id' => $doctorA->id, 'scheduled_at' => $slot, 'status' => 'confirmed']);

        $doctorB = $this->makeDoctor($this->makeUser('doctor'), 'Dahiliye');
        TimeOff::create(['doctor_id' => $doctorB->id, 'starts_on' => $slot->toDateString(), 'ends_on' => $slot->toDateString()]);
        $cases['leave'] = [
            $this->entry($this->newPatient(), $doctorB, 'notified', now()->subHours(7), $slot),
            $this->entry($this->newPatient(), $doctorB, 'waiting'),
        ];

        $doctorC = $this->makeDoctor($this->makeUser('doctor'), 'Nöroloji');
        $cases['past'] = [
            $this->entry($this->newPatient(), $doctorC, 'notified', now()->subHours(7), now()->subHour()),
            $this->entry($this->newPatient(), $doctorC, 'waiting'),
        ];

        $this->artisan('waitlist:expire')->assertSuccessful();

        foreach ($cases as $name => [$stale, $waiting]) {
            $this->assertSame('cancelled', $stale->fresh()->status, "{$name}: suresi dolan teklif kapatilmadi");
            $this->assertSame('waiting', $waiting->fresh()->status, "{$name}: bekleyen hasta bildirilmemeliydi");
        }
        Mail::assertNothingOutgoing();
    }

    public function test_booking_an_expired_offer_is_refused_and_the_slot_moves_on(): void
    {
        $doctor = $this->makeDoctor($this->makeUser('doctor'));
        $patientUser = $this->makeUser('patient');
        $patient = $this->makePatient($patientUser);
        $slot = now()->next(Carbon::MONDAY)->startOfDay()->setTime(10, 0);

        $entry = $this->entry($patient, $doctor, 'notified', now()->subHours(7), $slot);
        $next = $this->entry($this->newPatient(), $doctor, 'waiting');

        $this->actingAs($patientUser)->followingRedirects()->post(route('waitlist.bookNow', $entry))
            ->assertOk()
            ->assertSee(trans('flash.waitlist_offer_expired', [], 'tr'));

        $this->assertSame(0, Appointment::count());
        $this->assertSame('cancelled', $entry->fresh()->status);
        $this->assertSame('notified', $next->fresh()->status);
    }

    public function test_offer_deadline_is_the_earlier_of_the_window_end_and_the_slot_start(): void
    {
        $this->freezeTime();
        $hours = WaitlistNotifier::offerHours();

        $far = new WaitlistEntry(['notified_at' => now(), 'freed_slot_at' => now()->addDays(3)]);
        $this->assertSame(now()->addHours($hours)->timestamp, WaitlistNotifier::offerDeadline($far)->timestamp);

        $soon = new WaitlistEntry(['notified_at' => now(), 'freed_slot_at' => now()->addHour()]);
        $this->assertSame(now()->addHour()->timestamp, WaitlistNotifier::offerDeadline($soon)->timestamp);

        $this->assertNull(WaitlistNotifier::offerDeadline(new WaitlistEntry(['status' => 'waiting'])));
    }

    public function test_the_expiry_command_is_scheduled(): void
    {
        $this->artisan('schedule:list')->expectsOutputToContain('waitlist:expire')->assertSuccessful();
    }

    public function test_dashboard_shows_until_when_the_offer_is_valid(): void
    {
        $doctor = $this->makeDoctor($this->makeUser('doctor'));
        $patientUser = $this->makeUser('patient');
        $patient = $this->makePatient($patientUser);
        $entry = $this->entry($patient, $doctor, 'notified', now(), now()->addDays(2)->setTime(10, 0));
        $deadline = WaitlistNotifier::offerDeadline($entry->fresh());

        $this->assertTrue(Lang::hasForLocale('waitlist.offer_until', 'tr'));

        $this->withSession(['locale' => 'tr'])->actingAs($patientUser)->get(route('dashboard'))
            ->assertOk()
            ->assertSee(trans('waitlist.offer_until', ['time' => $deadline->format('d.m.Y H:i')], 'tr'));
    }
}
