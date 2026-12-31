<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProductionCheckTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->baseline();
    }

    private function baseline(array $override = []): void
    {
        config(array_merge([
            'app.debug' => false,
            'app.key' => 'base64:' . base64_encode(str_repeat('a', 32)),
            'app.url' => 'https://clinic.example.com',
            'session.secure' => true,
            'mail.default' => 'smtp',
            'queue.default' => 'database',
        ], $override));
    }

    private function asProduction(): void
    {
        $this->app->detectEnvironment(fn () => 'production');
    }

    /** @return array{0: int, 1: string} */
    private function checkConfig(): array
    {
        $exit = Artisan::call('healthdesk:check-production');

        return [$exit, Artisan::output()];
    }

    public function test_a_clean_production_setup_passes(): void
    {
        $this->asProduction();

        [$exit, $out] = $this->checkConfig();

        $this->assertSame(0, $exit, $out);
        $this->assertStringNotContainsString('FAIL', $out);
        $this->assertStringContainsString('0 failure(s)', $out);
    }

    public function test_debug_mode_fails_in_production_but_only_warns_elsewhere(): void
    {
        $this->baseline(['app.debug' => true]);

        [$exit, $out] = $this->checkConfig();
        $this->assertSame(0, $exit, $out);
        $this->assertStringContainsString('APP_DEBUG is enabled', $out);

        $this->asProduction();

        [$exit, $out] = $this->checkConfig();
        $this->assertSame(1, $exit);
        $this->assertStringContainsString('APP_DEBUG is enabled', $out);
    }

    public function test_a_missing_application_key_fails(): void
    {
        $this->baseline(['app.key' => '']);

        [$exit, $out] = $this->checkConfig();

        $this->assertSame(1, $exit);
        $this->assertStringContainsString('APP_KEY is not set', $out);
    }

    public function test_demo_accounts_fail_in_production_and_are_informational_locally(): void
    {
        User::factory()->create(['role' => 'admin', 'email' => 'admin@healthdesk.test']);

        [$exit, $out] = $this->checkConfig();
        $this->assertSame(0, $exit, $out);
        $this->assertStringContainsString('demo account', $out);

        $this->asProduction();

        [$exit, $out] = $this->checkConfig();
        $this->assertSame(1, $exit);
        $this->assertStringContainsString('remove them before going live', $out);
    }

    public function test_lab_reports_on_the_public_disk_fail(): void
    {
        Storage::disk('public')->put('lab-reports/leak.pdf', 'x');

        [$exit, $out] = $this->checkConfig();

        $this->assertSame(1, $exit);
        $this->assertStringContainsString('public disk', $out);
    }

    public function test_the_log_mail_driver_only_warns(): void
    {
        $this->baseline(['mail.default' => 'log']);

        [$exit, $out] = $this->checkConfig();

        $this->assertSame(0, $exit, $out);
        $this->assertStringContainsString("Mail driver is 'log'", $out);
    }

    public function test_a_localhost_url_only_warns(): void
    {
        $this->baseline(['app.url' => 'http://localhost']);

        [$exit, $out] = $this->checkConfig();

        $this->assertSame(0, $exit, $out);
        $this->assertStringContainsString("APP_URL is 'http://localhost'", $out);
    }

    public function test_a_plain_http_url_warns_to_use_https(): void
    {
        $this->baseline(['app.url' => 'http://clinic.example.com']);

        [$exit, $out] = $this->checkConfig();

        $this->assertSame(0, $exit, $out);
        $this->assertStringContainsString('use https', $out);
    }
}
