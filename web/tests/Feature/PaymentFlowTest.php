<?php

namespace Tests\Feature;

use App\Mail\PaymentReceivedMail;
use App\Models\Invoice;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Tests\Concerns\CreatesClinicData;
use Tests\TestCase;

class PaymentFlowTest extends TestCase
{
    use CreatesClinicData, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        app()->setLocale('tr');
    }

    /** @return array{0: User, 1: Invoice} */
    private function unpaidInvoice(bool $sgk = false): array
    {
        $patientUser = $this->makeUser('patient');
        $patient = $this->makePatient($patientUser);
        $patient->update(['has_sgk' => $sgk]);
        $doctor = $this->makeDoctor($this->makeUser('doctor'));
        $appointment = $this->makeAppointment($patient, $doctor, 'completed');

        $invoice = Invoice::create([
            'appointment_id' => $appointment->id,
            'amount' => 450,
            'sgk_covered_amount' => 0,
            'patient_payable_amount' => 450,
            'status' => 'unpaid',
        ]);

        return [$patientUser, $invoice];
    }

    private function card(array $override = []): array
    {
        return array_merge([
            'card_number' => '4242 4242 4242 4242',
            'card_holder' => 'Test Kisi',
            'expiry' => now()->addYears(2)->format('m/y'),
            'cvv' => '123',
        ], $override);
    }

    public function test_opening_the_payment_page_does_not_write_to_the_invoice(): void
    {
        [$patientUser, $invoice] = $this->unpaidInvoice(true);
        $before = DB::table('invoices')->where('id', $invoice->id)->first();

        $this->actingAs($patientUser)->get(route('payments.create', $invoice))->assertOk();

        $this->assertEquals($before, DB::table('invoices')->where('id', $invoice->id)->first());
    }

    public function test_a_payment_stores_the_final_split_the_card_digits_and_sends_one_mail(): void
    {
        [$patientUser, $invoice] = $this->unpaidInvoice(true);

        $this->actingAs($patientUser)->post(route('payments.store', $invoice), $this->card())
            ->assertRedirect(route('patient.visits'));

        $paid = $invoice->fresh();
        $this->assertSame('paid', $paid->status);
        $this->assertSame('4242', $paid->card_last_four);
        $this->assertNotNull($paid->paid_at);
        $this->assertEquals(315.0, (float) $paid->sgk_covered_amount);
        $this->assertEquals(135.0, (float) $paid->patient_payable_amount);
        Mail::assertQueued(PaymentReceivedMail::class, 1);
    }

    public function test_paying_twice_does_not_change_anything_or_send_a_second_mail(): void
    {
        [$patientUser, $invoice] = $this->unpaidInvoice();
        $url = route('payments.store', $invoice);

        $this->actingAs($patientUser)->post($url, $this->card())->assertRedirect(route('patient.visits'));
        $firstPaidAt = $invoice->fresh()->paid_at;

        $this->travel(5)->minutes();
        $this->post($url, $this->card(['card_number' => '5555 5555 5555 4444']))->assertRedirect(route('patient.visits'));

        $this->assertSame('4242', $invoice->fresh()->card_last_four);
        $this->assertTrue($invoice->fresh()->paid_at->equalTo($firstPaidAt));
        Mail::assertQueued(PaymentReceivedMail::class, 1);
    }

    public function test_a_concurrent_payment_cannot_overwrite_the_first_one_or_send_mail(): void
    {
        [$patientUser, $invoice] = $this->unpaidInvoice();
        $armed = true;

        // Fatura yuklendigi anda baska bir "istek" onu odenmis yapar; bellekteki kopya hala "unpaid" gorur.
        Invoice::retrieved(function (Invoice $model) use (&$armed) {
            if ($armed && $model->status === 'unpaid') {
                $armed = false;
                DB::table('invoices')->where('id', $model->id)->update(['status' => 'paid', 'paid_at' => now(), 'card_last_four' => '1111']);
            }
        });

        try {
            $this->actingAs($patientUser)->post(route('payments.store', $invoice), $this->card())
                ->assertRedirect(route('patient.visits'));
        } finally {
            Invoice::flushEventListeners();
        }

        $this->assertSame('1111', $invoice->fresh()->card_last_four);
        Mail::assertNothingOutgoing();
    }

    public function test_failed_validation_never_stores_the_card_number_or_cvv_in_the_session(): void
    {
        [$patientUser, $invoice] = $this->unpaidInvoice();

        $this->actingAs($patientUser)->from(route('payments.create', $invoice))
            ->post(route('payments.store', $invoice), $this->card(['card_number' => '1234 5678 9012 3456']))
            ->assertSessionHasErrors('card_number')
            ->assertSessionMissing('_old_input.card_number')
            ->assertSessionMissing('_old_input.cvv')
            ->assertSessionHas('_old_input.card_holder', 'Test Kisi');

        $this->assertSame('unpaid', $invoice->fresh()->status);
    }

    public function test_only_the_invoices_patient_can_open_or_pay_it(): void
    {
        [, $invoice] = $this->unpaidInvoice();
        $strangerUser = $this->makeUser('patient');
        $this->makePatient($strangerUser);
        $doctorUser = $this->makeUser('doctor');
        $this->makeDoctor($doctorUser);

        foreach ([$strangerUser, $doctorUser, $this->makeUser('admin')] as $user) {
            $this->actingAs($user)->get(route('payments.create', $invoice))->assertForbidden();
            $this->post(route('payments.store', $invoice), $this->card())->assertForbidden();
        }

        $this->assertSame('unpaid', $invoice->fresh()->status);
        Mail::assertNothingOutgoing();
    }
}
