<?php

namespace Tests\Feature;

use App\Models\Prescription;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Tests\Concerns\CreatesClinicData;
use Tests\TestCase;

class DashboardModalsTest extends TestCase
{
    use CreatesClinicData, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        app()->setLocale('tr');
    }

    private function dashboardHtml(User $docUser): string
    {
        return $this->withSession(['locale' => 'tr'])->actingAs($docUser->fresh())
            ->get(route('dashboard'))->assertOk()->getContent();
    }

    public function test_the_prescription_modal_appears_once_per_appointment_row(): void
    {
        $docUser = $this->makeUser('doctor');
        $doctor = $this->makeDoctor($docUser);
        $patient = $this->makePatient($this->makeUser('patient'));
        $appointment = $this->makeAppointment($patient, $doctor, 'completed');
        $id = $appointment->id;

        $html = $this->dashboardHtml($docUser);

        $this->assertSame(1, substr_count($html, route('prescriptions.store', $appointment)));
        $this->assertSame(1, substr_count($html, 'value="prescription_' . $id . '"'));
        $this->assertSame(0, substr_count($html, 'value="prescription_' . $id . '_task"'));
    }

    public function test_a_failed_submission_opens_only_the_modal_that_was_used(): void
    {
        $docUser = $this->makeUser('doctor');
        $doctor = $this->makeDoctor($docUser);
        $patient = $this->makePatient($this->makeUser('patient'));
        $appointment = $this->makeAppointment($patient, $doctor, 'completed');

        $before = preg_match_all('/open(: |\\\\u0022:)true/', $this->dashboardHtml($docUser));

        $html = $this->actingAs($docUser->fresh())->from(route('dashboard'))->followingRedirects()
            ->post(route('prescriptions.store', $appointment), [
                'form_key' => 'prescription_' . $appointment->id,
                'medicine_name' => [''],
                'dosage' => [''],
            ])->assertOk()->getContent();

        $this->assertSame($before + 1, preg_match_all('/open(: |\\\\u0022:)true/', $html));
    }

    public function test_buttons_for_records_that_already_exist_are_hidden(): void
    {
        $docUser = $this->makeUser('doctor');
        $doctor = $this->makeDoctor($docUser);
        $patient = $this->makePatient($this->makeUser('patient'));
        $appointment = $this->makeAppointment($patient, $doctor, 'completed');

        $prescription = Prescription::create(['appointment_id' => $appointment->id]);
        $prescription->items()->create(['medicine_name' => 'Parol', 'dosage' => 'Gunde 2']);

        $html = $this->dashboardHtml($docUser);

        $this->assertSame(0, substr_count($html, route('prescriptions.store', $appointment)));
        $this->assertStringContainsString(route('lab-results.store', $appointment), $html);
        $this->assertStringContainsString(route('encounters.edit', $appointment), $html);
        $this->assertStringNotContainsString('/appointments/' . $appointment->id . '/invoice', $html);
    }

    public function test_the_doctor_dashboard_does_not_query_per_appointment(): void
    {
        $docUser = $this->makeUser('doctor');
        $doctor = $this->makeDoctor($docUser);

        for ($i = 0; $i < 2; $i++) {
            $this->makeAppointment($this->makePatient($this->makeUser('patient')), $doctor, 'completed');
        }
        $few = $this->queriesFor($docUser);

        for ($i = 0; $i < 4; $i++) {
            $this->makeAppointment($this->makePatient($this->makeUser('patient')), $doctor, 'completed');
        }
        $many = $this->queriesFor($docUser);

        $this->assertSame($few, $many, "Panel sorgu sayisi randevu sayisiyla artiyor: 2 randevuda {$few}, 6 randevuda {$many}");
    }

    private function queriesFor(User $docUser): int
    {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->dashboardHtml($docUser);
        $count = count(DB::getQueryLog());
        DB::disableQueryLog();

        return $count;
    }
}
