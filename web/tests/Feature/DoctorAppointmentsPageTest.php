<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Facades\Mail;
use Tests\Concerns\CreatesClinicData;
use Tests\TestCase;

class DoctorAppointmentsPageTest extends TestCase
{
    use CreatesClinicData, RefreshDatabase;

    private int $slotCounter = 0;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        app()->setLocale('tr');
    }

    private function doctorUser(): User
    {
        $user = $this->makeUser('doctor');
        $this->makeDoctor($user);

        return $user->fresh();
    }

    private function appointmentFor(User $docUser, string $patientName, string $status = 'confirmed', ?Carbon $at = null): Appointment
    {
        $patient = $this->makePatient(User::factory()->create(['role' => 'patient', 'name' => $patientName]));

        return Appointment::create([
            'patient_id' => $patient->id,
            'doctor_id' => $docUser->doctor->id,
            'scheduled_at' => $at ?? now()->addDays(2)->setTime(8, 0)->addMinutes(30 * ++$this->slotCounter),
            'status' => $status,
        ]);
    }

    public function test_only_doctors_can_open_the_page(): void
    {
        $this->get(route('doctor.appointments'))->assertRedirect(route('login'));

        $patientUser = $this->makeUser('patient');
        $this->makePatient($patientUser);

        $this->actingAs($patientUser)->get(route('doctor.appointments'))->assertForbidden();
        $this->actingAs($this->makeUser('admin'))->get(route('doctor.appointments'))->assertForbidden();
        $this->actingAs($this->doctorUser())->get(route('doctor.appointments'))->assertOk();
    }

    public function test_it_lists_only_the_doctors_own_appointments(): void
    {
        $mine = $this->doctorUser();
        $other = $this->doctorUser();
        $this->appointmentFor($mine, 'Hasta Benim');
        $this->appointmentFor($other, 'Hasta Baskasi');

        $this->withSession(['locale' => 'tr'])->actingAs($mine)->get(route('doctor.appointments'))->assertOk()
            ->assertSee('Hasta Benim')
            ->assertDontSee('Hasta Baskasi');
    }

    public function test_the_search_filters_by_patient_name(): void
    {
        $doc = $this->doctorUser();
        $this->appointmentFor($doc, 'Ayse Arama');
        $this->appointmentFor($doc, 'Mehmet Baska');

        $this->actingAs($doc)->get(route('doctor.appointments', ['search' => 'Arama']))->assertOk()
            ->assertViewHas('appointments', fn ($page) => $page->count() === 1 && $page->first()->patient->user->name === 'Ayse Arama');
    }

    public function test_the_status_filter_works_and_an_invalid_status_is_ignored(): void
    {
        $doc = $this->doctorUser();
        $this->appointmentFor($doc, 'Hasta Bir', 'completed');
        $this->appointmentFor($doc, 'Hasta Iki', 'confirmed');

        $this->actingAs($doc)->get(route('doctor.appointments', ['status' => 'completed']))
            ->assertViewHas('appointments', fn ($page) => $page->count() === 1 && $page->first()->status === 'completed');

        $this->get(route('doctor.appointments', ['status' => 'hack']))
            ->assertViewHas('appointments', fn ($page) => $page->count() === 2);
    }

    public function test_the_list_is_paginated(): void
    {
        $doc = $this->doctorUser();

        for ($i = 1; $i <= 17; $i++) {
            $this->appointmentFor($doc, "Sayfa Hasta {$i}", 'confirmed', now()->addDays(2)->setTime(8, 0)->addMinutes($i));
        }

        $this->actingAs($doc)->get(route('doctor.appointments'))
            ->assertViewHas('appointments', fn ($page) => $page->count() === 15 && $page->total() === 17);
        $this->get(route('doctor.appointments', ['page' => 2]))
            ->assertViewHas('appointments', fn ($page) => $page->count() === 2);
    }

    public function test_the_rows_keep_their_action_buttons(): void
    {
        $doc = $this->doctorUser();
        $done = $this->appointmentFor($doc, 'Hasta Tamam', 'completed');
        $this->appointmentFor($doc, 'Hasta Onayli', 'confirmed');

        $this->withSession(['locale' => 'tr'])->actingAs($doc)->get(route('doctor.appointments'))->assertOk()
            ->assertSee(route('prescriptions.store', $done), false)
            ->assertSee(route('encounters.edit', $done), false)
            ->assertSee('value="cancelled"', false);
    }

    public function test_the_sidebar_links_to_the_page_for_doctors_only(): void
    {
        $this->actingAs($this->doctorUser())->get(route('notifications.index'))->assertOk()
            ->assertSee(route('doctor.appointments'), false);

        $patientUser = $this->makeUser('patient');
        $this->makePatient($patientUser);

        $this->actingAs($patientUser)->get(route('notifications.index'))->assertOk()
            ->assertDontSee(route('doctor.appointments'), false);
    }

    public function test_the_dashboard_no_longer_holds_the_full_list_or_its_search(): void
    {
        $this->withSession(['locale' => 'tr'])->actingAs($this->doctorUser())->get(route('dashboard'))->assertOk()
            ->assertDontSee(__('dashboard.search_patient_placeholder'));
    }

    public function test_the_dashboard_splits_today_overdue_and_upcoming_appointments(): void
    {
        $doc = $this->doctorUser();
        $today = $this->appointmentFor($doc, 'Hasta Bugun', 'confirmed', now()->startOfDay()->addHours(12));
        $overdue = $this->appointmentFor($doc, 'Hasta Gecikmis', 'confirmed', now()->subDays(3)->setTime(9, 0));
        $future = $this->appointmentFor($doc, 'Hasta Gelecek', 'confirmed', now()->addDays(3)->setTime(9, 0));
        $oldDone = $this->appointmentFor($doc, 'Hasta Eski', 'completed', now()->subDays(5)->setTime(9, 0));

        $this->withSession(['locale' => 'tr'])->actingAs($doc)->get(route('dashboard'))->assertOk()
            ->assertViewHas('todayAppointments', function ($list) use ($today, $overdue, $future, $oldDone) {
                $ids = $list->pluck('id');

                return $ids->contains($today->id) && $ids->contains($overdue->id) && ! $ids->contains($future->id) && ! $ids->contains($oldDone->id);
            })
            ->assertViewHas('upcomingAppointments', function ($list) use ($today, $overdue, $future, $oldDone) {
                $ids = $list->pluck('id');

                return $ids->contains($future->id) && ! $ids->contains($today->id) && ! $ids->contains($overdue->id) && ! $ids->contains($oldDone->id);
            });
    }

    public function test_the_dashboard_shows_friendly_empty_states(): void
    {
        $this->withSession(['locale' => 'tr'])->actingAs($this->doctorUser())->get(route('dashboard'))->assertOk()
            ->assertSee(__('dashboard.no_today'))
            ->assertSee(__('dashboard.no_upcoming'))
            ->assertSee(__('dashboard.today_schedule'))
            ->assertSee(__('dashboard.upcoming_schedule'));
    }

    public function test_the_translations_exist_in_every_language(): void
    {
        $missing = [];

        foreach (['tr', 'en', 'de', 'fr', 'ru', 'ar', 'es', 'it', 'zh', 'ja'] as $locale) {
            foreach (['today_schedule', 'upcoming_schedule', 'view_all', 'all_statuses', 'no_today', 'no_upcoming'] as $key) {
                if (! Lang::hasForLocale("dashboard.{$key}", $locale)) {
                    $missing[] = "{$locale}:{$key}";
                }
            }
        }

        $this->assertSame([], $missing, 'Eksik ceviri: ' . implode(', ', $missing));
    }
}
