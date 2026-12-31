<?php

namespace Tests\Feature;

use App\Models\Doctor;
use App\Models\Invoice;
use App\Models\LabResult;
use App\Models\Patient;
use App\Models\Prescription;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Tests\Concerns\CreatesClinicData;
use Tests\TestCase;

class QueryScalingTest extends TestCase
{
    use CreatesClinicData, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        app()->setLocale('tr');
    }

    /** Her kayit icin farkli bir hasta ve doktor kullanilir; kayit basina sorgu varsa yakalanir. */
    private function seedRecords(int $count, ?Patient $patient = null, ?Doctor $doctor = null): void
    {
        for ($i = 0; $i < $count; $i++) {
            $currentPatient = $patient ?? $this->makePatient($this->makeUser('patient'));
            $currentDoctor = $doctor ?? $this->makeDoctor($this->makeUser('doctor'));
            $appointment = $this->makeAppointment($currentPatient, $currentDoctor, 'completed');

            $prescription = Prescription::create(['appointment_id' => $appointment->id, 'notes' => 'Not']);
            $prescription->items()->create(['medicine_name' => 'Parol', 'dosage' => 'Gunde 2']);

            LabResult::create([
                'patient_id' => $currentPatient->id,
                'doctor_id' => $currentDoctor->id,
                'appointment_id' => $appointment->id,
                'test_name' => 'Hemogram',
                'result' => 'Normal',
                'tested_at' => now()->toDateString(),
            ]);

            Invoice::create([
                'appointment_id' => $appointment->id,
                'amount' => 450,
                'sgk_covered_amount' => 0,
                'patient_payable_amount' => 450,
                'status' => 'unpaid',
            ]);
        }
    }

    private function queryCount(User $user, string $url): int
    {
        // Ilk istek onbellek ve tek seferlik sorgulari isitir; olcum ikincisinde yapilir.
        $this->withSession(['locale' => 'tr'])->actingAs($user->fresh())->get($url)->assertOk();

        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->withSession(['locale' => 'tr'])->actingAs($user->fresh())->get($url)->assertOk();
        $count = count(DB::getQueryLog());
        DB::disableQueryLog();

        return $count;
    }

    /** @param list<string> $urls */
    private function assertDoesNotScale(User $user, array $urls, callable $addMore): void
    {
        $few = [];
        foreach ($urls as $url) {
            $few[$url] = $this->queryCount($user, $url);
        }

        $addMore();

        foreach ($urls as $url) {
            $many = $this->queryCount($user, $url);

            $this->assertLessThanOrEqual(
                $few[$url] + 2,
                $many,
                "{$url}: 2 kayitta {$few[$url]} sorgu, 6 kayitta {$many} sorgu (kayit basina sorgu atiyor olabilir)"
            );
        }
    }

    public function test_patient_pages_do_not_query_per_record(): void
    {
        $user = $this->makeUser('patient');
        $patient = $this->makePatient($user);
        $this->seedRecords(2, $patient);

        $this->assertDoesNotScale(
            $user,
            ['/dashboard', '/medical-records', '/medical-records/timeline', '/patient/visits', '/notifications'],
            fn () => $this->seedRecords(4, $patient)
        );
    }

    public function test_doctor_pages_do_not_query_per_record(): void
    {
        $user = $this->makeUser('doctor');
        $doctor = $this->makeDoctor($user);
        $this->seedRecords(2, null, $doctor);

        $this->assertDoesNotScale(
            $user,
            ['/dashboard', '/doctor/appointments', '/doctor/records', '/doctor/calendar'],
            fn () => $this->seedRecords(4, null, $doctor)
        );
    }

    public function test_admin_pages_do_not_query_per_record(): void
    {
        $user = $this->makeUser('admin');
        $this->seedRecords(2);

        $this->assertDoesNotScale(
            $user,
            ['/admin/dashboard', '/admin/appointments', '/admin/patients', '/admin/doctors', '/admin/payments'],
            fn () => $this->seedRecords(4)
        );
    }

    public function test_staff_pages_do_not_query_per_record(): void
    {
        $user = $this->makeUser('staff');
        $this->seedRecords(2);

        $this->assertDoesNotScale(
            $user,
            ['/staff', '/staff/patients', '/staff/appointments'],
            fn () => $this->seedRecords(4)
        );
    }
}
