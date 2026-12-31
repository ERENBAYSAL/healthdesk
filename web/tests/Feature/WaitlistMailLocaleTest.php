<?php

namespace Tests\Feature;

use App\Mail\WaitlistSlotMail;
use App\Models\WaitlistEntry;
use App\Services\WaitlistNotifier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Tests\Concerns\CreatesClinicData;
use Tests\TestCase;

class WaitlistMailLocaleTest extends TestCase
{
    use CreatesClinicData, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
    }

    private function freeSlot(): Carbon
    {
        $day = array_values(config('clinic.open_days'))[0];
        [$hour, $minute] = array_map('intval', explode(':', config('clinic.start_time')));

        return now()->addWeeks(2)->startOfWeek()->addDays($day - 1)->setTime($hour, $minute);
    }

    public function test_an_offer_passed_on_by_the_scheduled_command_is_built_in_the_default_site_language(): void
    {
        $doctor = $this->makeDoctor($this->makeUser('doctor'));
        $slot = $this->freeSlot();

        $firstPatient = $this->makePatient($this->makeUser('patient'));
        $secondUser = $this->makeUser('patient');
        $secondPatient = $this->makePatient($secondUser);

        WaitlistEntry::create([
            'patient_id' => $firstPatient->id,
            'doctor_id' => $doctor->id,
            'status' => 'notified',
            'notified_at' => now()->subHours((int) config('clinic.waitlist_offer_hours') + 1),
            'freed_slot_at' => $slot,
        ]);

        $waiting = WaitlistEntry::create([
            'patient_id' => $secondPatient->id,
            'doctor_id' => $doctor->id,
            'status' => 'waiting',
        ]);

        // Zamanlanmis komut, oturumsuz ve .env'deki varsayilan dille (en) baslar.
        app()->setLocale('en');

        $this->artisan('waitlist:expire')->assertSuccessful();

        $this->assertSame('notified', $waiting->fresh()->status);

        Mail::assertQueued(
            WaitlistSlotMail::class,
            fn (WaitlistSlotMail $mail) => $mail->locale === 'tr' && $mail->hasTo($secondUser->email)
        );
    }

    public function test_an_offer_sent_during_a_request_keeps_the_current_language(): void
    {
        $doctor = $this->makeDoctor($this->makeUser('doctor'));

        $waitingUser = $this->makeUser('patient');
        $waiting = $this->makePatient($waitingUser);

        WaitlistEntry::create(['patient_id' => $waiting->id, 'doctor_id' => $doctor->id, 'status' => 'waiting']);

        app()->setLocale('de');

        $this->assertNotNull(WaitlistNotifier::notifyNext($doctor->id, $this->freeSlot()));

        Mail::assertQueued(
            WaitlistSlotMail::class,
            fn (WaitlistSlotMail $mail) => $mail->locale === 'de' && $mail->hasTo($waitingUser->email)
        );
    }
}
