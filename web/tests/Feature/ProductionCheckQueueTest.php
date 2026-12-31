<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class ProductionCheckQueueTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        config(['app.key' => 'base64:' . base64_encode(str_repeat('a', 32))]);
    }

    /** @return array{0: int, 1: string} */
    private function checkOutput(): array
    {
        $exit = Artisan::call('healthdesk:check-production');

        return [$exit, Artisan::output()];
    }

    private function failOneJob(): void
    {
        DB::table('failed_jobs')->insert([
            'uuid' => (string) Str::uuid(),
            'connection' => 'database',
            'queue' => 'default',
            'payload' => '{}',
            'exception' => 'boom',
            'failed_at' => now(),
        ]);
    }

    public function test_no_failed_jobs_is_reported_as_ok(): void
    {
        [$exit, $out] = $this->checkOutput();

        $this->assertSame(0, $exit, $out);
        $this->assertStringContainsString('No failed queue jobs.', $out);
    }

    public function test_failed_jobs_raise_a_warning_with_the_count_but_do_not_fail(): void
    {
        $this->failOneJob();
        $this->failOneJob();

        [$exit, $out] = $this->checkOutput();

        $this->assertSame(0, $exit, $out);
        $this->assertStringContainsString('2 failed queue job(s)', $out);
        $this->assertStringContainsString('queue:retry all', $out);
    }
}
