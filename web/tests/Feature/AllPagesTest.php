<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Invoice;
use App\Models\LabResult;
use App\Models\Patient;
use App\Models\Prescription;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AllPagesTest extends TestCase
{
    use RefreshDatabase;

    private const LOCALES = ['tr', 'en', 'de', 'fr', 'ru', 'ar', 'es', 'it', 'zh', 'ja'];

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        Storage::fake('local');
        Storage::fake('public');
        $this->seed(DemoSeeder::class);
    }

    /** @return list<string> */
    private function pageUrls(): array
    {
        $ids = [
            'appointment' => Appointment::where('status', 'completed')->orderBy('id')->limit(6)->pluck('id')->all(),
            'invoice' => Invoice::orderBy('id')->limit(6)->pluck('id')->all(),
            'prescription' => Prescription::orderBy('id')->limit(6)->pluck('id')->all(),
            'labResult' => LabResult::orderBy('id')->limit(6)->pluck('id')->all(),
            'patient' => Patient::orderBy('id')->pluck('id')->all(),
        ];

        $skip = '#^/?(api/|sanctum|up$|storage|locale|reset-password|verify-email|email|confirm-password|forgot-password|login|register|logout)#';
        $urls = [];

        foreach (Route::getRoutes()->getRoutes() as $route) {
            if (! in_array('GET', $route->methods(), true) || preg_match($skip, $route->uri())) {
                continue;
            }

            preg_match_all('/\{(\w+)\}/', $route->uri(), $params);

            if (count($params[1]) === 0) {
                $urls[] = '/' . ltrim($route->uri(), '/');
            } elseif (count($params[1]) === 1 && isset($ids[$params[1][0]])) {
                foreach ($ids[$params[1][0]] as $id) {
                    $urls[] = '/' . ltrim(str_replace('{' . $params[1][0] . '}', (string) $id, $route->uri()), '/');
                }
            }
        }

        return array_values(array_unique($urls));
    }

    public function test_no_page_returns_a_server_error_for_any_role_with_the_demo_data(): void
    {
        $emails = [
            'admin@healthdesk.test',
            'ayse.yilmaz@healthdesk.test',
            'selin.arslan@healthdesk.test',
            'merve.polat@healthdesk.test',
            'ahmet.yildirim@healthdesk.test',
            'selma.korkmaz@healthdesk.test',
            'can.bozkurt@healthdesk.test',
        ];

        $urls = $this->pageUrls();
        $errors = [];
        $checked = 0;
        $opened = 0;

        foreach ($emails as $email) {
            $user = User::where('email', $email)->firstOrFail();

            foreach ($urls as $url) {
                $status = $this->actingAs($user->fresh())->get($url)->getStatusCode();
                $checked++;
                $opened += $status === 200 ? 1 : 0;

                if ($status >= 500) {
                    $errors[] = "{$status} {$email} {$url}";
                }
            }
        }

        $this->assertSame([], $errors, "Sunucu hatasi veren sayfalar:\n" . implode("\n", $errors));
        $this->assertGreaterThan(100, $opened, "Cok az sayfa acildi: {$checked} istekten {$opened} tanesi 200 dondu");
    }

    public function test_public_pages_open_in_every_language(): void
    {
        $failures = [];

        foreach (self::LOCALES as $locale) {
            foreach (['/', '/doctors', '/gizlilik', '/kullanim-kosullari', '/login', '/register', '/forgot-password'] as $path) {
                $status = $this->withSession(['locale' => $locale])->get($path)->getStatusCode();

                if ($status !== 200) {
                    $failures[] = "{$status} {$locale} {$path}";
                }
            }
        }

        $this->assertSame([], $failures, "Acilmayan sayfalar:\n" . implode("\n", $failures));
    }

    public function test_the_main_pages_open_in_every_language_for_every_role(): void
    {
        $pages = [
            'ahmet.yildirim' => ['dashboard', 'medical-records', 'medical-records.timeline', 'notifications.index', 'appointments.book', 'patient.visits', 'patient.profile.show', 'triage.create'],
            'selin.arslan' => ['dashboard', 'doctor.calendar', 'doctor.records', 'doctor.profile.show', 'notifications.index'],
            'admin' => ['admin.dashboard', 'admin.patients', 'admin.doctors', 'admin.appointments', 'admin.payments', 'admin.time-offs.index', 'admin.audit-log.index', 'admin.trash', 'notifications.index'],
        ];
        $failures = [];

        foreach ($pages as $local => $routes) {
            $user = User::where('email', $local . '@healthdesk.test')->firstOrFail();

            foreach (self::LOCALES as $locale) {
                foreach ($routes as $name) {
                    $status = $this->withSession(['locale' => $locale])->actingAs($user->fresh())->get(route($name))->getStatusCode();

                    if ($status !== 200) {
                        $failures[] = "{$status} {$local} {$locale} {$name}";
                    }
                }
            }
        }

        $this->assertSame([], $failures, "Acilmayan sayfalar:\n" . implode("\n", $failures));
    }
}
