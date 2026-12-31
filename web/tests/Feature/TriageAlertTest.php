<?php

namespace Tests\Feature;

use App\Http\Controllers\TriageController;
use App\Models\Appointment;
use App\Models\Patient;
use App\Models\TriageResult;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Facades\Mail;
use Tests\Concerns\CreatesClinicData;
use Tests\TestCase;

class TriageAlertTest extends TestCase
{
    use CreatesClinicData, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        app()->setLocale('tr');
    }

    /** @return array{0: User, 1: Patient} */
    private function patientNamed(string $name): array
    {
        $user = User::factory()->create(['role' => 'patient', 'name' => $name]);

        return [$user, $this->makePatient($user)];
    }

    private function makeResult(Patient $patient, string $urgency = 'critical'): TriageResult
    {
        return TriageResult::create([
            'patient_id' => $patient->id,
            'category_key' => 'chest',
            'category_label' => 'Gogus',
            'specialty' => 'Kardiyoloji',
            'urgency_level' => $urgency,
            'duration' => 'new',
            'severity' => 'severe',
            'answers' => ['q1' => 'yes'],
        ]);
    }

    /** @return list<string> */
    private function types(User $user): array
    {
        return $user->notifications()->get()->map(fn ($n) => $n->data['type'])->all();
    }

    public function test_a_critical_result_alerts_every_admin_with_the_patient_name(): void
    {
        [, $patient] = $this->patientNamed('Hasta Kritik');
        $admins = [$this->makeUser('admin'), $this->makeUser('admin')];

        $this->makeResult($patient);

        foreach ($admins as $admin) {
            $notes = $admin->notifications()->get();
            $this->assertCount(1, $notes);
            $data = $notes->first()->data;
            $this->assertSame('triage_critical', $data['type']);
            $this->assertSame('Hasta Kritik', $data['params']['name']);
            $this->assertSame('chest', $data['params']['category_key']);
            $this->assertArrayNotHasKey('category', $data['params']);
            $this->assertSame('/admin/dashboard', $data['url']);
        }
    }

    public function test_only_doctors_with_a_confirmed_upcoming_appointment_are_alerted(): void
    {
        [, $patient] = $this->patientNamed('Hasta Ilgili');

        $related = $this->makeUser('doctor');
        $relatedDoctor = $this->makeDoctor($related);
        $past = $this->makeUser('doctor');
        $pastDoctor = $this->makeDoctor($past);
        $cancelled = $this->makeUser('doctor');
        $cancelledDoctor = $this->makeDoctor($cancelled);
        $pending = $this->makeUser('doctor');
        $pendingDoctor = $this->makeDoctor($pending);
        $unrelated = $this->makeUser('doctor');
        $this->makeDoctor($unrelated);

        $this->makeAppointment($patient, $relatedDoctor, 'confirmed');
        Appointment::create(['patient_id' => $patient->id, 'doctor_id' => $pastDoctor->id, 'scheduled_at' => now()->subDay(), 'status' => 'confirmed']);
        $this->makeAppointment($patient, $cancelledDoctor, 'cancelled');
        $this->makeAppointment($patient, $pendingDoctor, 'pending');
        DatabaseNotification::query()->delete();

        $this->makeResult($patient);

        $this->assertSame(['triage_critical'], $this->types($related));
        foreach (['past' => $past, 'cancelled' => $cancelled, 'pending' => $pending, 'unrelated' => $unrelated] as $label => $user) {
            $this->assertSame([], $this->types($user), "{$label} doktor uyari almamali");
        }

        $url = $related->notifications()->first()->data['url'];
        $this->assertSame(route('doctor.patient-history', $patient, false), $url);
        $this->actingAs($related)->get($url)->assertOk();
    }

    public function test_the_patient_and_other_patients_get_nothing(): void
    {
        [$patientUser, $patient] = $this->patientNamed('Hasta Sessiz');
        [$otherUser] = $this->patientNamed('Hasta Baska');

        $this->makeResult($patient);

        $this->assertSame([], $this->types($patientUser));
        $this->assertSame([], $this->types($otherUser));
    }

    public function test_moderate_and_low_results_do_not_alert(): void
    {
        [, $patient] = $this->patientNamed('Hasta Hafif');
        $admin = $this->makeUser('admin');

        $this->makeResult($patient, 'moderate');
        $this->makeResult($patient, 'low');

        $this->assertSame(0, $admin->notifications()->count());
    }

    public function test_a_repeat_critical_result_within_thirty_minutes_does_not_alert_again(): void
    {
        [, $patient] = $this->patientNamed('Hasta Tekrar');
        $admin = $this->makeUser('admin');

        $this->makeResult($patient);
        $this->assertSame(1, $admin->notifications()->count());

        $this->travel(10)->minutes();
        $this->makeResult($patient);
        $this->assertSame(1, $admin->notifications()->count());

        // Onceki kritik sonuc 31 dakika onceye kaldi: yeni uyari gider.
        $this->travel(31)->minutes();
        $this->makeResult($patient);
        $this->assertSame(2, $admin->notifications()->count());
    }

    public function test_the_alert_is_shown_translated_on_the_notification_page(): void
    {
        [, $patient] = $this->patientNamed('Hasta Sayfa');
        $admin = $this->makeUser('admin');

        $this->makeResult($patient);

        $this->withSession(['locale' => 'tr'])->actingAs($admin)->get(route('notifications.index'))
            ->assertOk()
            ->assertSee(trans('notifications.triage_critical', ['name' => 'Hasta Sayfa', 'category' => trans('triage.categories.chest.label', [], 'tr')], 'tr'));
    }

    public function test_a_red_flag_answer_through_the_real_triage_endpoint_alerts_the_admin(): void
    {
        try {
            $controller = new TriageController;
            $categories = (new \ReflectionClass($controller))->getProperty('categories')->getValue($controller);
        } catch (\Throwable $e) {
            $this->markTestSkipped('Kategori verisine erisilemedi: ' . $e->getMessage());
        }

        $key = array_key_first($categories);
        $redFlag = $categories[$key]['redFlags'][0] ?? null;

        if (! $redFlag) {
            $this->markTestSkipped('Ilk kategoride kirmizi bayrak yok.');
        }

        [$patientUser] = $this->patientNamed('Hasta Gercek');
        $admin = $this->makeUser('admin');

        $this->withSession(['triage.category' => $key, 'triage.answers' => [$redFlag => 'yes']])
            ->actingAs($patientUser)
            ->post(route('triage.analyze'), ['duration' => 'new', 'severity' => 'severe'])
            ->assertOk();

        $this->assertSame('critical', TriageResult::firstOrFail()->urgency_level);
        $this->assertSame(['triage_critical'], $this->types($admin));
    }

    public function test_the_alert_translation_exists_in_every_language(): void
    {
        $missing = [];

        foreach (['tr', 'en', 'de', 'fr', 'ru', 'ar', 'es', 'it', 'zh', 'ja'] as $locale) {
            if (! Lang::hasForLocale('notifications.triage_critical', $locale)) {
                $missing[] = $locale;
            }
        }

        $this->assertSame([], $missing, 'Eksik ceviri: ' . implode(', ', $missing));
    }
}
