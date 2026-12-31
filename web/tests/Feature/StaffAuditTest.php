<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesClinicData;
use Tests\TestCase;

class StaffAuditTest extends TestCase
{
    use CreatesClinicData, RefreshDatabase;

    private const LOCALES = ['tr', 'en', 'de', 'fr', 'ru', 'ar', 'es', 'it', 'zh', 'ja'];

    protected function setUp(): void
    {
        parent::setUp();
        app()->setLocale('tr');
    }

    public function test_creating_a_staff_account_is_recorded(): void
    {
        $admin = $this->makeUser('admin');

        $this->actingAs($admin)
            ->post(route('admin.staff.store'), ['name' => 'Elif Personel', 'email' => 'elif@example.com', 'password' => 'Zx7Qm2Kp9Lw'])
            ->assertRedirect();

        $staff = User::where('email', 'elif@example.com')->firstOrFail();
        $log = AuditLog::where('subject_type', 'user')->where('action', 'created')->where('subject_id', $staff->id)->first();

        $this->assertNotNull($log);
        $this->assertSame($admin->id, (int) $log->user_id);
        $this->assertSame('admin', $log->actor_role);
    }

    public function test_every_language_has_the_staff_role_label_for_the_audit_page(): void
    {
        foreach (self::LOCALES as $locale) {
            $texts = require lang_path($locale . '/audit.php');
            $this->assertNotSame('', trim((string) ($texts['role_staff'] ?? '')), $locale);
        }
    }

    public function test_the_audit_page_shows_the_staff_role_label(): void
    {
        $staff = $this->makeUser('staff');
        AuditLog::create([
            'user_id' => $staff->id,
            'actor_role' => 'staff',
            'action' => 'updated',
            'subject_type' => 'invoice',
            'subject_id' => 1,
            'changes' => ['status' => ['unpaid', 'paid']],
            'ip' => '127.0.0.1',
        ]);

        $this->withSession(['locale' => 'tr'])->actingAs($this->makeUser('admin'))
            ->get(route('admin.audit-log.index'))
            ->assertOk()
            ->assertSee(__('audit.role_staff'))
            ->assertDontSee('audit.role_staff');
    }
}
