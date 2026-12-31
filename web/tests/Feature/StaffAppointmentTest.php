<?php

namespace Tests\Feature;

use App\Mail\AppointmentStatusMail;
use App\Models\Appointment;
use App\Models\AuditLog;
use App\Models\Doctor;
use App\Models\Invoice;
use App\Models\Patient;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Tests\Concerns\CreatesClinicData;
use Tests\TestCase;

class StaffAppointmentTest extends TestCase
{
    use CreatesClinicData, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        app()->setLocale('tr');
    }

    private function monday(int $hour = 10, int $minute = 0): Carbon
    {
        return now()->next(Carbon::MONDAY)->startOfDay()->setTime($hour, $minute);
    }

    /** @return array{0: User, 1: Patient, 2: Doctor} */
    private function clinic(): array
    {
        $patientUser = User::factory()->create(['role' => 'patient', 'name' => 'Ayse Hasta']);
        $patient = $this->makePatient($patientUser);
        $doctor = $this->makeDoctor(User::factory()->create(['role' => 'doctor', 'name' => 'Dr. Demir']));

        return [$patientUser, $patient, $doctor];
    }

    private function statusMailsTo(string $email): int
    {
        return Mail::sent(AppointmentStatusMail::class)
            ->merge(Mail::queued(AppointmentStatusMail::class))
            ->filter(fn ($mail) => $mail->hasTo($email))
            ->count();
    }

    public function test_staff_book_an_appointment_for_a_patient(): void
    {
        [, $patient, $doctor] = $this->clinic();
        $staff = $this->makeUser('staff');
        $slot = $this->monday();

        $this->actingAs($staff)->post(route('staff.appointments.store'), [
            'patient_id' => $patient->id,
            'doctor_id' => $doctor->id,
            'scheduled_at' => $slot->format('Y-m-d\TH:i'),
        ])->assertRedirect(route('staff.appointments.index'));

        $appointment = Appointment::firstOrFail();
        $this->assertSame($patient->id, $appointment->patient_id);
        $this->assertSame($doctor->id, $appointment->doctor_id);
        $this->assertSame('confirmed', $appointment->status);
        $this->assertTrue($appointment->scheduled_at->equalTo($slot));

        $log = AuditLog::where('subject_type', 'appointment')->where('action', 'created')->where('subject_id', $appointment->id)->first();
        $this->assertNotNull($log);
        $this->assertSame('staff', $log->actor_role);
        $this->assertSame($staff->id, (int) $log->user_id);
    }

    public function test_invalid_bookings_are_rejected(): void
    {
        [, $patient, $doctor] = $this->clinic();
        $deleted = $this->makePatient(User::factory()->create(['role' => 'patient']));
        $deleted->delete();
        $staff = $this->makeUser('staff');
        $base = ['patient_id' => $patient->id, 'doctor_id' => $doctor->id];

        $cases = [
            [$base + ['scheduled_at' => now()->subDay()->format('Y-m-d\TH:i')], 'scheduled_at'],
            [$base + ['scheduled_at' => $this->monday(22)->format('Y-m-d\TH:i')], 'scheduled_at'],
            [$base + ['scheduled_at' => now()->next(Carbon::SATURDAY)->startOfDay()->setTime(10, 0)->format('Y-m-d\TH:i')], 'scheduled_at'],
            [$base + ['scheduled_at' => $this->monday(10, 10)->format('Y-m-d\TH:i')], 'scheduled_at'],
            [['patient_id' => $deleted->id, 'doctor_id' => $doctor->id, 'scheduled_at' => $this->monday()->format('Y-m-d\TH:i')], 'patient_id'],
            [['patient_id' => $patient->id, 'doctor_id' => 999999, 'scheduled_at' => $this->monday()->format('Y-m-d\TH:i')], 'doctor_id'],
        ];

        foreach ($cases as [$data, $field]) {
            $this->actingAs($staff)->from(route('staff.appointments.create', ['patient_id' => $patient->id]))
                ->post(route('staff.appointments.store'), $data)
                ->assertSessionHasErrors($field);
        }

        $this->assertSame(0, Appointment::count());
    }

    public function test_an_occupied_slot_cannot_be_booked_twice(): void
    {
        [, $patient, $doctor] = $this->clinic();
        $other = $this->makePatient(User::factory()->create(['role' => 'patient']));
        $slot = $this->monday();
        Appointment::create(['patient_id' => $other->id, 'doctor_id' => $doctor->id, 'scheduled_at' => $slot, 'status' => 'confirmed']);

        $this->actingAs($this->makeUser('staff'))->from(route('staff.appointments.create', ['patient_id' => $patient->id]))
            ->post(route('staff.appointments.store'), ['patient_id' => $patient->id, 'doctor_id' => $doctor->id, 'scheduled_at' => $slot->format('Y-m-d\TH:i')])
            ->assertSessionHasErrors('scheduled_at');

        $this->assertSame(1, Appointment::count());
    }

    public function test_staff_cancel_a_future_appointment(): void
    {
        [$patientUser, $patient, $doctor] = $this->clinic();
        $staff = $this->makeUser('staff');
        $appointment = Appointment::create(['patient_id' => $patient->id, 'doctor_id' => $doctor->id, 'scheduled_at' => $this->monday(), 'status' => 'confirmed']);

        $this->actingAs($staff)->from(route('staff.appointments.index'))
            ->patch(route('staff.appointments.cancel', $appointment))
            ->assertRedirect(route('staff.appointments.index'));

        $this->assertSame('cancelled', $appointment->fresh()->status);

        $log = AuditLog::where('subject_type', 'appointment')->where('action', 'updated')->where('subject_id', $appointment->id)->latest('id')->first();
        $this->assertNotNull($log);
        $this->assertSame('staff', $log->actor_role);

        $this->assertSame(1, $this->statusMailsTo($patientUser->email));
    }

    public function test_appointments_that_cannot_be_cancelled_are_left_alone(): void
    {
        [, $patient, $doctor] = $this->clinic();
        $staff = $this->makeUser('staff');
        $done = $this->makeAppointment($patient, $doctor, 'completed');
        $started = Appointment::create(['patient_id' => $patient->id, 'doctor_id' => $doctor->id, 'scheduled_at' => now()->subHour(), 'status' => 'confirmed']);

        foreach ([$done, $started] as $appointment) {
            $before = $appointment->status;

            $this->actingAs($staff)->from(route('staff.appointments.index'))
                ->patch(route('staff.appointments.cancel', $appointment))
                ->assertSessionHasErrors('status');

            $this->assertSame($before, $appointment->fresh()->status);
        }
    }

    public function test_staff_collect_an_invoice_and_the_sgk_split_is_recalculated(): void
    {
        [, $patient, $doctor] = $this->clinic();
        $patient->update(['has_sgk' => true]);
        $staff = $this->makeUser('staff');
        $appointment = $this->makeAppointment($patient, $doctor, 'completed');
        $invoice = Invoice::create(['appointment_id' => $appointment->id, 'amount' => 1000, 'sgk_covered_amount' => 0, 'patient_payable_amount' => 1000, 'status' => 'unpaid']);

        $this->actingAs($staff)->from(route('staff.appointments.index'))
            ->post(route('staff.invoices.collect', $invoice))
            ->assertRedirect(route('staff.appointments.index'));

        $invoice->refresh();
        $this->assertSame('paid', $invoice->status);
        $this->assertNotNull($invoice->paid_at);
        $this->assertEquals(700, (float) $invoice->sgk_covered_amount);
        $this->assertEquals(300, (float) $invoice->patient_payable_amount);

        $log = AuditLog::where('subject_type', 'invoice')->where('action', 'updated')->where('subject_id', $invoice->id)->latest('id')->first();
        $this->assertNotNull($log);
        $this->assertSame('staff', $log->actor_role);
        $this->assertSame(['unpaid', 'paid'], $log->changes['status']);
    }

    public function test_collecting_a_paid_invoice_changes_nothing(): void
    {
        [, $patient, $doctor] = $this->clinic();
        $appointment = $this->makeAppointment($patient, $doctor, 'completed');
        $paidAt = now()->subDay()->setMicroseconds(0);
        $invoice = Invoice::create(['appointment_id' => $appointment->id, 'amount' => 500, 'sgk_covered_amount' => 0, 'patient_payable_amount' => 500, 'status' => 'paid', 'card_last_four' => '4242', 'paid_at' => $paidAt]);

        $this->actingAs($this->makeUser('staff'))->from(route('staff.appointments.index'))
            ->post(route('staff.invoices.collect', $invoice))
            ->assertRedirect(route('staff.appointments.index'));

        $fresh = $invoice->fresh();
        $this->assertSame('paid', $fresh->status);
        $this->assertTrue($fresh->paid_at->equalTo($paidAt));
        $this->assertSame('4242', $fresh->card_last_four);
        $this->assertSame(0, AuditLog::where('subject_type', 'invoice')->where('action', 'updated')->count());
    }

    public function test_only_staff_can_use_the_booking_pages(): void
    {
        [, $patient, $doctor] = $this->clinic();
        $appointment = Appointment::create(['patient_id' => $patient->id, 'doctor_id' => $doctor->id, 'scheduled_at' => $this->monday(), 'status' => 'confirmed']);
        $invoice = Invoice::create(['appointment_id' => $appointment->id, 'amount' => 500, 'sgk_covered_amount' => 0, 'patient_payable_amount' => 500, 'status' => 'unpaid']);
        $query = ['patient_id' => $patient->id, 'doctor_id' => $doctor->id, 'date' => $this->monday()->toDateString()];

        foreach (['patient', 'doctor', 'admin'] as $role) {
            $this->actingAs($this->makeUser($role));

            $this->get(route('staff.appointments.index'))->assertForbidden();
            $this->get(route('staff.appointments.create', ['patient_id' => $patient->id]))->assertForbidden();
            $this->getJson(route('staff.slots', $query))->assertForbidden();
            $this->post(route('staff.appointments.store'), [
                'patient_id' => $patient->id, 'doctor_id' => $doctor->id, 'scheduled_at' => $this->monday(11)->format('Y-m-d\TH:i'),
            ])->assertForbidden();
            $this->patch(route('staff.appointments.cancel', $appointment))->assertForbidden();
            $this->post(route('staff.invoices.collect', $invoice))->assertForbidden();
        }

        $this->assertSame('confirmed', $appointment->fresh()->status);
        $this->assertSame('unpaid', $invoice->fresh()->status);
        $this->assertSame(1, Appointment::count());

        auth()->logout();
        $this->get(route('staff.appointments.index'))->assertRedirect(route('login'));
    }

    public function test_the_slot_list_hides_taken_times_and_closed_days(): void
    {
        [, $patient, $doctor] = $this->clinic();
        $otherDoctor = $this->makeDoctor(User::factory()->create(['role' => 'doctor']));
        $otherPatient = $this->makePatient(User::factory()->create(['role' => 'patient']));
        $monday = $this->monday();
        $staff = $this->makeUser('staff');

        Appointment::create(['patient_id' => $patient->id, 'doctor_id' => $otherDoctor->id, 'scheduled_at' => $monday->copy()->setTime(10, 0), 'status' => 'confirmed']);
        Appointment::create(['patient_id' => $otherPatient->id, 'doctor_id' => $doctor->id, 'scheduled_at' => $monday->copy()->setTime(11, 0), 'status' => 'confirmed']);

        $response = $this->actingAs($staff)
            ->getJson(route('staff.slots', ['patient_id' => $patient->id, 'doctor_id' => $doctor->id, 'date' => $monday->toDateString()]))
            ->assertOk();

        $times = collect($response->json('slots'))->pluck('time')->all();
        $this->assertContains('08:00', $times);
        $this->assertContains('17:30', $times);
        $this->assertNotContains('10:00', $times);
        $this->assertNotContains('11:00', $times);
        $this->assertNotContains('18:00', $times);
        $this->assertNull($response->json('message'));

        $saturday = now()->next(Carbon::SATURDAY)->startOfDay();
        $closed = $this->actingAs($staff)
            ->getJson(route('staff.slots', ['patient_id' => $patient->id, 'doctor_id' => $doctor->id, 'date' => $saturday->toDateString()]))
            ->assertOk();

        $this->assertSame([], $closed->json('slots'));
        $this->assertNotEmpty($closed->json('message'));
    }

    public function test_the_slot_endpoint_validates_its_input(): void
    {
        [, $patient, $doctor] = $this->clinic();
        $staff = $this->makeUser('staff');
        $date = $this->monday()->toDateString();

        $queries = [
            ['patient_id' => $patient->id, 'doctor_id' => $doctor->id, 'date' => now()->subDay()->toDateString()],
            ['patient_id' => $patient->id, 'doctor_id' => $doctor->id, 'date' => now()->addDays(60)->toDateString()],
            ['patient_id' => $patient->id, 'doctor_id' => $doctor->id, 'date' => 'yarin'],
            ['patient_id' => 999999, 'doctor_id' => $doctor->id, 'date' => $date],
            ['patient_id' => $patient->id, 'doctor_id' => 999999, 'date' => $date],
            ['doctor_id' => $doctor->id, 'date' => $date],
        ];

        foreach ($queries as $query) {
            $this->actingAs($staff)->getJson(route('staff.slots', $query))->assertStatus(422);
        }
    }

    public function test_the_booking_page_needs_a_patient(): void
    {
        [, $patient] = $this->clinic();
        $staff = $this->makeUser('staff');

        $this->withSession(['locale' => 'tr'])->actingAs($staff)
            ->get(route('staff.appointments.create'))
            ->assertRedirect(route('staff.patients.index'));

        $this->withSession(['locale' => 'tr'])->actingAs($staff)
            ->get(route('staff.appointments.create', ['patient_id' => 999999]))
            ->assertRedirect(route('staff.patients.index'));

        $this->withSession(['locale' => 'tr'])->actingAs($staff)
            ->get(route('staff.appointments.create', ['patient_id' => $patient->id]))
            ->assertOk()->assertSee('Ayse Hasta')->assertSee('Dr. Demir');
    }

    public function test_the_list_filters_by_period(): void
    {
        [, $patient, $doctor] = $this->clinic();
        $past = $this->makePatient(User::factory()->create(['role' => 'patient', 'name' => 'Gecmis Hasta']));
        Appointment::create(['patient_id' => $patient->id, 'doctor_id' => $doctor->id, 'scheduled_at' => $this->monday(), 'status' => 'confirmed']);
        Appointment::create(['patient_id' => $past->id, 'doctor_id' => $doctor->id, 'scheduled_at' => now()->subDays(3)->setTime(10, 0), 'status' => 'completed']);
        $staff = $this->makeUser('staff');

        $this->withSession(['locale' => 'tr'])->actingAs($staff)->get(route('staff.appointments.index'))
            ->assertOk()->assertSee('Ayse Hasta')->assertDontSee('Gecmis Hasta');

        $this->withSession(['locale' => 'tr'])->actingAs($staff)->get(route('staff.appointments.index', ['when' => 'past']))
            ->assertOk()->assertSee('Gecmis Hasta')->assertDontSee('Ayse Hasta');

        $this->withSession(['locale' => 'tr'])->actingAs($staff)->get(route('staff.appointments.index', ['when' => 'all']))
            ->assertOk()->assertSee('Ayse Hasta')->assertSee('Gecmis Hasta');

        $this->withSession(['locale' => 'tr'])->actingAs($staff)->get(route('staff.appointments.index', ['when' => 'all', 'search' => 'Gecmis']))
            ->assertOk()->assertSee('Gecmis Hasta')->assertDontSee('Ayse Hasta');
    }

    public function test_every_language_has_the_booking_texts(): void
    {
        $keys = ['book_for', 'pick_doctor', 'pick_date', 'pick_time', 'no_slots', 'back_to_patients', 'when_upcoming', 'when_past', 'when_all'];

        foreach (['tr', 'en', 'de', 'fr', 'ru', 'ar', 'es', 'it', 'zh', 'ja'] as $locale) {
            $texts = require lang_path($locale . '/staff.php');

            foreach ($keys as $key) {
                $this->assertNotSame('', trim((string) ($texts[$key] ?? '')), "{$locale}.{$key}");
            }
        }
    }
}
