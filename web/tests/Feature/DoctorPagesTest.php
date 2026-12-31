<?php

namespace Tests\Feature;

use App\Models\Doctor;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\CreatesClinicData;
use Tests\TestCase;

class DoctorPagesTest extends TestCase
{
    use CreatesClinicData, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        app()->setLocale('tr');
    }

    private function doctorWithHistory(int $visits, string $name, string $specialty = 'Kardiyoloji'): Doctor
    {
        $doctor = $this->makeDoctor(User::factory()->create(['role' => 'doctor', 'name' => $name]), $specialty);
        $patient = $this->makePatient($this->makeUser('patient'));

        for ($i = 0; $i < $visits; $i++) {
            $this->makeAppointment($patient, $doctor, 'completed');
        }

        return $doctor;
    }

    private function listQueries(?User $user): int
    {
        DB::flushQueryLog();
        DB::enableQueryLog();

        $request = $this->withSession(['locale' => 'tr']);
        if ($user) {
            $request = $request->actingAs($user->fresh());
        }
        $request->get(route('doctors.index'))->assertOk();

        $count = count(DB::getQueryLog());
        DB::disableQueryLog();

        return $count;
    }

    public function test_updating_the_doctor_profile_without_a_profile_redirects(): void
    {
        $user = $this->makeUser('doctor');

        $this->actingAs($user)->patch(route('doctor.profile.update'), ['specialty' => 'Kardiyoloji'])
            ->assertRedirect(route('doctor.profile.create'));
    }

    public function test_the_calendar_survives_invalid_week_values(): void
    {
        $user = $this->makeUser('doctor');
        $this->makeDoctor($user);
        $this->actingAs($user);

        foreach (['###', '2026-13-45'] as $bad) {
            $this->get(route('doctor.calendar', ['week' => $bad]))->assertOk();
        }

        $this->get(route('doctor.calendar') . '?week[]=x')->assertOk();
    }

    public function test_the_calendar_shows_the_requested_week(): void
    {
        $user = $this->makeUser('doctor');
        $this->makeDoctor($user);

        $this->actingAs($user)->get(route('doctor.calendar', ['week' => '2026-11-04']))
            ->assertOk()
            ->assertViewHas('weekStart', fn ($start) => $start->toDateString() === '2026-11-02');
    }

    public function test_the_doctor_list_filters_are_combined_with_and(): void
    {
        $this->doctorWithHistory(0, 'Dr. Alfa', 'Kardiyoloji');
        $this->doctorWithHistory(0, 'Dr. Beta', 'Nöroloji');

        $names = fn (array $query) => $this->withSession(['locale' => 'tr'])->get(route('doctors.index', $query))
            ->assertOk()->viewData('doctors')->map(fn ($doctor) => $doctor->user->name)->all();

        $this->assertSame([], $names(['search' => 'Kardiyoloji', 'specialty' => 'Nöroloji']));
        $this->assertSame(['Dr. Alfa'], $names(['search' => 'Alfa', 'specialty' => 'Kardiyoloji']));
        $this->assertSame(['Dr. Alfa'], $names(['search' => 'Kardiyoloji']));
        $this->assertSame(['Dr. Alfa'], $names(['search' => 'alfa']));
    }

    public function test_the_guest_doctor_list_does_not_query_per_doctor(): void
    {
        for ($i = 1; $i <= 2; $i++) {
            $this->doctorWithHistory(2, "Dr. Liste {$i}");
        }
        $few = $this->listQueries(null);

        for ($i = 3; $i <= 6; $i++) {
            $this->doctorWithHistory(2, "Dr. Liste {$i}");
        }
        $many = $this->listQueries(null);

        $this->assertSame($few, $many, "Misafir listesi: 2 doktorda {$few}, 6 doktorda {$many} sorgu");
    }

    public function test_the_patient_doctor_list_does_not_query_per_doctor(): void
    {
        $patientUser = $this->makeUser('patient');
        $this->makePatient($patientUser);

        for ($i = 1; $i <= 2; $i++) {
            $this->doctorWithHistory(2, "Dr. Liste {$i}");
        }
        $few = $this->listQueries($patientUser);

        for ($i = 3; $i <= 6; $i++) {
            $this->doctorWithHistory(2, "Dr. Liste {$i}");
        }
        $many = $this->listQueries($patientUser);

        $this->assertSame($few, $many, "Hasta listesi: 2 doktorda {$few}, 6 doktorda {$many} sorgu");
    }
}
