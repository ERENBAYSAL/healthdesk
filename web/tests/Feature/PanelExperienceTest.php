<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class PanelExperienceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        $this->seed(DemoSeeder::class);
        $this->withSession(['locale' => 'tr']);
    }

    private function user(string $name): User
    {
        return User::where('email', $name . '@healthdesk.test')->firstOrFail();
    }

    public function test_cancelling_asks_yes_or_no_first(): void
    {
        foreach (['ahmet.yildirim', 'ayse.yilmaz'] as $name) {
            $this->actingAs($this->user($name))->get(route('dashboard'))->assertOk()
                ->assertSee(__('ui.cancel_title', [], 'tr'))
                ->assertSee('role="alertdialog"', false)
                ->assertSee('>Evet</button>', false)
                ->assertSee('>Hayır</button>', false);
        }
    }

    public function test_the_account_menu_shows_neither_the_role_nor_the_email(): void
    {
        foreach (['ahmet.yildirim' => 'health-tools', 'ayse.yilmaz' => 'dashboard', 'admin' => 'admin.dashboard'] as $name => $page) {
            $user = $this->user($name);
            $html = $this->actingAs($user)->get(route($page))->assertOk()->getContent();

            $this->assertStringNotContainsString($user->email, $html);
            $this->assertStringNotContainsString(__('nav.role_' . $user->role, [], 'tr') . ' ·', $html);
        }
    }

    public function test_the_old_password_stops_working_after_a_change(): void
    {
        $user = $this->user('ahmet.yildirim');
        $user->createToken('telefon');
        $change = fn (string $current, string $new) => $this->actingAs($user)->from(route('profile.edit'))
            ->put(route('password.update'), ['current_password' => $current, 'password' => $new, 'password_confirmation' => $new]);

        $change('Yanlis1234', 'YeniParola8x')->assertSessionHasErrorsIn('updatePassword', 'current_password');
        $user->forceFill(['password' => Hash::make('EskiParola7x')])->save();
        $change('EskiParola7x', 'EskiParola7x')->assertSessionHasErrorsIn('updatePassword', ['password' => __('ui.password_same', [], 'tr')]);
        $change('EskiParola7x', 'YeniParola8x')->assertSessionHasNoErrors();

        $this->assertSame(0, $user->tokens()->count(), 'mobil oturumlar kapanmali');

        $this->post(route('logout'));
        $this->post('/login', ['email' => $user->email, 'password' => 'EskiParola7x'])->assertSessionHasErrors();
        $this->assertGuest();
        $this->post('/login', ['email' => $user->email, 'password' => 'YeniParola8x'])->assertSessionHasNoErrors();
        $this->assertAuthenticatedAs($user->fresh());
    }

    public function test_changing_the_password_closes_sessions_on_other_devices(): void
    {
        config(['session.driver' => 'database']);
        $user = $this->user('ahmet.yildirim');
        foreach ([$user->id, $this->user('selma.korkmaz')->id] as $index => $id) {
            DB::table('sessions')->insert(['id' => 'cihaz-' . $index, 'user_id' => $id, 'payload' => '', 'last_activity' => time()]);
        }

        $this->actingAs($user)->put(route('password.update'), ['current_password' => 'demo1234', 'password' => 'YeniParola8x', 'password_confirmation' => 'YeniParola8x'])->assertSessionHasNoErrors();

        $this->assertDatabaseMissing('sessions', ['id' => 'cihaz-0']);
        $this->assertDatabaseHas('sessions', ['id' => 'cihaz-1']);
    }

    public function test_every_panel_page_opens_in_every_language(): void
    {
        $pages = [
            'ahmet.yildirim' => ['dashboard', 'patient.profile.show', 'medical-records', 'medical-records.timeline', 'patient.visits', 'notifications.index', 'health-tools', 'profile.edit'],
            'ayse.yilmaz' => ['dashboard', 'doctor.profile.show', 'doctor.calendar', 'doctor.appointments', 'doctor.records'],
            'admin' => ['admin.dashboard', 'admin.patients', 'admin.doctors', 'admin.appointments'],
        ];

        foreach (['tr', 'en', 'de', 'fr', 'ru', 'ar', 'es', 'it', 'zh', 'ja'] as $locale) {
            foreach ($pages as $name => $routes) {
                foreach ($routes as $route) {
                    $html = $this->withSession(['locale' => $locale])->actingAs($this->user($name))->get(route($route))->assertOk()->getContent();
                    $this->assertDoesNotMatchRegularExpression('/>\s*(ui|nav|dashboard|patient)\.[a-z_]+\s*</', $html, "{$locale} {$route}: cevrilmemis metin");
                }
            }
        }
    }
}
