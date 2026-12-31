<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Doctor;
use App\Models\Invoice;
use App\Models\Patient;
use App\Models\TimeOff;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class StaffScreensTest extends TestCase
{
    use RefreshDatabase;

    private Patient $patient;

    private Doctor $doctor;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-12-14 10:00:00'); // Pazartesi

        $this->patient = Patient::create([
            'user_id' => User::factory()->create(['role' => 'patient', 'name' => 'Ayse Hasta'])->id,
            'tc_no' => '10000000146', 'birth_date' => '1990-01-01', 'phone' => '5550000000', 'has_sgk' => true,
        ]);
        $this->doctor = Doctor::create(['user_id' => User::factory()->create(['role' => 'doctor', 'name' => 'Dr. Demir'])->id, 'specialty' => 'Kardiyoloji']);

        $this->withSession(['locale' => 'tr'])->actingAs(User::factory()->create(['role' => 'staff', 'name' => 'Derya Aslan']));
    }

    private function visit(string $at, string $status = 'confirmed'): Appointment
    {
        return Appointment::create(['patient_id' => $this->patient->id, 'doctor_id' => $this->doctor->id, 'scheduled_at' => $at, 'status' => $status]);
    }

    public function test_the_home_page_shows_the_next_patient_payments_and_doctors(): void
    {
        $this->visit('2026-12-14 09:00', 'completed');
        $next = $this->visit('2026-12-14 14:00');
        $this->visit('2026-12-15 09:00');
        $old = $this->visit('2026-12-01 09:00', 'completed');
        Invoice::create(['appointment_id' => $old->id, 'amount' => 1000, 'status' => 'unpaid']);

        $this->get(route('staff.home'))->assertOk()
            ->assertSee('Günaydın, Derya')
            ->assertSee('300.00 ₺') // SGK payi dusulmus tutar
            ->assertSee('Dr. Demir')
            ->assertViewHas('next', fn ($a) => $a->is($next))
            ->assertViewHas('leftCount', 1)
            ->assertViewHas('unpaidCount', 1)
            ->assertViewHas('week', fn ($week) => $week->pluck('count')->all() === [2, 1, 0, 0, 0, 0, 0] && $week->pluck('closed')->all() === [false, false, false, false, false, true, true]);
    }

    public function test_a_doctor_on_leave_and_a_closed_day_are_marked(): void
    {
        TimeOff::create(['doctor_id' => $this->doctor->id, 'starts_on' => '2026-12-14', 'ends_on' => '2026-12-14']);
        $this->get(route('staff.home'))->assertOk()->assertSee('İzinli')->assertDontSee('Klinik bugün kapalı.');

        TimeOff::create(['starts_on' => '2026-12-14', 'ends_on' => '2026-12-14']);
        $this->get(route('staff.home'))->assertOk()->assertSee('Klinik bugün kapalı.');
    }

    public function test_patient_cards_show_the_last_and_next_visit(): void
    {
        $this->visit('2026-12-01 09:00', 'completed');
        $this->visit('2026-12-02 09:00', 'cancelled');
        $this->visit('2026-12-16 11:30');

        $this->get(route('staff.patients.index'))->assertOk()
            ->assertSee('01.12.2026')->assertDontSee('02.12.2026')->assertSee('16.12.2026 11:30')
            ->assertViewHas('totals', ['all' => 1, 'week' => 1, 'sgk' => 1]);
    }

    public function test_the_booking_page_offers_only_open_days(): void
    {
        TimeOff::create(['starts_on' => '2026-12-16', 'ends_on' => '2026-12-16']);

        $this->get(route('staff.appointments.create', ['patient_id' => $this->patient->id]))->assertOk()
            ->assertViewHas('days', fn ($days) => $days->map->toDateString()->all() === [
                '2026-12-14', '2026-12-15', '2026-12-17', '2026-12-18', '2026-12-21',
                '2026-12-22', '2026-12-23', '2026-12-24', '2026-12-25', '2026-12-28',
            ]);

        Carbon::setTestNow('2026-12-14 19:00:00');
        $this->get(route('staff.appointments.create', ['patient_id' => $this->patient->id]))
            ->assertViewHas('days', fn ($days) => $days->first()->toDateString() === '2026-12-15');
    }

    public function test_the_list_is_grouped_by_day_and_survives_odd_query_values(): void
    {
        $this->visit('2026-12-14 14:00');
        $this->visit('2026-12-15 09:00');

        $this->get(route('staff.appointments.index'))->assertOk()->assertSeeInOrder(['14 Aralık 2026', '15 Aralık 2026']);
        $this->get(route('staff.appointments.index', ['search' => ['x'], 'status' => ['y'], 'when' => ['z']]))->assertOk();
        $this->get(route('staff.patients.index', ['search' => ['x']]))->assertOk();
    }
}
