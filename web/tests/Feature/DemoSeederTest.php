<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\AuditLog;
use App\Models\Doctor;
use App\Models\Encounter;
use App\Models\TimeOff;
use App\Models\TriageResult;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class DemoSeederTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        $this->seed(DemoSeeder::class);
    }

    public function test_it_creates_the_expected_accounts_and_records(): void
    {
        $this->assertSame(1, User::where('role', 'admin')->count());
        $this->assertSame(20, User::where('role', 'doctor')->count());
        $this->assertSame(6, User::where('role', 'patient')->count()); // bes hasta ve Ahmet'in cocugu
        $this->assertSame(20, Doctor::count());
        $this->assertSame(18, Appointment::count());
        $this->assertGreaterThanOrEqual(5, Encounter::count());
        $this->assertSame(2, TimeOff::count());
    }

    public function test_all_accounts_use_demo_addresses_and_are_verified(): void
    {
        $this->assertSame(0, User::where('email', 'not like', '%@healthdesk.test')->where('email', 'not like', '%@aile.healthdesk.invalid')->count());
        $this->assertSame(0, User::whereNull('email_verified_at')->where('email', 'not like', '%.invalid')->count());
    }

    public function test_running_the_seeder_twice_changes_nothing(): void
    {
        $count = fn () => [User::count(), Appointment::count(), Encounter::count(), DatabaseNotification::count(), AuditLog::count()];
        $before = $count();

        $this->seed(DemoSeeder::class);

        $this->assertSame($before, $count());
    }

    public function test_seeding_adds_no_system_noise_to_the_audit_log(): void
    {
        $this->assertGreaterThanOrEqual(4, AuditLog::count());
        $this->assertLessThanOrEqual(10, AuditLog::count());
        $this->assertSame(0, AuditLog::whereNull('user_id')->count());
    }

    public function test_demo_notifications_are_meaningful_and_translated(): void
    {
        $admin = User::where('role', 'admin')->firstOrFail();
        $ahmet = User::where('email', 'ahmet.yildirim@healthdesk.test')->firstOrFail();
        $selin = User::where('email', 'selin.arslan@healthdesk.test')->firstOrFail();

        $this->assertSame(['triage_critical'], $admin->notifications->pluck('data.type')->all());
        $this->assertEqualsCanonicalizing(['appointment_new', 'triage_critical'], $selin->notifications->pluck('data.type')->all());
        $this->assertSame(2, $ahmet->notifications()->count());
        $this->assertSame(1, $ahmet->unreadNotifications()->count());

        foreach (DatabaseNotification::all() as $note) {
            $this->assertTrue(Lang::has('notifications.' . $note->data['type']), (string) $note->data['type']);
        }
    }

    public function test_future_appointments_follow_the_booking_rules(): void
    {
        $active = Appointment::whereIn('status', ['pending', 'confirmed'])->where('scheduled_at', '>', now())->get();
        $this->assertGreaterThanOrEqual(4, $active->count());

        $slot = max(1, (int) config('clinic.slot_minutes'));
        $doctorTimes = [];
        $patientTimes = [];

        foreach ($active as $appointment) {
            $at = $appointment->scheduled_at;
            $label = "randevu #{$appointment->id} ({$at->format('Y-m-d H:i')})";

            $this->assertContains($at->dayOfWeekIso, config('clinic.open_days'), "{$label}: hafta sonuna denk geliyor");
            $this->assertGreaterThanOrEqual(config('clinic.start_time'), $at->format('H:i'), "{$label}: mesaiden once");
            $this->assertLessThan(config('clinic.end_time'), $at->format('H:i'), "{$label}: mesaiden sonra");
            $this->assertSame(0, $at->minute % $slot, "{$label}: zaman izgarasina uymuyor");
            $this->assertNull(TimeOff::covering($appointment->doctor_id, $at), "{$label}: izin ya da tatil gunune denk geliyor");

            $doctorKey = $appointment->doctor_id . '|' . $at->format('Y-m-d H:i');
            $patientKey = $appointment->patient_id . '|' . $at->format('Y-m-d H:i');
            $this->assertArrayNotHasKey($doctorKey, $doctorTimes, "{$label}: doktor ayni saatte iki kez dolu");
            $this->assertArrayNotHasKey($patientKey, $patientTimes, "{$label}: hasta ayni saatte iki kez dolu");
            $doctorTimes[$doctorKey] = true;
            $patientTimes[$patientKey] = true;
        }
    }

    public function test_triage_rows_use_known_categories_and_include_one_critical_case(): void
    {
        foreach (TriageResult::all() as $row) {
            $this->assertTrue(Lang::has('triage.categories.' . $row->category_key . '.label'), "Bilinmeyen kategori: {$row->category_key}");
        }

        $this->assertSame(1, TriageResult::where('urgency_level', 'critical')->count());
    }

    public function test_encounters_belong_to_completed_visits_of_the_same_doctor_and_patient(): void
    {
        foreach (Encounter::with('appointment')->get() as $encounter) {
            $this->assertSame('completed', $encounter->appointment->status);
            $this->assertSame($encounter->doctor_id, $encounter->appointment->doctor_id);
            $this->assertSame($encounter->patient_id, $encounter->appointment->patient_id);
            $this->assertFalse($encounter->isEditable(), 'Demo notlari eski, yani kilitli olmali');
        }
    }
}
