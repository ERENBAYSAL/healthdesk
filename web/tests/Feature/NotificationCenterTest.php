<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\User;
use App\Models\WaitlistEntry;
use App\Notifications\AppNotification;
use App\Services\WaitlistNotifier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Tests\Concerns\CreatesClinicData;
use Tests\TestCase;

class NotificationCenterTest extends TestCase
{
    use CreatesClinicData, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        app()->setLocale('tr');
    }

    /** @return array{0: User, 1: User, 2: Appointment} doktor, hasta, randevu (bildirimleri temizlenmis) */
    private function scene(string $status = 'confirmed'): array
    {
        $docUser = $this->makeUser('doctor');
        $doctor = $this->makeDoctor($docUser);
        $patientUser = $this->makeUser('patient');
        $patient = $this->makePatient($patientUser);
        $appointment = $this->makeAppointment($patient, $doctor, $status);
        DatabaseNotification::query()->delete();

        return [$docUser, $patientUser, $appointment];
    }

    /** @return list<string> */
    private function types(User $user): array
    {
        return $user->notifications()->get()->map(fn ($n) => $n->data['type'])->all();
    }

    private function notify(User $user, string $type = 'appointment_cancelled', array $params = []): void
    {
        $user->notify(new AppNotification($type, $params + ['name' => 'Dr. Deneme', 'date' => '01.01.2027 10:00'], '/dashboard'));
    }

    public function test_a_web_booking_notifies_the_doctor_only(): void
    {
        $docUser = $this->makeUser('doctor');
        $doctor = $this->makeDoctor($docUser);
        $patientUser = $this->makeUser('patient');
        $this->makePatient($patientUser);
        $slot = now()->next(Carbon::MONDAY)->startOfDay()->setTime(10, 0);

        $this->actingAs($patientUser)->post(route('appointments.store'), [
            'doctor_id' => $doctor->id,
            'scheduled_at' => $slot->format('Y-m-d\TH:i'),
        ])->assertRedirect(route('dashboard'));

        $notes = $docUser->notifications()->get();
        $this->assertCount(1, $notes);
        $data = $notes->first()->data;
        $this->assertSame('appointment_new', $data['type']);
        $this->assertSame($patientUser->name, $data['params']['name']);
        $this->assertSame($slot->format('d.m.Y H:i'), $data['params']['date']);
        $this->assertSame('/dashboard', $data['url']);
        $this->assertSame([], $this->types($patientUser));
    }

    public function test_a_patient_cancellation_notifies_the_doctor_only(): void
    {
        [$docUser, $patientUser, $appointment] = $this->scene();

        $this->actingAs($patientUser)->patch(route('appointments.cancel', $appointment))->assertRedirect(route('dashboard'));

        $this->assertSame(['appointment_cancelled'], $this->types($docUser));
        $this->assertSame($patientUser->name, $docUser->notifications()->first()->data['params']['name']);
        $this->assertSame([], $this->types($patientUser));
    }

    public function test_a_doctor_cancellation_notifies_the_patient_only(): void
    {
        [$docUser, $patientUser, $appointment] = $this->scene();

        $this->actingAs($docUser)->patch(route('appointments.updateStatus', $appointment), ['status' => 'cancelled'])
            ->assertRedirect(route('dashboard'));

        $this->assertSame(['appointment_cancelled'], $this->types($patientUser));
        $this->assertSame($docUser->name, $patientUser->notifications()->first()->data['params']['name']);
        $this->assertSame([], $this->types($docUser));
    }

    public function test_an_admin_cancellation_notifies_both_sides(): void
    {
        [$docUser, $patientUser, $appointment] = $this->scene();
        $admin = $this->makeUser('admin');

        $this->actingAs($admin)->patch(route('admin.appointments.update', $appointment), [
            'status' => 'cancelled',
            'scheduled_at' => $appointment->scheduled_at->format('Y-m-d H:i:s'),
        ])->assertRedirect(route('admin.appointments'));

        $this->assertSame(['appointment_cancelled'], $this->types($docUser));
        $this->assertSame(['appointment_cancelled'], $this->types($patientUser));
    }

    public function test_completing_an_appointment_notifies_the_patient_with_a_dashboard_link(): void
    {
        [$docUser, $patientUser, $appointment] = $this->scene();
        $this->travelTo($appointment->scheduled_at->copy()->addMinutes(5));

        $this->actingAs($docUser)->patch(route('appointments.updateStatus', $appointment), ['status' => 'completed'])
            ->assertRedirect(route('dashboard'));

        $note = $patientUser->notifications()->first();
        $this->assertSame('appointment_completed', $note->data['type']);
        $this->assertSame('/dashboard', $note->data['url']);
        $this->assertSame([], $this->types($docUser));
    }

    public function test_a_no_show_notifies_the_patient(): void
    {
        [$docUser, $patientUser, $appointment] = $this->scene();
        $this->travelTo($appointment->scheduled_at->copy()->addMinutes(5));

        $this->actingAs($docUser)->patch(route('appointments.updateStatus', $appointment), ['status' => 'no_show'])
            ->assertRedirect(route('dashboard'));

        $this->assertSame(['appointment_no_show'], $this->types($patientUser));
        $this->assertSame([], $this->types($docUser));
    }

    public function test_an_admin_reschedule_notifies_both_and_unrelated_updates_notify_nobody(): void
    {
        [$docUser, $patientUser, $appointment] = $this->scene();
        $admin = $this->makeUser('admin');
        // Gecerli bir saat: iki hafta sonrasinin ilk acik gununun acilis saati (haftanin gunune bagli degil).
        $newTime = now()->addWeeks(2)->startOfWeek()->addDays(array_values(config('clinic.open_days'))[0] - 1)->setTimeFromTimeString(config('clinic.start_time'));

        $appointment->update(['reminder_sent' => true]);
        $this->assertSame([], $this->types($docUser));
        $this->assertSame([], $this->types($patientUser));

        $this->actingAs($admin)->patch(route('admin.appointments.update', $appointment), [
            'status' => 'confirmed',
            'scheduled_at' => $newTime->format('Y-m-d H:i:s'),
        ])->assertRedirect(route('admin.appointments'));

        foreach ([$docUser, $patientUser] as $user) {
            $this->assertSame(['appointment_rescheduled'], $this->types($user));
            $this->assertSame($newTime->format('d.m.Y H:i'), $user->notifications()->first()->data['params']['date']);
        }
    }

    public function test_a_waitlist_offer_notifies_the_patient(): void
    {
        [, , $appointment] = $this->scene();
        $waitingUser = $this->makeUser('patient');
        $waiting = $this->makePatient($waitingUser);
        WaitlistEntry::create(['patient_id' => $waiting->id, 'doctor_id' => $appointment->doctor_id, 'status' => 'waiting']);
        $slot = $appointment->scheduled_at->copy()->addDays(3)->setTime(16, 0);

        $this->assertNotNull(WaitlistNotifier::notifyNext($appointment->doctor_id, $slot));

        $note = $waitingUser->notifications()->first();
        $this->assertSame('waitlist_offer', $note->data['type']);
        $this->assertSame($slot->format('d.m.Y H:i'), $note->data['params']['date']);
        $this->assertSame('/dashboard', $note->data['url']);
    }

    public function test_inactive_or_past_appointments_do_not_notify_the_doctor_on_creation(): void
    {
        $docUser = $this->makeUser('doctor');
        $doctor = $this->makeDoctor($docUser);
        $patient = $this->makePatient($this->makeUser('patient'));

        $this->makeAppointment($patient, $doctor, 'cancelled');
        $this->makeAppointment($patient, $doctor, 'completed');
        Appointment::create(['patient_id' => $patient->id, 'doctor_id' => $doctor->id, 'scheduled_at' => now()->subDay(), 'status' => 'confirmed']);

        $this->assertSame(0, $docUser->notifications()->count());
    }

    public function test_the_page_lists_only_own_notifications_and_marks_them_read(): void
    {
        $user = $this->makeUser('patient');
        $this->makePatient($user);
        $other = $this->makeUser('patient');
        $this->makePatient($other);

        $this->notify($user, 'appointment_cancelled', ['name' => 'Dr. Ilk']);
        $this->notify($user, 'appointment_cancelled', ['name' => 'Dr. Ikinci']);
        $this->notify($user, 'appointment_cancelled', ['name' => 'Dr. Okunmus']);
        $this->notify($other, 'appointment_cancelled', ['name' => 'Dr. Baskasi']);
        $user->notifications()->where('data', 'like', '%Okunmus%')->first()->markAsRead();

        $this->actingAs($user)->get(route('notifications.index'))
            ->assertOk()
            ->assertSee('Dr. Ilk')
            ->assertSee('Dr. Ikinci')
            ->assertSee('Dr. Okunmus')
            ->assertDontSee('Dr. Baskasi')
            ->assertViewHas('unreadIds', fn ($ids) => count($ids) === 2);

        $this->assertSame(0, $user->unreadNotifications()->count());
        $this->assertSame(1, $other->unreadNotifications()->count());

        $this->get(route('notifications.index'))->assertViewHas('unreadIds', fn ($ids) => $ids === []);
    }

    public function test_the_sidebar_count_is_shared_and_cleared(): void
    {
        $user = $this->makeUser('patient');
        $this->makePatient($user);
        $this->notify($user);
        $this->notify($user);

        $this->actingAs($user)->get(route('dashboard'))->assertViewHas('unreadNotificationCount', 2);
        $this->get(route('notifications.index'))->assertOk()->assertViewHas('unreadNotificationCount', 0);
        $this->get(route('dashboard'))->assertViewHas('unreadNotificationCount', 0);
    }

    public function test_messages_are_translated_when_shown_and_escaped(): void
    {
        $user = $this->makeUser('doctor');
        $this->makeDoctor($user);
        $this->notify($user, 'appointment_cancelled', ['name' => 'Dr. Dil']);
        $this->notify($user, 'appointment_new', ['name' => '<script>alert(1)</script>']);

        foreach (['tr', 'en'] as $locale) {
            $this->withSession(['locale' => $locale])->actingAs($user->fresh())->get(route('notifications.index'))
                ->assertOk()
                ->assertSee(trans('notifications.appointment_cancelled', ['name' => 'Dr. Dil', 'date' => '01.01.2027 10:00'], $locale));
        }

        $this->get(route('notifications.index'))
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false);
    }

    public function test_only_displayed_notifications_are_marked_read(): void
    {
        $user = $this->makeUser('patient');
        $this->makePatient($user);

        for ($i = 0; $i < 25; $i++) {
            $this->notify($user);
        }

        $this->actingAs($user)->get(route('notifications.index'))
            ->assertOk()
            ->assertViewHas('notifications', fn ($n) => $n->count() === 20 && $n->total() === 25);
        $this->assertSame(5, $user->unreadNotifications()->count());

        $this->get(route('notifications.index', ['page' => 2]))
            ->assertViewHas('notifications', fn ($n) => $n->count() === 5);
        $this->assertSame(0, $user->unreadNotifications()->count());
    }

    public function test_guests_are_redirected_and_every_role_can_open_the_page(): void
    {
        $this->get(route('notifications.index'))->assertRedirect(route('login'));

        $patient = $this->makeUser('patient');
        $this->makePatient($patient);
        $doctor = $this->makeUser('doctor');
        $this->makeDoctor($doctor);

        foreach ([$patient, $doctor, $this->makeUser('admin')] as $user) {
            $this->actingAs($user)->get(route('notifications.index'))->assertOk();
        }
    }

    public function test_a_failing_notification_write_never_breaks_the_main_action(): void
    {
        Log::spy();
        DatabaseNotification::creating(function () {
            throw new \RuntimeException('bildirim servisi kapali');
        });

        try {
            [, , $appointment] = $this->scene();
        } finally {
            DatabaseNotification::flushEventListeners();
        }

        $this->assertNotNull(Appointment::find($appointment->id));
        $this->assertSame(0, DatabaseNotification::count());
        Log::shouldHaveReceived('error');
    }

    public function test_the_sidebar_links_to_the_notification_center_for_patients_and_admins(): void
    {
        $patientUser = $this->makeUser('patient');
        $this->makePatient($patientUser);

        $this->actingAs($patientUser)->get(route('dashboard'))->assertOk()->assertSee(route('notifications.index'), false);
        $this->actingAs($this->makeUser('admin'))->get(route('admin.patients'))->assertOk()->assertSee(route('notifications.index'), false);
    }

    public function test_the_notification_translations_exist_in_every_language(): void
    {
        $keys = ['title', 'none', 'new_badge', 'open', 'unknown', 'appointment_new', 'appointment_cancelled', 'appointment_completed',
            'appointment_no_show', 'appointment_rescheduled', 'waitlist_offer'];
        $missing = [];

        foreach (['tr', 'en', 'de', 'fr', 'ru', 'ar', 'es', 'it', 'zh', 'ja'] as $locale) {
            foreach ($keys as $key) {
                if (! Lang::hasForLocale("notifications.{$key}", $locale)) {
                    $missing[] = "{$locale}:{$key}";
                }
            }
        }

        $this->assertSame([], $missing, 'Eksik ceviri: ' . implode(', ', $missing));
    }
}
