<?php

namespace Tests\Feature;

use App\Models\Doctor;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\CreatesClinicData;
use Tests\TestCase;

class BookingWizardTest extends TestCase
{
    use CreatesClinicData, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        app()->setLocale('tr');
    }

    private function doctorWithHistory(string $name, string $specialty = 'Kardiyoloji'): Doctor
    {
        $doctor = $this->makeDoctor(User::factory()->create(['role' => 'doctor', 'name' => $name]), $specialty);
        $patient = $this->makePatient($this->makeUser('patient'));

        for ($i = 0; $i < 3; $i++) {
            $this->makeAppointment($patient, $doctor, 'completed');
        }

        return $doctor;
    }

    private function wizardQueries(User $patientUser): int
    {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->withSession(['locale' => 'tr'])->actingAs($patientUser->fresh())->get(route('appointments.book'))->assertOk();
        $count = count(DB::getQueryLog());
        DB::disableQueryLog();

        return $count;
    }

    public function test_the_wizard_does_not_query_per_doctor(): void
    {
        $patientUser = $this->makeUser('patient');
        $this->makePatient($patientUser);

        for ($i = 1; $i <= 2; $i++) {
            $this->doctorWithHistory("Dr. Sihirbaz {$i}");
        }
        $few = $this->wizardQueries($patientUser);

        for ($i = 3; $i <= 6; $i++) {
            $this->doctorWithHistory("Dr. Sihirbaz {$i}");
        }
        $many = $this->wizardQueries($patientUser);

        $this->assertSame($few, $many, "Sihirbaz: 2 doktorda {$few}, 6 doktorda {$many} sorgu");
    }
}
