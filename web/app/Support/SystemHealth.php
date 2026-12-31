<?php

namespace App\Support;

use App\Models\ErrorReport;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/** Yoneticinin Sistem Durumu sayfasindaki kontroller. */
class SystemHealth
{
    public const HEARTBEAT = 'healthdesk.scheduler';

    /** @return array<string, array{ok: bool, text: string}> */
    public static function checks(): array
    {
        $beat = Cache::get(self::HEARTBEAT);
        $beat = is_int($beat) ? Carbon::createFromTimestamp($beat, config('app.timezone')) : null;
        $running = $beat !== null && $beat->gt(now()->subMinutes(5));
        $failed = DB::table('failed_jobs')->count();
        $backup = self::lastBackup();

        return [
            'scheduler' => ['ok' => $running, 'text' => $running ? __('system.scheduler_ok', ['time' => $beat->format('H:i')]) : __('system.scheduler_off')],
            'queue' => ['ok' => $failed === 0, 'text' => $failed === 0 ? __('system.queue_ok', ['count' => DB::table('jobs')->count()]) : __('system.queue_failed', ['count' => $failed])],
            'backup' => ['ok' => $backup !== null && $backup->gt(now()->subDays(2)), 'text' => $backup ? $backup->translatedFormat('j F, H:i') : __('system.backup_none')],
            'database' => ['ok' => true, 'text' => self::database()],
        ];
    }

    public static function openErrors(): int
    {
        // Menude her sayfada cagrilir; tablo henuz kurulmamissa sayfalar acilmaya devam eder.
        return rescue(fn () => ErrorReport::whereNull('resolved_at')->count(), 0, false);
    }

    private static function lastBackup(): ?Carbon
    {
        $names = array_map('basename', glob(rtrim((string) config('housekeeping.backup_path'), '/') . '/*', GLOB_ONLYDIR) ?: []);
        $names = array_filter($names, fn (string $name) => preg_match('/^\d{8}-\d{6}/', $name) === 1);

        return $names === [] ? null : Carbon::createFromFormat('Ymd-His', substr(max($names), 0, 15), config('app.timezone'));
    }

    private static function database(): string
    {
        $driver = DB::connection()->getDriverName();
        $name = ['sqlite' => 'SQLite', 'mysql' => 'MySQL', 'mariadb' => 'MariaDB', 'pgsql' => 'PostgreSQL'][$driver] ?? $driver;
        $path = (string) config('database.connections.sqlite.database');

        return $driver === 'sqlite' && is_file($path) ? $name . ', ' . number_format(filesize($path) / 1048576, 1) . ' MB' : $name;
    }
}
