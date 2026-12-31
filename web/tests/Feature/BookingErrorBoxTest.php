<?php

namespace Tests\Feature;

use App\Models\Appointment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Route;
use Tests\Concerns\CreatesClinicData;
use Tests\TestCase;

class BookingErrorBoxTest extends TestCase
{
    use CreatesClinicData, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        app()->setLocale('tr');
    }

    private function storeUrl(): string
    {
        $route = collect(Route::getRoutes()->getRoutes())
            ->first(fn ($r) => str_contains($r->getActionName(), 'AppointmentBookingController@store'));

        $this->assertNotNull($route, 'randevu olusturma rotasi bulunamadi');

        return '/' . ltrim($route->uri(), '/');
    }

    private function freeSlot(): Carbon
    {
        $day = array_values(config('clinic.open_days'))[0];
        [$hour, $minute] = array_map('intval', explode(':', config('clinic.start_time')));

        return now()->addWeeks(2)->startOfWeek()->addDays($day - 1)->setTime($hour, $minute);
    }

    private function book($user, int $doctorId, Carbon $slot)
    {
        return $this->withSession(['locale' => 'tr'])->actingAs($user)
            ->from(route('appointments.book'))
            ->followingRedirects()
            ->post($this->storeUrl(), ['doctor_id' => $doctorId, 'scheduled_at' => $slot->format('Y-m-d\TH:i')]);
    }

    public function test_a_refused_booking_shows_the_message_in_a_box_outside_the_wizard_steps(): void
    {
        $doctor = $this->makeDoctor($this->makeUser('doctor'));
        $slot = $this->freeSlot();

        Appointment::create([
            'patient_id' => $this->makePatient($this->makeUser('patient'))->id,
            'doctor_id' => $doctor->id,
            'scheduled_at' => $slot,
            'status' => 'confirmed',
        ]);

        $user = $this->makeUser('patient');
        $this->makePatient($user);

        // Kutu, randevu formundan once gelir; yani secimlere bagli degildir.
        $this->book($user, $doctor->id, $slot)->assertOk()
            ->assertSeeInOrder(['id="booking-errors"', __('flash.slot_taken'), 'patientBooking('], false);
    }

    public function test_the_box_is_not_shown_when_nothing_went_wrong(): void
    {
        $user = $this->makeUser('patient');
        $this->makePatient($user);

        $this->withSession(['locale' => 'tr'])->actingAs($user)->get(route('appointments.book'))->assertOk()
            ->assertDontSee('id="booking-errors"', false);
    }
}
