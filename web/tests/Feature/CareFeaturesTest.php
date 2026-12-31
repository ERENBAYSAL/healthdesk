<?php

namespace Tests\Feature;

use App\Mail\AppointmentStatusMail;
use App\Models\Appointment;
use App\Models\Doctor;
use App\Models\LabResult;
use App\Models\Measurement;
use App\Models\MedicationPlan;
use App\Models\Patient;
use App\Models\User;
use App\Support\LabTrend;
use App\Support\MedicationSchedule;
use App\Support\NotificationText;
use App\Support\RecordAccess;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Tests\Concerns\CreatesClinicData;
use Tests\TestCase;

class CareFeaturesTest extends TestCase
{
    use CreatesClinicData, RefreshDatabase;

    private User $user;

    private Patient $patient;

    private Doctor $doctor;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        $this->travelTo(Carbon::parse('2027-03-09 11:00')); // sali
        $this->user = $this->makeUser('patient');
        $this->patient = $this->makePatient($this->user);
        $this->doctor = $this->makeDoctor($this->makeUser('doctor'));
        $this->withSession(['locale' => 'tr'])->actingAs($this->user);
    }

    private function appointment(string $at, ?Patient $patient = null, ?Doctor $doctor = null, string $status = 'confirmed'): Appointment
    {
        return Appointment::create(['patient_id' => ($patient ?? $this->patient)->id, 'doctor_id' => ($doctor ?? $this->doctor)->id, 'scheduled_at' => $at, 'status' => $status]);
    }

    private function addChild(string $tc = '40000000001', string $birth = '2020-01-15'): Patient
    {
        $this->post(route('family.store'), ['name' => 'Elif Deneme', 'tc_no' => $tc, 'birth_date' => $birth, 'guardian_confirm' => 1])->assertSessionHasNoErrors();

        return Patient::where('tc_no', $tc)->firstOrFail();
    }

    public function test_measurements_are_saved_checked_and_private(): void
    {
        $add = fn (array $data) => $this->post(route('tracking.store'), $data + ['measured_at' => '2027-03-09T10:00']);

        $add(['type' => 'pressure', 'value' => 128, 'value2' => 82])->assertSessionHasNoErrors()->assertSessionMissing('care_warning');
        $add(['type' => 'pressure', 'value' => 80, 'value2' => 120])->assertSessionHasErrors('value2');
        $add(['type' => 'glucose', 'value' => 5])->assertSessionHasErrors('value');
        $this->post(route('tracking.store'), ['type' => 'weight', 'value' => 80, 'measured_at' => '2027-03-20T10:00'])->assertSessionHasErrors('measured_at');

        $add(['type' => 'pressure', 'value' => 185, 'value2' => 100])->assertSessionHas('care_warning', 'care.warn_pressure');
        $add(['type' => 'glucose', 'value' => 62, 'context' => 'fasting'])->assertSessionHas('care_warning', 'care.warn_glucose_low');
        $add(['type' => 'weight', 'value' => 81.6]);
        $this->assertSame(82, (int) $this->patient->fresh()->weight_kg);

        $this->get(route('tracking'))->assertOk()->assertSee('128/82 mmHg')->assertSee('polyline', false);

        $row = Measurement::firstOrFail();
        $stranger = $this->makeUser('patient');
        $this->makePatient($stranger);
        $this->actingAs($stranger)->delete(route('tracking.destroy', $row))->assertForbidden();
        $this->actingAs($this->user)->delete(route('tracking.destroy', $row))->assertRedirect();
        $this->assertModelMissing($row);
    }

    public function test_lab_trends_use_only_single_numbers(): void
    {
        $this->assertSame(124.0, LabTrend::number('124 mg/dL'));
        $this->assertSame(2.4, LabTrend::number('2,4 µIU/mL'));
        $this->assertNull(LabTrend::number('Normal bulgular'));
        $this->assertNull(LabTrend::number('ALT: 20, AST: 18'));
        $this->assertNull(LabTrend::number('120/80'));

        foreach (['2026-10-01' => '151 mg/dL', '2027-01-01' => '124 mg/dL'] as $day => $value) {
            LabResult::create(['patient_id' => $this->patient->id, 'doctor_id' => $this->doctor->id, 'test_name' => 'LDL Kolesterol', 'result' => $value, 'tested_at' => $day]);
        }
        LabResult::create(['patient_id' => $this->patient->id, 'doctor_id' => $this->doctor->id, 'test_name' => 'TSH', 'result' => '2.1 µIU/mL', 'tested_at' => '2027-01-01']);

        $trends = LabTrend::from($this->patient->labResults()->get());
        $this->assertSame(['LDL Kolesterol'], $trends->pluck('name')->all());
        $this->assertSame(130.0, $trends[0]['high']);
        $this->get(route('tracking', ['tab' => 'labs']))->assertOk()->assertSee('LDL Kolesterol')->assertSee('151 mg/dL');
    }

    public function test_medicine_times_are_suggested_and_doses_are_marked(): void
    {
        $this->assertSame(['09:00'], MedicationSchedule::guessTimes('Günde 1 tablet, sabah'));
        $this->assertSame(['09:00', '20:00'], MedicationSchedule::guessTimes('Sabah ve akşam 1 tablet'));
        $this->assertSame(['09:00', '21:00'], MedicationSchedule::guessTimes('Günde 2 kez'));
        $this->assertSame(['08:00', '14:00', '20:00'], MedicationSchedule::guessTimes('Her 8 saatte bir'));

        $rx = $this->appointment('2027-03-08 10:00', status: 'completed')->prescription()->create([]);
        $item = $rx->items()->create(['medicine_name' => 'Amlodipin 5 mg', 'dosage' => 'Günde 1 tablet, sabah']);
        $this->get(route('medications'))->assertOk()->assertSee('Amlodipin 5 mg');

        $data = ['name' => 'Amlodipin 5 mg', 'times' => ['20:00', '10:30'], 'starts_on' => '2027-03-09', 'prescription_item_id' => $item->id];
        $this->post(route('medications.store'), $data)->assertSessionHasNoErrors();
        $plan = MedicationPlan::firstOrFail();
        $this->assertSame(['10:30', '20:00'], $plan->times);
        $this->assertCount(0, MedicationSchedule::suggestions($this->patient));

        $this->patch(route('medications.take', $plan), ['time' => '10:30', 'taken' => 1])->assertSessionHasNoErrors();
        $this->patch(route('medications.take', $plan), ['time' => '11:11', 'taken' => 1])->assertSessionHasErrors('time');
        $this->assertSame([true, false], MedicationSchedule::forDay($this->patient)->pluck('taken')->all());
        $this->patch(route('medications.take', $plan), ['time' => '10:30', 'taken' => 0]);
        $this->assertSame([false, false], MedicationSchedule::forDay($this->patient)->pluck('taken')->all());

        $stranger = $this->makeUser('patient');
        $this->makePatient($stranger);
        $this->actingAs($stranger)->patch(route('medications.take', $plan), ['time' => '10:30', 'taken' => 1])->assertForbidden();
        $other = $rx->items()->create(['medicine_name' => 'Aspirin', 'dosage' => '1']);
        $this->post(route('medications.store'), ['prescription_item_id' => $other->id] + $data)->assertForbidden();

        $this->actingAs($this->user)->patch(route('medications.finish', $plan));
        $this->assertCount(0, MedicationSchedule::forDay($this->patient));
    }

    public function test_the_medicine_reminder_is_sent_once_and_not_for_taken_doses(): void
    {
        MedicationPlan::create(['patient_id' => $this->patient->id, 'name' => 'Aspirin', 'times' => ['08:00', '12:00', '13:00'], 'starts_on' => '2027-03-01']);
        $this->artisan('medications:remind');
        $this->assertCount(0, $this->user->notifications()->get());

        $this->travelTo(Carbon::parse('2027-03-09 12:03'));
        $this->artisan('medications:remind');
        $this->artisan('medications:remind');
        $this->assertCount(1, $this->user->notifications()->get());
        $this->assertStringContainsString('Aspirin (12:00)', NotificationText::message($this->user->notifications()->first()));

        $this->patch(route('medications.take', MedicationPlan::first()), ['time' => '13:00', 'taken' => 1]);
        $this->travelTo(Carbon::parse('2027-03-09 13:05'));
        $this->artisan('medications:remind');
        $this->assertCount(1, $this->user->notifications()->get());
    }

    public function test_the_patient_is_asked_the_day_before_and_the_doctor_sees_the_answer(): void
    {
        $tomorrow = $this->appointment('2027-03-10 10:00');
        $later = $this->appointment('2027-03-12 10:00');

        $this->artisan('appointments:ask-attendance');
        $this->artisan('appointments:ask-attendance');
        $this->assertCount(1, $this->user->notifications()->where('data', 'like', '%attendance_ask%')->get());

        $this->get(route('dashboard'))->assertOk()->assertSee('Randevunuza gelecek misiniz?')->assertSee('Gelemeyeceğim');
        $this->patch(route('appointments.attend', $later))->assertSessionHasErrors('status');
        $this->patch(route('appointments.attend', $tomorrow))->assertSessionHasNoErrors();
        $this->get(route('dashboard'))->assertDontSee('Randevunuza gelecek misiniz?')->assertSee('Geleceğinizi bildirdiniz');
        $this->actingAs($this->doctor->user)->get(route('dashboard'))->assertSee('Geleceğini bildirdi');

        // Saat degisirse yanit sifirlanir.
        $tomorrow->refresh()->update(['scheduled_at' => '2027-03-10 14:00']);
        $this->assertNull($tomorrow->fresh()->attendance_confirmed_at);

        $stranger = $this->makeUser('patient');
        $this->makePatient($stranger);
        $this->actingAs($stranger)->patch(route('appointments.attend', $tomorrow))->assertForbidden();
    }

    public function test_a_parent_books_for_a_child_and_stays_separate(): void
    {
        $this->post(route('family.store'), ['name' => 'X', 'tc_no' => '40000000009', 'birth_date' => '2020-01-01'])->assertSessionHasErrors('guardian_confirm');
        $this->post(route('family.store'), ['name' => 'X', 'tc_no' => '40000000009', 'birth_date' => '2005-01-01', 'guardian_confirm' => 1])->assertSessionHasErrors('birth_date');
        $child = $this->addChild();

        $this->get(route('appointments.book', ['profile' => $child->id]))->assertRedirect(route('appointments.book'));
        $this->get(route('appointments.book'))->assertOk()->assertSee('Elif Deneme adına işlem yapıyorsunuz')->assertSee('Randevu kimin için?');
        $this->post(route('appointments.store'), ['doctor_id' => $this->doctor->id, 'scheduled_at' => '2027-03-11T10:00'])->assertSessionHasNoErrors();

        $appointment = Appointment::firstOrFail();
        $this->assertSame($child->id, $appointment->patient_id);
        Mail::assertQueued(AppointmentStatusMail::class, fn ($mail) => $mail->hasTo($this->user->email));

        // Doktor iptal edince veliye, cocugun adiyla bildirim gider.
        $this->actingAs($this->doctor->user)->patch(route('appointments.updateStatus', $appointment), ['status' => 'cancelled']);
        $notice = $this->user->notifications()->firstOrFail();
        $this->assertStringStartsWith('Elif Deneme:', NotificationText::message($notice));
        $this->assertStringContainsString('profile=' . $child->id, $notice->data['url']);

        // Kendi profiline donunce cocugun randevusu gorunmez.
        $this->actingAs($this->user)->get(route('dashboard', ['profile' => 0]));
        $this->get(route('dashboard'))->assertOk()->assertDontSee('adına işlem yapıyorsunuz');
        $this->patch(route('appointments.attend', $appointment))->assertForbidden();
    }

    public function test_nobody_can_open_another_familys_child(): void
    {
        $child = $this->addChild();
        $stranger = $this->makeUser('patient');
        $own = $this->makePatient($stranger);

        $this->actingAs($stranger)->get(route('dashboard', ['profile' => $child->id]));
        $this->get(route('dashboard'))->assertDontSee('Elif Deneme');
        $this->post(route('appointments.store'), ['doctor_id' => $this->doctor->id, 'scheduled_at' => '2027-03-11T10:00']);
        $this->assertSame($own->id, Appointment::firstOrFail()->patient_id);
        $this->delete(route('family.destroy', $child))->assertForbidden();

        $this->post(route('logout'));
        $this->post('/login', ['email' => $child->user->email, 'password' => 'password'])->assertSessionHasErrors();
    }

    public function test_access_ends_at_eighteen_and_deleting_the_account_takes_the_children(): void
    {
        $child = $this->addChild('40000000002', '2009-06-01');
        $this->get(route('dashboard', ['profile' => $child->id]));
        $this->get(route('dashboard'))->assertSee('adına işlem yapıyorsunuz');

        // Cocuk profili acikken hesap silme cocugu degil hesabi siler; cocugun randevusu varsa silinmez.
        $visit = $this->appointment('2027-03-20 10:00', $child);
        $this->from('/profile')->delete(route('profile.destroy'), ['password' => 'password'])->assertSessionHasErrorsIn('userDeletion', 'password');
        $visit->delete();

        $this->travelTo(Carbon::parse('2027-06-02 10:00'));
        $this->get(route('dashboard'))->assertDontSee('adına işlem yapıyorsunuz');
        $this->get(route('family'))->assertSee('18 yaşını doldurdu');

        $this->delete(route('profile.destroy'), ['password' => 'password']);
        $this->assertSoftDeleted($this->patient);
        $this->assertSoftDeleted($child);
    }

    public function test_a_child_with_records_cannot_be_removed(): void
    {
        $child = $this->addChild();
        $this->appointment('2027-03-20 10:00', $child);
        $this->delete(route('family.destroy', $child))->assertSessionHasErrors('child');

        $other = $this->addChild('40000000003');
        $this->delete(route('family.destroy', $other))->assertSessionHasNoErrors();
        $this->assertModelMissing($other);
    }

    public function test_the_patient_decides_which_doctor_sees_everything(): void
    {
        $second = $this->makeDoctor($this->makeUser('doctor'), 'Nöroloji');
        $this->appointment('2027-03-01 10:00', status: 'completed');
        $this->appointment('2027-03-02 10:00', doctor: $second, status: 'completed');
        $this->patient->update(['past_surgeries' => 'Apandisit', 'chronic_conditions' => 'Penisilin alerjisi']);
        LabResult::create(['patient_id' => $this->patient->id, 'doctor_id' => $this->doctor->id, 'test_name' => 'TSH', 'result' => '2.1', 'tested_at' => '2027-03-01']);
        LabResult::create(['patient_id' => $this->patient->id, 'doctor_id' => $second->id, 'test_name' => 'Demir', 'result' => '80', 'tested_at' => '2027-03-02']);
        Measurement::create(['patient_id' => $this->patient->id, 'type' => 'weight', 'value' => 77.7, 'measured_at' => now()]);

        $history = fn () => $this->actingAs($second->user)->get(route('doctor.patient-history', $this->patient))->assertOk();
        $history()->assertSee('TSH')->assertSee('Apandisit')->assertSee('77.7 kg')->assertDontSee('tüm geçmişini paylaşmıyor');

        $this->actingAs($this->user)->patch(route('sharing.update', $second), ['allowed' => 0])->assertSessionHasNoErrors();
        $history()->assertDontSee('TSH')->assertDontSee('Apandisit')->assertDontSee('77.7 kg')
            ->assertSee('Demir')->assertSee('Penisilin alerjisi')->assertSee('tüm geçmişini paylaşmıyor');
        $this->assertTrue(RecordAccess::allows($this->patient, $this->doctor->id));

        // Yeni doktorlar secimi, bugunku doktorlarin iznini degistirmez.
        $this->actingAs($this->user)->patch(route('sharing.default'), ['allowed' => 0]);
        $third = $this->makeDoctor($this->makeUser('doctor'));
        $patient = $this->patient->fresh();
        $this->assertTrue(RecordAccess::allows($patient, $this->doctor->id));
        $this->assertFalse(RecordAccess::allows($patient, $third->id));
        $this->patch(route('sharing.update', $third), ['allowed' => 1])->assertNotFound();
    }

    public function test_the_assistant_knows_medicines_and_measurements(): void
    {
        MedicationPlan::create(['patient_id' => $this->patient->id, 'name' => 'Aspirin', 'times' => ['12:00'], 'starts_on' => '2027-03-01']);
        Measurement::create(['patient_id' => $this->patient->id, 'type' => 'pressure', 'value' => 128, 'value2' => 82, 'measured_at' => now()]);
        $ask = fn (string $text) => $this->postJson(route('assistant'), ['message' => $text])->assertOk()->json('text');

        $this->assertStringContainsString('12:00, Aspirin', $ask('ilacımı ne zaman alacağım'));
        $this->assertStringContainsString('128/82 mmHg', $ask('tansiyonum kaç'));
    }

    public function test_new_texts_exist_in_every_language(): void
    {
        $keys = array_keys(require lang_path('tr/care.php'));
        foreach (['en', 'de', 'fr', 'ru', 'ar', 'es', 'it', 'zh', 'ja'] as $locale) {
            $this->assertSame($keys, array_keys(require lang_path("{$locale}/care.php")), $locale);
            $this->withSession(['locale' => $locale]);
            foreach (['tracking', 'medications', 'family', 'sharing'] as $route) {
                $this->assertDoesNotMatchRegularExpression('/>\s*care\.[a-z_]+/', $this->get(route($route))->assertOk()->getContent());
            }
        }
    }
}
