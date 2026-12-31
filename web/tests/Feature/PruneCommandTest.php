<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Concerns\CreatesClinicData;
use Tests\TestCase;

class PruneCommandTest extends TestCase
{
    use CreatesClinicData, RefreshDatabase;

    private function notification(User $user, ?int $readDaysAgo, int $createdDaysAgo): string
    {
        $id = (string) Str::uuid();
        $created = now()->subDays($createdDaysAgo);

        DB::table('notifications')->insert([
            'id' => $id,
            'type' => 'App\\Notifications\\AppNotification',
            'notifiable_type' => User::class,
            'notifiable_id' => $user->id,
            'data' => json_encode(['type' => 'appointment_new', 'params' => [], 'url' => '/dashboard']),
            'read_at' => $readDaysAgo === null ? null : now()->subDays($readDaysAgo),
            'created_at' => $created,
            'updated_at' => $created,
        ]);

        return $id;
    }

    private function audit(int $daysAgo): int
    {
        return DB::table('audit_logs')->insertGetId([
            'action' => 'created',
            'subject_type' => 'appointment',
            'subject_id' => 1,
            'created_at' => now()->subDays($daysAgo),
        ]);
    }

    public function test_old_read_notifications_are_deleted_and_recent_ones_are_kept(): void
    {
        $user = $this->makeUser('patient');
        $old = $this->notification($user, 100, 120);
        $recent = $this->notification($user, 30, 50);

        $this->artisan('healthdesk:prune')->assertSuccessful();

        $this->assertDatabaseMissing('notifications', ['id' => $old]);
        $this->assertDatabaseHas('notifications', ['id' => $recent]);
    }

    public function test_unread_notifications_are_kept_longer_but_not_forever(): void
    {
        $user = $this->makeUser('patient');
        $fresh = $this->notification($user, null, 200);
        $stale = $this->notification($user, null, 400);

        $this->artisan('healthdesk:prune')->assertSuccessful();

        $this->assertDatabaseHas('notifications', ['id' => $fresh]);
        $this->assertDatabaseMissing('notifications', ['id' => $stale]);
    }

    public function test_old_audit_entries_are_deleted_and_recent_ones_are_kept(): void
    {
        $old = $this->audit(400);
        $recent = $this->audit(100);

        $this->artisan('healthdesk:prune')->assertSuccessful();

        $this->assertDatabaseMissing('audit_logs', ['id' => $old]);
        $this->assertDatabaseHas('audit_logs', ['id' => $recent]);
    }

    public function test_the_retention_periods_are_configurable(): void
    {
        config(['housekeeping.notifications_read_days' => 10, 'housekeeping.audit_days' => 20]);
        $user = $this->makeUser('patient');
        $goneNote = $this->notification($user, 11, 12);
        $keptNote = $this->notification($user, 9, 12);
        $goneAudit = $this->audit(21);
        $keptAudit = $this->audit(19);

        $this->artisan('healthdesk:prune')->assertSuccessful();

        $this->assertDatabaseMissing('notifications', ['id' => $goneNote]);
        $this->assertDatabaseHas('notifications', ['id' => $keptNote]);
        $this->assertDatabaseMissing('audit_logs', ['id' => $goneAudit]);
        $this->assertDatabaseHas('audit_logs', ['id' => $keptAudit]);
    }

    public function test_other_data_is_not_touched(): void
    {
        $user = $this->makeUser('patient');
        $patient = $this->makePatient($user);
        $this->audit(500);

        $this->artisan('healthdesk:prune')->assertSuccessful();

        $this->assertDatabaseHas('users', ['id' => $user->id]);
        $this->assertDatabaseHas('patients', ['id' => $patient->id]);
    }

    public function test_the_audit_model_stays_immutable_even_though_the_command_prunes(): void
    {
        $log = AuditLog::findOrFail($this->audit(1));

        $this->expectException(\LogicException::class);
        $log->delete();
    }
}
