<?php

namespace Tests\Feature;

use App\Mail\WelcomeMail;
use App\Models\ErrorReport;
use App\Models\User;
use App\Notifications\AppNotification;
use App\Support\Devices;
use App\Support\ErrorTracker;
use App\Support\LiveFeed;
use App\Support\SystemHealth;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Mail\Events\MessageSending;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Route;
use Tests\Concerns\CreatesClinicData;
use Tests\TestCase;

class OperationsTest extends TestCase
{
    use CreatesClinicData, RefreshDatabase;

    private const CHROME = 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0 Safari/537.36';

    protected function setUp(): void
    {
        parent::setUp();
        app()->setLocale('tr');
    }

    private function openSession(User $user, string $id, string $agent = self::CHROME): void
    {
        DB::table('sessions')->insert(['id' => $id, 'user_id' => $user->id, 'ip_address' => '10.0.0.7', 'user_agent' => $agent, 'payload' => '', 'last_activity' => now()->getTimestamp()]);
    }

    public function test_a_user_sees_and_closes_only_their_own_devices(): void
    {
        config(['session.driver' => 'database']);
        $user = $this->makeUser('patient');
        $this->makePatient($user);
        $other = $this->makeUser('doctor');
        $this->openSession($user, 'evdeki', 'Mozilla/5.0 (iPhone; CPU iPhone OS 26_0 like Mac OS X) Version/26.0 Mobile/15E148 Safari/604.1');
        $this->openSession($user, 'isteki');
        $this->openSession($other, 'baskasinin');
        $token = $user->createToken('mobil')->accessToken;
        $user->forceFill(['remember_token' => 'eski'])->save();
        $key = fn (string $id) => hash_hmac('sha256', $id, (string) config('app.key'));

        $this->actingAs($user)->get(route('profile.edit'))->assertOk()
            ->assertSee('Safari, iPhone')->assertSee('Chrome, macOS')->assertSee('Mobil uygulama')
            ->assertDontSee('evdeki')->assertDontSee('baskasinin');

        $this->delete(route('sessions.destroy', $key('baskasinin')))->assertNotFound();
        $this->delete(route('sessions.destroy', $key('evdeki')))->assertRedirect(route('profile.edit'));
        $this->assertFalse(DB::table('sessions')->where('id', 'evdeki')->exists());
        $this->assertTrue(DB::table('sessions')->where('id', 'isteki')->exists());
        $this->assertNotSame('eski', $user->fresh()->remember_token);

        $this->delete(route('sessions.destroy', $key('token-' . $token->id)))->assertRedirect();
        $this->assertSame(0, $user->tokens()->count());

        $user->createToken('mobil');
        $this->delete(route('sessions.destroy-others'))->assertRedirect();
        $this->assertFalse(DB::table('sessions')->where('id', 'isteki')->exists());
        $this->assertSame(0, $user->tokens()->count());
        $this->assertTrue(DB::table('sessions')->where('id', 'baskasinin')->exists());
        $this->assertSame('Bilinmeyen cihaz', Devices::name('curl'));
    }

    public function test_pages_carry_a_content_security_policy_and_no_inline_handlers(): void
    {
        $admin = $this->makeUser('admin');

        foreach (['/', '/doctors', '/login', '/gizlilik', '/yok', '/admin/dashboard', '/admin/appointments'] as $path) {
            str_starts_with($path, '/admin') && $this->actingAs($admin);
            $response = $this->get($path);
            $policy = (string) $response->headers->get('Content-Security-Policy');
            $html = (string) $response->getContent();

            $this->assertMatchesRegularExpression("/script-src 'self' 'nonce-([^']+)' 'unsafe-eval'/", $policy, $path);
            $this->assertStringContainsString("object-src 'none'", $policy);
            preg_match("/'nonce-([^']+)'/", $policy, $nonce);
            preg_match_all('/<script(?![^>]*nonce="' . preg_quote($nonce[1], '/') . '")[^>]*>/', $html, $bare);
            $this->assertSame([], $bare[0], $path);
            $this->assertDoesNotMatchRegularExpression('/\son(click|change|submit|load)=|href="javascript:/i', $html, $path);
        }
    }

    public function test_mail_waits_in_the_queue_and_keeps_the_language_of_the_sender(): void
    {
        config(['queue.default' => 'database']);
        app()->setLocale('de');
        Mail::to('a@healthdesk.test')->send(new WelcomeMail(User::factory()->create()));
        $this->assertSame(1, DB::table('jobs')->count());

        app()->setLocale('tr');
        $locale = null;
        Event::listen(MessageSending::class, function () use (&$locale) {
            $locale = app()->getLocale();
        });
        Artisan::call('queue:work', ['--stop-when-empty' => true]);

        $this->assertSame(0, DB::table('jobs')->count());
        $this->assertSame('de', $locale);
    }

    public function test_an_unexpected_error_is_grouped_cleaned_and_announced_once(): void
    {
        $admin = $this->makeUser('admin');
        Notification::fake();
        Route::middleware('web')->get('/bozuk', fn () => throw new \RuntimeException("Kayit 'Ali Veli' ali@x.test 10000000001 bulunamadi"));

        $this->get('/bozuk')->assertStatus(500);
        $this->get('/bozuk')->assertStatus(500);

        $error = ErrorReport::sole();
        $this->assertSame([2, 'RuntimeException', 'bozuk'], [$error->count, $error->type, $error->route]);
        foreach (['Ali', 'x.test', '10000000001'] as $secret) {
            $this->assertStringNotContainsString($secret, $error->message);
        }
        Notification::assertSentToTimes($admin, AppNotification::class, 1);

        $this->actingAs($admin)->get(route('admin.system'))->assertOk()->assertSee('RuntimeException')->assertSee('2 kez');
        $this->patch(route('admin.system.resolve', $error))->assertRedirect(route('admin.system'));
        $this->get(route('admin.system'))->assertSee('Açık hata yok.');

        // Cozulmus hata tekrarlanirsa yeniden acilir ve haber verilir.
        $this->get('/bozuk')->assertStatus(500);
        $this->assertNull($error->fresh()->resolved_at);
        Notification::assertSentToTimes($admin, AppNotification::class, 2);
    }

    public function test_expected_errors_are_not_reported(): void
    {
        $this->get('/yok')->assertNotFound();
        $this->post('/login', [])->assertSessionHasErrors();
        $this->assertSame(0, ErrorReport::count());
        ErrorTracker::record(new \LogicException('x'));
        $this->assertSame(1, ErrorReport::count());
    }

    public function test_the_system_page_shows_a_stopped_scheduler_and_failed_jobs(): void
    {
        $this->actingAs($this->makeUser('admin'));
        Cache::forget(SystemHealth::HEARTBEAT);
        $this->get(route('admin.system'))->assertOk()->assertSee('Çalışmıyor');

        Cache::put(SystemHealth::HEARTBEAT, now()->getTimestamp());
        DB::table('failed_jobs')->insert(['uuid' => 'x', 'connection' => 'database', 'queue' => 'default', 'payload' => '{}', 'exception' => 'x']);
        $checks = SystemHealth::checks();
        $this->assertTrue($checks['scheduler']['ok']);
        $this->assertFalse($checks['queue']['ok']);

        foreach (['patient', 'doctor', 'staff'] as $role) {
            $this->actingAs($this->makeUser($role))->get(route('admin.system'))->assertForbidden();
        }
    }

    public function test_the_live_feed_changes_with_a_new_visit_and_stays_private(): void
    {
        $doctor = $this->makeDoctor($this->makeUser('doctor'));
        $other = $this->makeDoctor($this->makeUser('doctor'), 'Dahiliye');
        $patient = $this->makePatient(User::factory()->create(['role' => 'patient', 'name' => 'Canli Hasta']));
        $first = $this->makeAppointment($patient, $other);
        $before = [LiveFeed::state($doctor->user), LiveFeed::state($other->user)];

        $second = $this->makeAppointment($patient, $doctor);

        $this->actingAs($doctor->user)->getJson(route('live', ['after' => $first->id]))->assertOk()
            ->assertJsonPath('last', $second->id)
            ->assertJsonPath('news.0', fn ($line) => str_contains($line, 'Canli Hasta'));
        $this->assertNotSame($before[0]['version'], LiveFeed::state($doctor->user)['version']);
        $this->assertSame([], LiveFeed::news($other->user, $first->id));
        $this->assertSame($before[1]['last'], LiveFeed::state($other->user)['last']);

        $this->actingAs($this->makeUser('staff'))->getJson(route('live', ['after' => $first->id]))->assertOk()->assertJsonCount(1, 'news');
        $this->actingAs($patient->user)->getJson(route('live'))->assertForbidden();
        $this->post('/logout');
        $this->getJson(route('live'))->assertUnauthorized();
    }
}
