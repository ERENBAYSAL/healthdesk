<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Doctor;
use App\Models\Invoice;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Route;
use Tests\Concerns\CreatesClinicData;
use Tests\TestCase;

class DoctorFeeTest extends TestCase
{
    use CreatesClinicData, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        app()->setLocale('tr');
    }

    private function doctorPayload(array $override = []): array
    {
        return array_merge([
            'name' => 'Dr. Yeni Doktor',
            'email' => 'yeni.doktor@example.com',
            'password' => 'Zx7Qm2Kp9Lw',
            'specialty' => 'Kardiyoloji',
        ], $override);
    }

    public function test_the_admin_sets_the_fee_when_adding_a_doctor(): void
    {
        $this->actingAs($this->makeUser('admin'))
            ->post(route('admin.doctors.store'), $this->doctorPayload(['consultation_fee' => 650]))
            ->assertRedirect(route('admin.doctors'));

        $this->assertSame(650.0, Doctor::latest('id')->firstOrFail()->consultation_fee);
    }

    public function test_a_missing_fee_falls_back_to_the_default(): void
    {
        $this->actingAs($this->makeUser('admin'))
            ->post(route('admin.doctors.store'), $this->doctorPayload())
            ->assertRedirect(route('admin.doctors'));

        $this->assertSame(500.0, Doctor::latest('id')->firstOrFail()->consultation_fee);
    }

    public function test_the_admin_changes_the_fee_and_it_is_audited_with_old_and_new_values(): void
    {
        $docUser = $this->makeUser('doctor');
        $doctor = $this->makeDoctor($docUser);
        $admin = $this->makeUser('admin');

        $this->actingAs($admin)->patch(route('admin.doctors.update', $doctor), [
            'name' => $docUser->name,
            'email' => $docUser->email,
            'specialty' => $doctor->specialty,
            'consultation_fee' => 750,
        ])->assertRedirect(route('admin.doctors'));

        $this->assertSame(750.0, $doctor->fresh()->consultation_fee);

        $log = AuditLog::where('subject_type', 'doctor')->where('action', 'updated')->latest('id')->firstOrFail();
        $this->assertSame($admin->id, (int) $log->user_id);

        $change = $log->changes['consultation_fee'] ?? null;
        $this->assertIsArray($change);
        $this->assertSame(500.0, (float) $change[0]);
        $this->assertSame(750.0, (float) $change[1]);
    }

    public function test_an_update_without_a_fee_leaves_it_unchanged(): void
    {
        $docUser = $this->makeUser('doctor');
        $doctor = $this->makeDoctor($docUser);
        $doctor->forceFill(['consultation_fee' => 640])->save();

        $this->actingAs($this->makeUser('admin'))->patch(route('admin.doctors.update', $doctor), [
            'name' => 'Dr. Yeni Ad',
            'email' => $docUser->email,
            'specialty' => $doctor->specialty,
        ])->assertRedirect(route('admin.doctors'));

        $this->assertSame(640.0, $doctor->fresh()->consultation_fee);
    }

    public function test_the_fee_is_validated(): void
    {
        $this->actingAs($this->makeUser('admin'));

        foreach (['-5', 'abc', '2000000'] as $bad) {
            $this->post(route('admin.doctors.store'), $this->doctorPayload(['consultation_fee' => $bad]))
                ->assertSessionHasErrors('consultation_fee');
        }

        $this->assertSame(0, Doctor::count());

        $this->post(route('admin.doctors.store'), $this->doctorPayload(['consultation_fee' => 0]))->assertSessionHasNoErrors();
        $this->assertSame(0.0, Doctor::firstOrFail()->consultation_fee);
    }

    public function test_the_fee_is_only_in_the_edit_window(): void
    {
        $doctor = $this->makeDoctor($this->makeUser('doctor'));
        $doctor->forceFill(['consultation_fee' => 450])->save();

        $this->withSession(['locale' => 'tr'])->actingAs($this->makeUser('admin'))->get(route('admin.doctors'))->assertOk()
            ->assertSee('name="consultation_fee"', false)->assertDontSee('450.00 ₺')
            ->assertSee(__('admin.consultation_fee'));
    }

    public function test_doctors_can_no_longer_issue_invoices_by_hand(): void
    {
        $docUser = $this->makeUser('doctor');
        $doctor = $this->makeDoctor($docUser);
        $appointment = $this->makeAppointment($this->makePatient($this->makeUser('patient')), $doctor, 'completed');

        $this->assertFalse(Route::has('invoices.create'));
        $this->assertFalse(Route::has('invoices.store'));

        $this->actingAs($docUser)->post("/appointments/{$appointment->id}/invoice", ['amount' => 100])->assertMethodNotAllowed();
        $this->assertDatabaseCount('invoices', 0);

        $this->withSession(['locale' => 'tr'])->get(route('dashboard'))->assertOk()
            ->assertDontSee("/appointments/{$appointment->id}/invoice", false);
    }

    public function test_a_changed_fee_applies_to_later_appointments_only(): void
    {
        $docUser = $this->makeUser('doctor');
        $doctor = $this->makeDoctor($docUser);
        $doctor->forceFill(['consultation_fee' => 450])->save();

        $first = $this->makeAppointment($this->makePatient($this->makeUser('patient')), $doctor, 'confirmed');
        $second = $this->makeAppointment($this->makePatient($this->makeUser('patient')), $doctor, 'confirmed');

        $this->travelTo(max($first->scheduled_at, $second->scheduled_at)->copy()->addMinutes(5));
        $this->actingAs($docUser)->patch(route('appointments.updateStatus', $first), ['status' => 'completed']);

        $doctor->forceFill(['consultation_fee' => 800])->save();
        $this->patch(route('appointments.updateStatus', $second), ['status' => 'completed']);

        $this->assertSame(450.0, (float) Invoice::where('appointment_id', $first->id)->firstOrFail()->amount);
        $this->assertSame(800.0, (float) Invoice::where('appointment_id', $second->id)->firstOrFail()->amount);
    }

    public function test_the_fee_labels_exist_in_every_language(): void
    {
        $missing = [];

        foreach (['tr', 'en', 'de', 'fr', 'ru', 'ar', 'es', 'it', 'zh', 'ja'] as $locale) {
            foreach (['consultation_fee', 'consultation_fee_hint'] as $key) {
                if (! Lang::hasForLocale("admin.{$key}", $locale)) {
                    $missing[] = "{$locale}:{$key}";
                }
            }
        }

        $this->assertSame([], $missing, 'Eksik ceviri: ' . implode(', ', $missing));
    }
}
