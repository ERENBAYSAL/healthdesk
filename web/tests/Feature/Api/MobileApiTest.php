<?php

namespace Tests\Feature\Api;

use App\Models\Appointment;
use App\Models\Doctor;
use App\Models\TimeOff;
use App\Models\User;
use App\Support\Specialties;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\CreatesClinicData;
use Tests\TestCase;

class MobileApiTest extends TestCase
{
    use CreatesClinicData, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();

        // Test istemcisi varsayilan olarak "Accept-Language: en-us" gonderir; API dilini acikca Turkce yapariz.
        $this->withHeader('Accept-Language', 'tr');
    }

    private function patientUser(): User
    {
        $user = $this->makeUser('patient');
        $this->makePatient($user);

        return $user->fresh();
    }

    private function openDay(int $offset = 3): Carbon
    {
        $day = now()->addDays($offset)->startOfDay();

        while (! in_array($day->dayOfWeekIso, config('clinic.open_days'), true)) {
            $day->addDay();
        }

        return $day;
    }

    private function closedDay(): ?Carbon
    {
        $day = now()->addDays(3)->startOfDay();

        for ($i = 0; $i < 7; $i++) {
            if (! in_array($day->dayOfWeekIso, config('clinic.open_days'), true)) {
                return $day;
            }

            $day->addDay();
        }

        return null;
    }

    /** @return array{0: int, 1: int, 2: int} baslangic dakikasi, bitis dakikasi, aralik */
    private function grid(): array
    {
        [$sh, $sm] = array_map('intval', explode(':', config('clinic.start_time')));
        [$eh, $em] = array_map('intval', explode(':', config('clinic.end_time')));

        return [$sh * 60 + $sm, $eh * 60 + $em, max(1, (int) config('clinic.slot_minutes'))];
    }

    private function at(Carbon $day, int $minuteOfDay): Carbon
    {
        return $day->copy()->setTime(intdiv($minuteOfDay, 60), $minuteOfDay % 60);
    }

    private function slotsUrl(Doctor $doctor, Carbon|string $date): string
    {
        return "/api/doctors/{$doctor->id}/slots?date=" . ($date instanceof Carbon ? $date->toDateString() : $date);
    }

    private function times(string $url): array
    {
        return array_column($this->getJson($url)->assertOk()->json('slots'), 'time');
    }

    private function format(int $minuteOfDay): string
    {
        return sprintf('%02d:%02d', intdiv($minuteOfDay, 60), $minuteOfDay % 60);
    }

    public function test_the_new_endpoints_require_a_token(): void
    {
        $this->getJson('/api/specialties')->assertStatus(401);
        $this->getJson('/api/doctors/1/slots?date=' . $this->openDay()->toDateString())->assertStatus(401);
    }

    public function test_the_language_follows_the_accept_language_header(): void
    {
        $this->makeDoctor($this->makeUser('doctor'), 'Kardiyoloji');
        Sanctum::actingAs($this->patientUser());

        $label = fn ($response) => collect($response->assertOk()->json())->firstWhere('key', 'Kardiyoloji')['label'];

        $this->assertSame(trans('specialties.Kardiyoloji', [], 'tr'), $label($this->getJson('/api/specialties')));
        $this->assertSame(trans('specialties.Kardiyoloji', [], 'de'), $label($this->withHeader('Accept-Language', 'de-DE,de;q=0.9,en;q=0.8')->getJson('/api/specialties')));
        $this->assertSame(trans('specialties.Kardiyoloji', [], 'ja'), $label($this->withHeader('Accept-Language', 'xx,ja;q=0.8')->getJson('/api/specialties')));
        $this->assertSame(trans('specialties.Kardiyoloji', [], 'tr'), $label($this->withHeader('Accept-Language', 'xx-YY')->getJson('/api/specialties')));
    }

    public function test_the_specialty_list_has_real_doctor_counts_and_icons(): void
    {
        $this->makeDoctor($this->makeUser('doctor'), 'Kardiyoloji');
        $this->makeDoctor($this->makeUser('doctor'), 'Kardiyoloji');
        $this->makeDoctor($this->makeUser('doctor'), 'Dahiliye');
        Sanctum::actingAs($this->patientUser());

        $list = collect($this->getJson('/api/specialties')->assertOk()->json());

        $this->assertCount(count(Specialties::keys()), $list);
        $this->assertSame(2, $list->firstWhere('key', 'Kardiyoloji')['doctor_count']);
        $this->assertSame(1, $list->firstWhere('key', 'Dahiliye')['doctor_count']);
        $this->assertSame(0, $list->firstWhere('key', 'Ortopedi')['doctor_count']);
        $this->assertNotNull($list->firstWhere('key', 'Kardiyoloji')['icon_url']);
    }

    public function test_the_doctor_list_filters_and_gives_photo_addresses_without_emails(): void
    {
        $heart = $this->makeDoctor(User::factory()->create(['role' => 'doctor', 'name' => 'Dr. Ayse Kalp']), 'Kardiyoloji');
        $nerve = $this->makeDoctor(User::factory()->create(['role' => 'doctor', 'name' => 'Dr. Mehmet Sinir']), 'Nöroloji');
        Sanctum::actingAs($this->patientUser());

        $all = $this->getJson('/api/doctors')->assertOk()->json();
        $this->assertCount(2, $all);

        foreach ($all as $row) {
            $this->assertArrayHasKey('specialty_label', $row);
            $this->assertArrayNotHasKey('email', $row);

            $file = public_path("images/doctors/doctor-{$row['id']}.jpg");
            is_file($file)
                ? $this->assertStringEndsWith("doctor-{$row['id']}.jpg", $row['photo_url'])
                : $this->assertNull($row['photo_url']);
        }

        $this->assertSame([$heart->id], array_column($this->getJson('/api/doctors?specialty=Kardiyoloji')->json(), 'id'));
        $this->assertSame([$nerve->id], array_column($this->getJson('/api/doctors?search=Sinir')->json(), 'id'));
        $this->assertCount(2, $this->getJson('/api/doctors?specialty=hack')->json());
    }

    public function test_an_open_day_gives_the_full_slot_grid(): void
    {
        $doctor = $this->makeDoctor($this->makeUser('doctor'));
        Sanctum::actingAs($this->patientUser());
        $day = $this->openDay();
        [$start, $end, $step] = $this->grid();

        $expected = [];
        for ($minute = $start; $minute < $end; $minute += $step) {
            $expected[] = $this->format($minute);
        }

        $response = $this->getJson($this->slotsUrl($doctor, $day))->assertOk();

        $this->assertSame($expected, array_column($response->json('slots'), 'time'));
        $response->assertJsonPath('date', $day->toDateString())
            ->assertJsonPath('doctor_id', $doctor->id)
            ->assertJsonPath('message', null);
    }

    public function test_slots_the_doctor_has_already_booked_are_removed(): void
    {
        $doctor = $this->makeDoctor($this->makeUser('doctor'));
        $other = $this->makePatient($this->makeUser('patient'));
        Sanctum::actingAs($this->patientUser());
        $day = $this->openDay();
        [$start, , $step] = $this->grid();

        Appointment::create(['patient_id' => $other->id, 'doctor_id' => $doctor->id, 'scheduled_at' => $this->at($day, $start + $step), 'status' => 'confirmed']);

        $times = $this->times($this->slotsUrl($doctor, $day));

        $this->assertNotContains($this->format($start + $step), $times);
        $this->assertContains($this->format($start), $times);
    }

    public function test_the_patients_own_other_appointment_blocks_the_slot_but_cancelled_ones_do_not(): void
    {
        $doctor = $this->makeDoctor($this->makeUser('doctor'));
        $otherDoctor = $this->makeDoctor($this->makeUser('doctor'));
        $user = $this->patientUser();
        Sanctum::actingAs($user);
        $day = $this->openDay();
        [$start, , $step] = $this->grid();

        Appointment::create(['patient_id' => $user->patient->id, 'doctor_id' => $otherDoctor->id, 'scheduled_at' => $this->at($day, $start), 'status' => 'confirmed']);
        Appointment::create(['patient_id' => $user->patient->id, 'doctor_id' => $otherDoctor->id, 'scheduled_at' => $this->at($day, $start + $step), 'status' => 'cancelled']);

        $times = $this->times($this->slotsUrl($doctor, $day));

        $this->assertNotContains($this->format($start), $times);
        $this->assertContains($this->format($start + $step), $times);
    }

    public function test_a_closed_day_gives_no_slots_and_a_reason(): void
    {
        $closed = $this->closedDay();

        if ($closed === null) {
            $this->markTestSkipped('Klinik haftanin her gunu acik.');
        }

        $doctor = $this->makeDoctor($this->makeUser('doctor'));
        Sanctum::actingAs($this->patientUser());

        $response = $this->getJson($this->slotsUrl($doctor, $closed))->assertOk();

        $this->assertSame([], $response->json('slots'));
        $this->assertSame(trans('flash.booking_outside_hours', [], 'tr'), $response->json('message'));
    }

    public function test_doctor_leave_and_clinic_holidays_give_no_slots_and_a_reason(): void
    {
        $doctor = $this->makeDoctor($this->makeUser('doctor'));
        Sanctum::actingAs($this->patientUser());

        $leaveDay = $this->openDay(3);
        TimeOff::create(['doctor_id' => $doctor->id, 'starts_on' => $leaveDay->toDateString(), 'ends_on' => $leaveDay->toDateString(), 'reason' => 'Izin']);

        $holiday = $this->openDay(6);
        TimeOff::create(['doctor_id' => null, 'starts_on' => $holiday->toDateString(), 'ends_on' => $holiday->toDateString(), 'reason' => 'Tatil']);

        $leave = $this->getJson($this->slotsUrl($doctor, $leaveDay))->assertOk();
        $this->assertSame([], $leave->json('slots'));
        $this->assertSame(trans('flash.doctor_on_leave', [], 'tr'), $leave->json('message'));

        $closed = $this->getJson($this->slotsUrl($doctor, $holiday))->assertOk();
        $this->assertSame([], $closed->json('slots'));
        $this->assertSame(trans('flash.clinic_closed_day', [], 'tr'), $closed->json('message'));
    }

    public function test_a_recent_no_show_blocks_every_day(): void
    {
        $doctor = $this->makeDoctor($this->makeUser('doctor'));
        $otherDoctor = $this->makeDoctor($this->makeUser('doctor'));
        $user = $this->patientUser();
        Sanctum::actingAs($user);

        Appointment::create(['patient_id' => $user->patient->id, 'doctor_id' => $otherDoctor->id, 'scheduled_at' => now()->subDay(), 'status' => 'no_show']);

        $response = $this->getJson($this->slotsUrl($doctor, $this->openDay()))->assertOk();

        $this->assertSame([], $response->json('slots'));
        $this->assertNotEmpty($response->json('message'));
    }

    public function test_the_date_is_validated(): void
    {
        $doctor = $this->makeDoctor($this->makeUser('doctor'));
        Sanctum::actingAs($this->patientUser());

        $this->getJson("/api/doctors/{$doctor->id}/slots")->assertStatus(422)->assertJsonValidationErrors('date');
        $this->getJson($this->slotsUrl($doctor, now()->subDay()->toDateString()))->assertStatus(422)->assertJsonValidationErrors('date');
        $this->getJson($this->slotsUrl($doctor, now()->addDays(31)->toDateString()))->assertStatus(422)->assertJsonValidationErrors('date');
        $this->getJson($this->slotsUrl($doctor, '20-11-2026'))->assertStatus(422)->assertJsonValidationErrors('date');

        $this->getJson($this->slotsUrl($doctor, now()->addDays(30)->toDateString()))->assertOk();
        $this->getJson($this->slotsUrl($doctor, now()->toDateString()))->assertOk();
    }

    public function test_only_patients_with_a_profile_can_ask_and_unknown_doctors_are_404(): void
    {
        $doctor = $this->makeDoctor($this->makeUser('doctor'));
        $url = $this->slotsUrl($doctor, $this->openDay());

        Sanctum::actingAs($this->makeUser('doctor'));
        $this->getJson($url)->assertStatus(403);

        Sanctum::actingAs($this->makeUser('admin'));
        $this->getJson($url)->assertStatus(403);

        Sanctum::actingAs($this->makeUser('patient'));
        $this->getJson($url)->assertStatus(422);

        Sanctum::actingAs($this->patientUser());
        $this->getJson($this->slotsUrl($doctor, $this->openDay()))->assertOk();
        $this->getJson('/api/doctors/99999/slots?date=' . $this->openDay()->toDateString())->assertStatus(404);

        $doctor->delete();
        $this->getJson($url)->assertStatus(404);
    }

    public function test_a_listed_slot_can_be_booked_as_it_is(): void
    {
        $doctor = $this->makeDoctor($this->makeUser('doctor'));
        Sanctum::actingAs($this->patientUser());
        $day = $this->openDay();

        $slot = $this->getJson($this->slotsUrl($doctor, $day))->assertOk()->json('slots.1');

        $this->postJson('/api/appointments', ['doctor_id' => $doctor->id, 'scheduled_at' => $slot['starts_at']])->assertStatus(201);

        $this->assertNotContains($slot['time'], $this->times($this->slotsUrl($doctor, $day)));
    }

    public function test_the_appointment_lists_do_not_leak_emails_and_flag_what_can_be_cancelled(): void
    {
        $docUser = User::factory()->create(['role' => 'doctor', 'name' => 'Dr. Liste', 'email' => 'dr.liste@example.com']);
        $doctor = $this->makeDoctor($docUser);
        $patientUser = User::factory()->create(['role' => 'patient', 'name' => 'Hasta Liste', 'email' => 'hasta.liste@example.com']);
        $patient = $this->makePatient($patientUser);

        $future = Appointment::create(['patient_id' => $patient->id, 'doctor_id' => $doctor->id, 'scheduled_at' => $this->openDay()->setTime(10, 0), 'status' => 'confirmed']);
        $past = Appointment::create(['patient_id' => $patient->id, 'doctor_id' => $doctor->id, 'scheduled_at' => now()->subDays(2)->setTime(10, 0), 'status' => 'completed']);

        Sanctum::actingAs($patientUser->fresh());
        $list = collect($this->getJson('/api/appointments')->assertOk()->json());

        $this->assertTrue($list->firstWhere('id', $future->id)['can_cancel']);
        $this->assertFalse($list->firstWhere('id', $past->id)['can_cancel']);
        $this->assertSame('Dr. Liste', $list->firstWhere('id', $future->id)['doctor']['user']['name']);
        $this->assertArrayHasKey('photo_url', $list->firstWhere('id', $future->id)['doctor']);
        $this->assertStringNotContainsString('dr.liste@example.com', json_encode($list->all()));

        Sanctum::actingAs($docUser->fresh());
        $docList = $this->getJson('/api/appointments')->assertOk();

        $this->assertSame('Hasta Liste', $docList->json('0.patient.user.name'));
        $this->assertStringNotContainsString('hasta.liste@example.com', json_encode($docList->json()));
    }
}
