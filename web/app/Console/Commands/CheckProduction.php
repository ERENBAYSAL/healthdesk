<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

class CheckProduction extends Command
{
    protected $signature = 'healthdesk:check-production';

    protected $description = 'Check the current configuration against production deployment recommendations';

    /** @var list<array{0: string, 1: string, 2: string}> */
    private array $rows = [];

    public function handle(): int
    {
        $this->rows = [];
        $production = app()->environment('production');

        $this->record(
            $production ? 'OK' : 'WARN',
            'Environment',
            $production ? 'APP_ENV=production' : "APP_ENV is '" . app()->environment() . "'; set APP_ENV=production when deploying."
        );

        $debug = (bool) config('app.debug');
        $this->record(
            $debug ? ($production ? 'FAIL' : 'WARN') : 'OK',
            'Debug mode',
            $debug ? 'APP_DEBUG is enabled; set APP_DEBUG=false in production (it exposes stack traces and configuration).' : 'APP_DEBUG is disabled.'
        );

        $keySet = (string) config('app.key') !== '';
        $this->record(
            $keySet ? 'OK' : 'FAIL',
            'Application key',
            $keySet ? 'APP_KEY is set.' : 'APP_KEY is not set; run php artisan key:generate.'
        );

        $url = (string) config('app.url');
        if (str_contains($url, 'localhost') || str_contains($url, '127.0.0.1')) {
            $this->record('WARN', 'Application URL', "APP_URL is '{$url}'; set it to the public address.");
        } elseif (! str_starts_with($url, 'https://')) {
            $this->record('WARN', 'Application URL', "APP_URL is '{$url}'; use https in production.");
        } else {
            $this->record('OK', 'Application URL', $url);
        }

        $secure = config('session.secure') === true;
        $this->record(
            $secure ? 'OK' : ($production ? 'WARN' : 'INFO'),
            'Session cookie',
            $secure ? 'Cookies are marked secure.' : 'SESSION_SECURE_COOKIE is not true; set it when serving over https.'
        );

        $mailer = (string) config('mail.default');
        $mailNotDelivered = in_array($mailer, ['log', 'array'], true);
        $this->record(
            $mailNotDelivered ? 'WARN' : 'OK',
            'Mail',
            $mailNotDelivered ? "Mail driver is '{$mailer}'; emails are written to the log, not delivered." : "Mail driver is '{$mailer}'."
        );

        $queue = (string) config('queue.default');
        $this->record(
            'INFO',
            'Queue',
            $queue === 'sync' ? 'Queue driver is sync: queued work runs inside the request.' : "Queue driver is '{$queue}'; keep php artisan queue:work running."
        );

        $connection = (string) config('database.default');
        $sqlite = $connection === 'sqlite';
        $this->record(
            $sqlite && $production ? 'WARN' : 'INFO',
            'Database',
            $sqlite ? 'SQLite is a single-file database; schedule backups or use MySQL/PostgreSQL.' : "Connection '{$connection}'."
        );

        $this->checkDemoAccounts($production);
        $this->checkLabReports();
        $this->checkFailedJobs();

        $cached = app()->configurationIsCached();
        $this->record(
            $production && ! $cached ? 'WARN' : 'INFO',
            'Config cache',
            $cached ? 'Configuration is cached.' : 'Configuration is not cached; run php artisan optimize in production.'
        );

        $this->record('INFO', 'Scheduler', 'Install the cron entry: * * * * * php artisan schedule:run');

        $this->table(['Status', 'Check', 'Detail'], $this->rows);

        $failures = count(array_filter($this->rows, fn (array $row) => $row[0] === 'FAIL'));
        $warnings = count(array_filter($this->rows, fn (array $row) => $row[0] === 'WARN'));
        $this->line("{$failures} failure(s), {$warnings} warning(s).");

        return $failures > 0 ? self::FAILURE : self::SUCCESS;
    }

    private function checkDemoAccounts(bool $production): void
    {
        try {
            $count = User::where('email', 'like', '%@healthdesk.test')->count();
        } catch (\Throwable $e) {
            $this->record('WARN', 'Demo accounts', 'Could not check: ' . $e->getMessage());

            return;
        }

        if ($count === 0) {
            $this->record('OK', 'Demo accounts', 'No demo accounts (@healthdesk.test).');

            return;
        }

        $this->record(
            $production ? 'FAIL' : 'INFO',
            'Demo accounts',
            "{$count} demo account(s) (@healthdesk.test) exist" . ($production ? '; remove them before going live.' : ' (fine for local use).')
        );
    }

    private function checkLabReports(): void
    {
        try {
            $exposed = count(Storage::disk('public')->allFiles('lab-reports'));
        } catch (\Throwable $e) {
            $this->record('WARN', 'Lab reports', 'Could not check: ' . $e->getMessage());

            return;
        }

        $this->record(
            $exposed > 0 ? 'FAIL' : 'OK',
            'Lab reports',
            $exposed > 0
                ? "{$exposed} report file(s) are on the public disk; run php artisan lab-reports:make-private."
                : 'No lab reports on the public disk.'
        );
    }

    private function checkFailedJobs(): void
    {
        try {
            $failed = Schema::hasTable('failed_jobs') ? DB::table('failed_jobs')->count() : 0;
        } catch (\Throwable $e) {
            $this->record('WARN', 'Failed jobs', 'Could not check: ' . $e->getMessage());

            return;
        }

        $this->record(
            $failed > 0 ? 'WARN' : 'OK',
            'Failed jobs',
            $failed > 0
                ? "{$failed} failed queue job(s), for example undelivered emails; inspect with php artisan queue:failed, retry with php artisan queue:retry all."
                : 'No failed queue jobs.'
        );
    }

    private function record(string $status, string $check, string $detail): void
    {
        $this->rows[] = [$status, $check, $detail];
    }
}
