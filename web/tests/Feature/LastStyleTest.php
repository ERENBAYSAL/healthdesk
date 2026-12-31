<?php

namespace Tests\Feature;

use App\Models\Invoice;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\Concerns\CreatesClinicData;
use Tests\TestCase;

class LastStyleTest extends TestCase
{
    use CreatesClinicData, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        app()->setLocale('tr');
    }

    private function patientUser()
    {
        $user = $this->makeUser('patient');
        $this->makePatient($user);

        return $user;
    }

    public function test_the_assistant_button_uses_the_gradient_instead_of_inline_sizes(): void
    {
        $this->withSession(['locale' => 'tr'])->actingAs($this->patientUser())->get(route('dashboard'))->assertOk()
            ->assertSee('linear-gradient(135deg, #2b76f5, #0a3aa8)', false)
            ->assertDontSee('style="width:56px;height:56px;border-radius:50%;"', false);
    }

    public function test_the_top_bar_avatar_is_a_round_tailwind_box(): void
    {
        $this->withSession(['locale' => 'tr'])->actingAs($this->patientUser())->get(route('dashboard'))->assertOk()
            ->assertSee('h-10 w-10 rounded-full', false)
            ->assertSee('h-12 w-12 rounded-full', false)
            ->assertDontSee('style="width:40px;height:40px;border-radius:50%;"', false)
            ->assertDontSee('style="width:48px;height:48px;border-radius:50%;"', false);
    }

    public function test_the_notification_toast_is_rounded_and_soft(): void
    {
        $this->withSession(['locale' => 'tr', 'status' => 'Islem tamam'])->actingAs($this->patientUser())->get(route('dashboard'))->assertOk()
            ->assertSee('Islem tamam')
            ->assertSee('rounded-2xl shadow-lift flex items-center gap-3 max-w-sm', false);
    }

    public function test_the_payment_page_uses_the_gradient_summary_header(): void
    {
        $user = $this->patientUser();
        $doctor = $this->makeDoctor($this->makeUser('doctor'));
        $appointment = $this->makeAppointment($user->patient, $doctor, 'completed');
        $invoice = Invoice::create(['appointment_id' => $appointment->id, 'amount' => 450, 'sgk_covered_amount' => 0, 'patient_payable_amount' => 450, 'status' => 'unpaid']);

        $this->withSession(['locale' => 'tr'])->actingAs($user)->get(route('payments.create', $invoice))->assertOk()
            ->assertSee('linear-gradient(150deg, #08298c, #1a63f5 72%, #4fa8ff)', false)
            ->assertDontSee('class="bg-navy-900 text-white px-8 py-6"', false);
    }
}
