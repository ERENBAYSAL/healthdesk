<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Doctor;
use App\Models\DoctorTemplate;
use App\Models\Encounter;
use App\Models\Invoice;
use App\Models\Measurement;
use App\Models\Patient;
use App\Models\Prescription;
use App\Models\RecordPermission;
use App\Models\User;
use App\Support\AllergyCheck;
use App\Support\Attention;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Tests\Concerns\CreatesClinicData;
use Tests\TestCase;

class DoctorToolsTest extends TestCase
{
    use CreatesClinicData, RefreshDatabase;

    private User $user;

    private Doctor $doctor;

    private Patient $patient;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        $this->travelTo(Carbon::parse('2027-03-09 11:00')); // sali
        $this->user = $this->makeUser('doctor');
        $this->doctor = $this->makeDoctor($this->user);
        $this->doctor->update(['consultation_fee' => 400]);
        $this->patient = $this->makePatient($this->makeUser('patient'));
        $this->withSession(['locale' => 'tr'])->actingAs($this->user);
    }

    private function visit(string $at, string $status = 'confirmed', ?Patient $patient = null): Appointment
    {
        return Appointment::create(['patient_id' => ($patient ?? $this->patient)->id, 'doctor_id' => $this->doctor->id, 'scheduled_at' => $at, 'status' => $status]);
    }

    private const NOTE = ['chief_complaint' => 'Öksürük', 'diagnosis' => 'Bronşit'];

    public function test_one_form_finishes_the_whole_visit(): void
    {
        $visit = $this->visit('2027-03-09 10:30');
        $this->get(route('dashboard'))->assertSee('Muayeneye başla');
        $this->get(route('encounters.edit', $visit))->assertOk()->assertSee('Muayeneyi bitir');

        $slots = $this->getJson(route('encounters.slots', ['appointment' => $visit, 'date' => '2027-03-23']))->assertOk()->json('slots');
        $this->put(route('encounters.save', $visit), self::NOTE + [
            'medicine_name' => ['Öksürük şurubu', ''], 'dosage' => ['Günde 2 kez', ''], 'follow_up_at' => $slots[0]['starts_at'],
        ])->assertRedirect(route('dashboard'))->assertSessionHasNoErrors();

        $this->assertSame('completed', $visit->fresh()->status);
        $this->assertSame('Bronşit', Encounter::firstOrFail()->diagnosis);
        $this->assertSame(1, Prescription::firstOrFail()->items()->count());
        $this->assertSame(1, Invoice::count());
        $next = Appointment::where('status', 'confirmed')->firstOrFail();
        $this->assertSame('2027-03-23 08:00', $next->scheduled_at->format('Y-m-d H:i'));
        $this->assertTrue($this->patient->user->notifications()->where('data', 'like', '%appointment_follow_up%')->exists());
    }

    public function test_nothing_is_saved_when_the_follow_up_time_is_taken(): void
    {
        $visit = $this->visit('2027-03-09 10:30');
        $this->visit('2027-03-23 08:00', 'confirmed', $this->makePatient($this->makeUser('patient')));

        $this->put(route('encounters.save', $visit), self::NOTE + ['follow_up_at' => '2027-03-23 08:00'])->assertSessionHasErrors('follow_up_at');
        $this->put(route('encounters.save', $visit), self::NOTE + ['follow_up_at' => '2027-03-21 08:00'])->assertSessionHasErrors('follow_up_at'); // pazar
        $this->assertSame('confirmed', $visit->fresh()->status);
        $this->assertSame(0, Encounter::count());
    }

    public function test_the_visit_screen_opens_at_the_appointment_time_and_only_for_its_doctor(): void
    {
        $visit = $this->visit('2027-03-09 11:30');
        $this->get(route('encounters.edit', $visit))->assertRedirect(route('dashboard'))->assertSessionHasErrors('encounter');
        $this->put(route('encounters.save', $visit), self::NOTE)->assertRedirect(route('dashboard'));
        $this->assertSame(0, Encounter::count());

        $this->travelTo(Carbon::parse('2027-03-09 11:31'));
        $other = $this->makeUser('doctor');
        $this->makeDoctor($other);
        $this->actingAs($other)->get(route('encounters.edit', $visit))->assertForbidden();
        $this->getJson(route('encounters.slots', ['appointment' => $visit, 'date' => '2027-03-23']))->assertForbidden();
        $this->put(route('encounters.save', $visit), self::NOTE)->assertForbidden();
    }

    public function test_allergy_terms_come_from_the_patients_note(): void
    {
        $terms = function (string $note) {
            $this->patient->chronic_conditions = $note;

            return array_column(AllergyCheck::terms($this->patient), 'term');
        };

        $this->assertContains('amoklavin', $terms('Hipertansiyon, penisilin alerjisi'));
        $this->assertNotContains('hipertansiyon', $terms('Hipertansiyon, penisilin alerjisi'));
        $this->assertContains('coraspin', $terms('Alerji: penisilin, aspirin'));
        $this->assertContains('amoksisilin', $terms('Penisiline alerjim var'));
        $this->assertSame([], $terms('Bilinen ilaç alerjisi yok'));
        $this->assertSame([], $terms('Hipertansiyon'));
    }

    public function test_a_matching_medicine_needs_a_confirmation_everywhere(): void
    {
        $this->patient->update(['chronic_conditions' => 'Penisilin alerjisi']);
        $visit = $this->visit('2027-03-09 10:30');
        $rx = ['medicine_name' => ['Amoklavin 1000 mg'], 'dosage' => ['Günde 2']];

        $this->put(route('encounters.save', $visit), self::NOTE + $rx)->assertSessionHasErrors('allergy_ack');
        $this->post(route('prescriptions.store', $visit), $rx)->assertSessionHasErrors('allergy_ack');
        $this->assertSame(0, Prescription::count());

        $this->post(route('prescriptions.store', $visit), ['medicine_name' => ['Parol'], 'dosage' => ['1']])->assertSessionHasNoErrors();
        $this->assertSame(1, Prescription::count());

        $second = $this->visit('2027-03-09 10:00');
        $this->put(route('encounters.save', $second), self::NOTE + $rx + ['allergy_ack' => 1])->assertSessionHasNoErrors();
        $this->assertSame(2, Prescription::count());
    }

    public function test_the_patient_list_searches_filters_and_shows_only_own_patients(): void
    {
        $this->patient->user->update(['name' => 'Gülşen Çelik']);
        $this->visit('2027-03-01 10:00', 'completed');
        $this->visit('2027-03-15 10:00');
        $stranger = $this->makePatient($this->makeUser('patient'));
        $stranger->user->update(['name' => 'Yabancı Hasta']);

        $this->get(route('doctor.patients'))->assertOk()->assertSee('Gülşen Çelik')->assertSee('01.03.2027')->assertSee('15.03.2027 10:00')->assertDontSee('Yabancı Hasta');
        $this->get(route('doctor.patients', ['search' => 'gulsen celik']))->assertSee('Gülşen Çelik');
        $this->get(route('doctor.patients', ['search' => 'zzz']))->assertDontSee('Gülşen Çelik');
        $this->get(route('doctor.patients', ['filter' => 'attention']))->assertDontSee('Gülşen Çelik');
        $this->actingAs($this->patient->user)->get(route('doctor.patients'))->assertForbidden();
    }

    public function test_the_attention_list_uses_the_latest_value_and_respects_the_permission(): void
    {
        $this->visit('2027-03-01 10:00', 'completed');
        $measure = fn (array $data) => Measurement::create($data + ['patient_id' => $this->patient->id, 'type' => 'pressure', 'measured_at' => now()]);

        $measure(['value' => 160, 'value2' => 95, 'measured_at' => now()->subDays(40)]);
        $this->assertCount(0, Attention::for($this->doctor));
        $measure(['value' => 150, 'value2' => 92, 'measured_at' => now()->subDays(3)]);
        $this->assertSame('high', Attention::for($this->doctor)[0]['direction']);
        $measure(['type' => 'glucose', 'value' => 62, 'measured_at' => now()]);
        $rows = Attention::for($this->doctor);
        $this->assertSame(['low', 'high'], $rows->pluck('direction')->all());
        $this->assertTrue($rows[0]['urgent']);
        $measure(['value' => 125, 'value2' => 80]);
        $this->assertCount(1, Attention::for($this->doctor));

        RecordPermission::create(['patient_id' => $this->patient->id, 'doctor_id' => $this->doctor->id, 'allowed' => false]);
        $this->assertCount(0, Attention::for($this->doctor));
    }

    public function test_templates_are_private_to_the_doctor(): void
    {
        $this->postJson(route('doctor.templates.store'), ['type' => 'prescription', 'name' => 'Soğuk algınlığı', 'medicine_name' => ['Parol'], 'dosage' => ['Günde 2']])
            ->assertCreated()->assertJsonPath('content.medicines.0.name', 'Parol');
        $this->post(route('doctor.templates.store'), ['type' => 'note', 'name' => 'Boş'])->assertSessionHasErrors('diagnosis');
        $this->post(route('doctor.templates.store'), ['type' => 'note', 'name' => 'Grip'] + self::NOTE)->assertSessionHasNoErrors();
        $this->get(route('doctor.templates'))->assertOk()->assertSee('Soğuk algınlığı')->assertSee('Grip');
        $visit = $this->visit('2027-03-09 10:30');
        $this->get(route('encounters.edit', $visit))->assertViewHas('prescriptionTemplates', fn ($items) => $items->pluck('name')->all() === ['Soğuk algınlığı']);

        $template = DoctorTemplate::where('type', 'note')->firstOrFail();
        $other = $this->makeUser('doctor');
        $this->makeDoctor($other);
        $this->actingAs($other)->get(route('doctor.templates'))->assertDontSee('Grip');
        $this->patch(route('doctor.templates.update', $template), ['type' => 'note', 'name' => 'x', 'diagnosis' => 'y'])->assertForbidden();
        $this->delete(route('doctor.templates.destroy', $template))->assertForbidden();
        $this->actingAs($this->user)->delete(route('doctor.templates.destroy', $template))->assertRedirect();
        $this->assertModelMissing($template);
    }

    public function test_the_statistics_count_only_this_doctor_and_period(): void
    {
        $paid = $this->visit('2027-03-01 10:00', 'completed');
        $this->visit('2027-02-02 10:30', 'completed');
        $this->visit('2027-02-03 14:00', 'no_show');
        $this->visit('2026-05-04 10:00', 'completed');
        Invoice::create(['appointment_id' => $paid->id, 'amount' => 400, 'status' => 'paid', 'paid_at' => '2027-03-02 09:00']);

        $this->get(route('doctor.stats', ['months' => 6]))->assertOk()
            ->assertViewHas('completed', 2)->assertViewHas('patients', 1)->assertViewHas('noShowRate', 33)->assertViewHas('returningRate', 100)
            ->assertViewHas('newByMonth', fn ($rows) => $rows->sum('value') === 0)->assertDontSee('Tahsil')
            ->assertViewHas('byHour', fn ($rows) => $rows->firstWhere('label', '10')['value'] === 2);
        $this->get(route('doctor.stats', ['months' => 12]))->assertViewHas('completed', 3)
            ->assertViewHas('newByMonth', fn ($rows) => $rows->sum('value') === 1);
    }

    public function test_the_new_pages_are_translated(): void
    {
        $keys = array_keys(require lang_path('tr/visit.php'));
        $visit = $this->visit('2027-03-09 10:30');
        foreach (['tr', 'en', 'de', 'fr', 'ru', 'ar', 'es', 'it', 'zh', 'ja'] as $locale) {
            $this->assertSame($keys, array_keys(require lang_path("{$locale}/visit.php")), $locale);
            $this->withSession(['locale' => $locale]);
            foreach ([route('doctor.patients'), route('doctor.templates'), route('doctor.stats'), route('encounters.edit', $visit)] as $url) {
                $this->assertDoesNotMatchRegularExpression('/>\s*(visit|care|clinical)\.[a-z_]+/', $this->get($url)->assertOk()->getContent());
            }
        }
    }
}
