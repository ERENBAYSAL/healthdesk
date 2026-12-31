<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\Patient;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\Concerns\CreatesClinicData;
use Tests\TestCase;

class DoctorInvoiceVisibilityTest extends TestCase
{
    use CreatesClinicData, RefreshDatabase;

    /** @return array{0: User, 1: Patient} */
    private function scene(): array
    {
        $doctorUser = $this->makeUser('doctor');
        $doctor = $this->makeDoctor($doctorUser);
        $patient = $this->makePatient($this->makeUser('patient'));
        $appointment = $this->makeAppointment($patient, $doctor, 'completed');

        Invoice::create([
            'appointment_id' => $appointment->id,
            'amount' => 4321.5,
            'sgk_covered_amount' => 0,
            'patient_payable_amount' => 4321.5,
            'status' => 'unpaid',
        ]);

        return [$doctorUser, $patient];
    }

    private function recordsUrl(): string
    {
        $route = collect(Route::getRoutes()->getRoutes())
            ->first(fn ($r) => str_contains($r->getActionName(), 'DoctorRecordsController@index'));

        $this->assertNotNull($route, 'doktor kayitlari rotasi bulunamadi');

        return '/' . ltrim($route->uri(), '/');
    }

    private function assertNoInvoiceAmount($response): void
    {
        $response->assertOk();

        foreach (['4,321.50', '4.321,50', '4321.5', '4321,5'] as $amount) {
            $response->assertDontSee($amount, false);
        }
    }

    public function test_the_doctor_records_page_has_no_invoice_section(): void
    {
        [$doctorUser] = $this->scene();

        $this->assertNoInvoiceAmount($this->withSession(['locale' => 'tr'])->actingAs($doctorUser)->get($this->recordsUrl()));
    }

    public function test_the_other_doctor_pages_do_not_show_invoice_amounts_either(): void
    {
        [$doctorUser, $patient] = $this->scene();

        foreach ([route('dashboard'), route('doctor.appointments'), route('doctor.patient-history', $patient)] as $url) {
            $this->assertNoInvoiceAmount($this->withSession(['locale' => 'tr'])->actingAs($doctorUser)->get($url));
        }
    }
}
