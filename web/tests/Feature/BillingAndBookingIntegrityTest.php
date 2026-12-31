<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Invoice;
use App\Models\Prescription;
use App\Models\PrescriptionItem;
use App\Support\SlotFinder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\CreatesClinicData;
use Tests\TestCase;

/** Randevu ufku, aylik gelir, SGK payi, yogun doktor siralamasi ve recete butunlugu. */
class BillingAndBookingIntegrityTest extends TestCase
{
    use CreatesClinicData, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        $this->travelTo(Carbon::parse('2027-03-10 09:00'));
    }

    public function test_patients_cannot_book_beyond_the_horizon_on_web_or_api(): void
    {
        $doctor = $this->makeDoctor($this->makeUser('doctor'));
        $user = $this->makeUser('patient');
        $this->makePatient($user);

        $far = today()->addDays(SlotFinder::HORIZON_DAYS + 1)->nextWeekday()->setTime(10, 0);
        $veryFar = today()->addYears(20)->nextWeekday()->setTime(10, 0);
        $message = __('flash.booking_too_far', ['days' => SlotFinder::HORIZON_DAYS], 'tr');

        foreach ([$far, $veryFar] as $at) {
            $payload = ['doctor_id' => $doctor->id, 'scheduled_at' => $at->format('Y-m-d H:i')];
            $this->withSession(['locale' => 'tr'])->actingAs($user)->post(route('appointments.store'), $payload)->assertSessionHasErrors(['scheduled_at' => $message]);
        }

        Sanctum::actingAs($user);
        $this->postJson('/api/appointments', ['doctor_id' => $doctor->id, 'scheduled_at' => $veryFar->format('Y-m-d H:i')])->assertStatus(422);

        $this->assertSame(0, Appointment::count());
    }

    public function test_the_last_day_of_the_horizon_can_still_be_booked(): void
    {
        $this->travelTo(Carbon::parse('2027-03-10 09:00'));
        $doctor = $this->makeDoctor($this->makeUser('doctor'));
        $user = $this->makeUser('patient');
        $this->makePatient($user);
        $last = today()->addDays(SlotFinder::HORIZON_DAYS)->setTime(17, 30);
        $this->assertTrue($last->isWeekday());

        $this->actingAs($user)->post(route('appointments.store'), [
            'doctor_id' => $doctor->id,
            'scheduled_at' => $last->format('Y-m-d H:i'),
        ])->assertSessionHasNoErrors();

        $this->assertSame(1, Appointment::count());
    }

    public function test_an_admin_cannot_move_an_appointment_beyond_the_horizon(): void
    {
        $appointment = $this->makeAppointment($this->makePatient($this->makeUser('patient')), $this->makeDoctor($this->makeUser('doctor')));

        $this->actingAs($this->makeUser('admin'))->patch(route('admin.appointments.update', $appointment), [
            'status' => 'confirmed',
            'scheduled_at' => today()->addYears(2)->nextWeekday()->setTime(10, 0)->format('Y-m-d H:i'),
        ])->assertSessionHasErrors('scheduled_at');
    }

    public function test_monthly_revenue_follows_the_payment_date(): void
    {
        $doctor = $this->makeDoctor($this->makeUser('doctor'));
        $patient = $this->makePatient($this->makeUser('patient'));

        $make = function (float $amount, string $issued, string $paid) use ($doctor, $patient) {
            $invoice = Invoice::create([
                'appointment_id' => $this->makeAppointment($patient, $doctor, 'completed')->id,
                'amount' => $amount, 'patient_payable_amount' => $amount, 'status' => 'paid', 'paid_at' => $paid,
            ]);
            Invoice::whereKey($invoice->id)->update(['created_at' => $issued]);
        };
        $make(700, '2027-02-20 10:00', '2027-03-02 10:00');
        $make(300, '2027-03-01 10:00', '2027-03-05 10:00');
        $make(999, '2027-02-01 10:00', '2027-02-02 10:00');

        $this->actingAs($this->makeUser('admin'))->get(route('admin.dashboard'))
            ->assertOk()
            ->assertViewHas('monthlyRevenue', fn ($total) => (float) $total === 1000.0);
    }

    public function test_busiest_doctors_ignore_cancelled_appointments(): void
    {
        $patient = $this->makePatient($this->makeUser('patient'));
        $cancelledOften = $this->makeDoctor($this->makeUser('doctor'));
        $busy = $this->makeDoctor($this->makeUser('doctor'), 'Dahiliye');

        foreach (range(1, 3) as $i) {
            $this->makeAppointment($patient, $cancelledOften, 'cancelled');
        }
        $this->makeAppointment($patient, $busy, 'completed');

        $this->actingAs($this->makeUser('admin'))->get(route('admin.dashboard'))->assertOk()
            ->assertViewHas('topDoctors', fn ($doctors) => $doctors->first()->id === $busy->id
                && $doctors->firstWhere('id', $cancelledOften->id)->appointments_count === 0);
    }

    public function test_marking_paid_recalculates_the_sgk_share(): void
    {
        $patient = $this->makePatient($this->makeUser('patient'));
        $invoice = Invoice::create([
            'appointment_id' => $this->makeAppointment($patient, $this->makeDoctor($this->makeUser('doctor')), 'completed')->id,
            'amount' => 1000, 'sgk_covered_amount' => 0, 'patient_payable_amount' => 1000, 'status' => 'unpaid',
        ]);
        $patient->update(['has_sgk' => true]);

        $this->actingAs($this->makeUser('admin'))->patch(route('admin.invoices.markPaid', $invoice));

        $invoice->refresh();
        $this->assertSame('paid', $invoice->status);
        $this->assertEquals(700, $invoice->sgk_covered_amount);
        $this->assertEquals(300, $invoice->patient_payable_amount);
    }

    public function test_marking_paid_through_the_api_recalculates_the_sgk_share_without_exposing_the_patient(): void
    {
        $patient = $this->makePatient($this->makeUser('patient'));
        $patient->update(['has_sgk' => true]);
        $invoice = Invoice::create([
            'appointment_id' => $this->makeAppointment($patient, $this->makeDoctor($this->makeUser('doctor')), 'completed')->id,
            'amount' => 2000, 'sgk_covered_amount' => 0, 'patient_payable_amount' => 2000, 'status' => 'unpaid',
        ]);

        Sanctum::actingAs($this->makeUser('admin'));
        $this->patchJson("/api/invoices/{$invoice->id}/pay")->assertOk()->assertJsonMissingPath('appointment');

        $this->assertEquals(1000, $invoice->fresh()->sgk_covered_amount);
        $this->assertEquals(1000, $invoice->fresh()->patient_payable_amount);
    }

    public function test_a_failed_medicine_leaves_no_partial_prescription(): void
    {
        $doctorUser = $this->makeUser('doctor');
        $appointment = $this->makeAppointment($this->makePatient($this->makeUser('patient')), $this->makeDoctor($doctorUser), 'completed');
        PrescriptionItem::creating(fn (PrescriptionItem $item) => $item->medicine_name === 'Hatali' ? throw new \RuntimeException('test') : null);

        $this->actingAs($doctorUser)->post(route('prescriptions.store', $appointment), [
            'medicine_name' => ['Parol', 'Hatali'], 'dosage' => ['1x1', '1x1'],
        ])->assertStatus(500);
        $this->assertSame(0, Prescription::count());

        Sanctum::actingAs($doctorUser);
        $this->postJson('/api/prescriptions', [
            'appointment_id' => $appointment->id,
            'items' => [['medicine_name' => 'Parol', 'dosage' => '1x1'], ['medicine_name' => 'Hatali', 'dosage' => '1x1']],
        ])->assertStatus(500);
        $this->assertSame(0, Prescription::count());
        $this->assertSame(0, PrescriptionItem::count());
    }
}
