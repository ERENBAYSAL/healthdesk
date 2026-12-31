<?php

namespace Tests\Feature;

use App\Mail\TemporaryPasswordMail;
use App\Models\AuditLog;
use App\Models\TemporaryPassword;
use App\Models\User;
use App\Support\TemporaryPasswords;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class TemporaryPasswordTest extends TestCase
{
    use RefreshDatabase;

    private const OLD = 'EskiParola7x';

    protected function setUp(): void
    {
        parent::setUp();
        app()->setLocale('tr');
    }

    private function member(): User
    {
        return User::factory()->create(['role' => 'patient', 'password' => Hash::make(self::OLD)]);
    }

    /** Gecici sifre ister ve e-postadaki sifreyi dondurur (Mail::fake() cagrilmis olmali). */
    private function requestTemp(User $user): string
    {
        $this->post('/forgot-password', ['email' => $user->email])->assertSessionHasNoErrors();

        return Mail::sent(TemporaryPasswordMail::class)->last()->password;
    }

    private function signIn(User $user, string $password)
    {
        return $this->post('/login', ['email' => $user->email, 'password' => $password]);
    }

    public function test_the_forgot_password_page_explains_the_temporary_password(): void
    {
        $this->get('/forgot-password')->assertOk()
            ->assertSee(__('auth.forgot_temp_desc'))
            ->assertSee(__('auth.send_temp_password'));
    }

    public function test_known_and_unknown_addresses_get_the_same_answer_but_only_known_ones_get_mail(): void
    {
        Mail::fake();
        $user = $this->member();

        $this->post('/forgot-password', ['email' => $user->email])->assertSessionHas('status', __('auth.temp_sent'));
        $this->post('/forgot-password', ['email' => 'kimse@example.com'])->assertSessionHas('status', __('auth.temp_sent'));

        Mail::assertSent(TemporaryPasswordMail::class, 1);
        $this->assertDatabaseCount('temporary_passwords', 1);
    }

    public function test_the_mail_shows_the_password_in_the_right_language_and_is_never_queued(): void
    {
        $this->assertFalse(is_subclass_of(TemporaryPasswordMail::class, ShouldQueue::class));

        $mail = new TemporaryPasswordMail($this->member(), 'Abcd2345efgh', 30);

        $mail->assertSeeInHtml('Abcd2345efgh');
        $mail->assertHasSubject(__('mail.temp_password_subject'));
    }

    public function test_nothing_goes_to_the_queue_table_and_only_a_hash_is_stored(): void
    {
        config(['queue.default' => 'database']);
        $user = $this->member();

        $this->post('/forgot-password', ['email' => $user->email])->assertSessionHasNoErrors();

        $this->assertSame(0, DB::table('jobs')->count());
        $this->assertSame(1, app('mail.manager')->mailer('array')->getSymfonyTransport()->messages()->count());
        $this->assertStringStartsWith('$2y$', (string) TemporaryPassword::firstOrFail()->password_hash);
    }

    public function test_the_old_password_keeps_working_until_the_temporary_one_is_used(): void
    {
        Mail::fake();
        $user = $this->member();
        $this->requestTemp($user);

        $this->signIn($user, self::OLD)->assertSessionHasNoErrors();

        $this->assertAuthenticatedAs($user);
    }

    public function test_the_temporary_password_signs_in_and_becomes_the_account_password(): void
    {
        Mail::fake();
        $user = $this->member();
        $temporary = $this->requestTemp($user);

        $this->signIn($user, $temporary)->assertSessionHasNoErrors();
        $this->assertAuthenticatedAs($user);

        $this->post('/logout');
        $this->assertGuest();

        $this->signIn($user, self::OLD)->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->signIn($user, $temporary)->assertSessionHasNoErrors();
        $this->assertAuthenticatedAs($user);
    }

    public function test_a_wrong_or_expired_temporary_password_is_refused(): void
    {
        Mail::fake();
        $user = $this->member();
        $temporary = $this->requestTemp($user);

        $this->signIn($user, $temporary . 'x')->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->travel(31)->minutes();

        $this->signIn($user, $temporary)->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_a_new_request_replaces_the_previous_temporary_password(): void
    {
        Mail::fake();
        $user = $this->member();
        $first = $this->requestTemp($user);
        $second = $this->requestTemp($user);

        $this->assertNotSame($first, $second);

        $this->signIn($user, $first)->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->signIn($user, $second)->assertSessionHasNoErrors();
        $this->assertAuthenticatedAs($user);
    }

    public function test_requests_are_limited_without_revealing_whether_the_account_exists(): void
    {
        Mail::fake();

        for ($i = 0; $i < 3; $i++) {
            $this->post('/forgot-password', ['email' => 'kimse@example.com'])->assertSessionHasNoErrors();
        }

        $this->post('/forgot-password', ['email' => 'kimse@example.com'])->assertSessionHasErrors('email');
    }

    public function test_the_banner_shows_after_a_temporary_login_and_goes_away_after_changing_the_password(): void
    {
        Mail::fake();
        $user = $this->member();
        $temporary = $this->requestTemp($user);

        $this->signIn($user, $temporary);

        $this->get(route('notifications.index'))->assertOk()->assertSee(__('auth.temp_banner'));

        $this->put('/password', [
            'current_password' => $temporary,
            'password' => 'YeniParola8x',
            'password_confirmation' => 'YeniParola8x',
        ])->assertSessionHasNoErrors();

        $this->get(route('notifications.index'))->assertOk()->assertDontSee(__('auth.temp_banner'));
        $this->assertDatabaseCount('temporary_passwords', 0);
    }

    public function test_using_the_temporary_password_is_audited_without_the_password(): void
    {
        Mail::fake();
        $user = $this->member();
        $temporary = $this->requestTemp($user);

        $this->signIn($user, $temporary);

        $log = AuditLog::where('subject_type', 'user')->where('subject_id', $user->id)->where('action', 'updated')->latest('id')->first();

        $this->assertNotNull($log);
        $this->assertSame(['password' => true], $log->changes);
        $this->assertSame($user->id, (int) $log->user_id);
        $this->assertStringNotContainsString($temporary, json_encode(AuditLog::all()->toArray()));
    }

    public function test_generated_passwords_are_strong_and_unambiguous(): void
    {
        for ($i = 0; $i < 200; $i++) {
            $password = TemporaryPasswords::generate();

            $this->assertSame(12, strlen($password));
            $this->assertMatchesRegularExpression('/[A-Z]/', $password);
            $this->assertMatchesRegularExpression('/[a-z]/', $password);
            $this->assertMatchesRegularExpression('/[0-9]/', $password);
            $this->assertDoesNotMatchRegularExpression('/[0OIl1]/', $password);
        }
    }

    public function test_deleted_accounts_cannot_request_a_temporary_password(): void
    {
        Mail::fake();
        $user = $this->member();
        $user->delete();

        $this->post('/forgot-password', ['email' => $user->email])->assertSessionHasNoErrors();

        Mail::assertNothingOutgoing();
    }

    public function test_the_translations_exist_in_every_language(): void
    {
        $keys = [
            'mail' => ['temp_password_subject', 'temp_password_intro', 'temp_password_label', 'temp_password_valid', 'temp_password_change', 'temp_password_ignore'],
            'auth' => ['forgot_temp_desc', 'send_temp_password', 'temp_sent', 'temp_too_many', 'temp_banner', 'temp_banner_link'],
        ];
        $missing = [];

        foreach (['tr', 'en', 'de', 'fr', 'ru', 'ar', 'es', 'it', 'zh', 'ja'] as $locale) {
            foreach ($keys as $file => $names) {
                foreach ($names as $name) {
                    if (! Lang::hasForLocale("{$file}.{$name}", $locale)) {
                        $missing[] = "{$locale}:{$file}.{$name}";
                    }
                }
            }
        }

        $this->assertSame([], $missing, 'Eksik ceviri: ' . implode(', ', $missing));
    }
}
