<?php

namespace Tests\Feature;

use App\Models\Appointment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Route;
use Tests\Concerns\CreatesClinicData;
use Tests\TestCase;

class BookingErrorVisibilityTest extends TestCase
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

    private function bookAs($user, int $doctorId, Carbon $slot)
    {
        return $this->withSession(['locale' => 'tr'])->actingAs($user)
            ->from(route('appointments.book'))
            ->followingRedirects()
            ->post($this->storeUrl(), ['doctor_id' => $doctorId, 'scheduled_at' => $slot->format('Y-m-d\TH:i')]);
    }

    public function test_a_slot_taken_by_someone_else_shows_a_visible_message(): void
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

        $this->bookAs($user, $doctor->id, $slot)->assertOk()->assertSee(__('flash.slot_taken'));
    }

    public function test_a_second_appointment_at_the_same_time_shows_a_visible_message(): void
    {
        $doctorA = $this->makeDoctor($this->makeUser('doctor'));
        $doctorB = $this->makeDoctor($this->makeUser('doctor'));
        $slot = $this->freeSlot();

        $user = $this->makeUser('patient');
        $patient = $this->makePatient($user);

        Appointment::create([
            'patient_id' => $patient->id,
            'doctor_id' => $doctorA->id,
            'scheduled_at' => $slot,
            'status' => 'confirmed',
        ]);

        $this->bookAs($user, $doctorB->id, $slot)->assertOk()->assertSee(__('flash.patient_double_booked'));
    }

    public function test_a_time_outside_the_opening_hours_shows_a_visible_message(): void
    {
        $doctor = $this->makeDoctor($this->makeUser('doctor'));
        $user = $this->makeUser('patient');
        $this->makePatient($user);

        $this->bookAs($user, $doctor->id, $this->freeSlot()->setTime(23, 30))
            ->assertOk()
            ->assertSee(__('flash.booking_outside_hours'));
    }
}
