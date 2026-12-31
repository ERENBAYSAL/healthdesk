<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;

class BackupData extends Command
{
    protected $signature = 'healthdesk:backup';

    protected $description = 'Back up the database and the lab report files (the backup contains patient data: keep it private)';

    public function handle(): int
    {
        $connection = (string) config('database.default');
        $settings = (array) config("database.connections.{$connection}");
        $source = (string) ($settings['database'] ?? '');
        $driver = $settings['driver'] ?? null;
        $isMysql = in_array($driver, ['mysql', 'mariadb'], true);

        if (! $isMysql && ($driver !== 'sqlite' || $source === '' || $source === ':memory:' || ! is_file($source))) {
            $this->error('This command backs up file-based SQLite and MySQL databases only.');

            return self::FAILURE;
        }

        $root = rtrim((string) config('housekeeping.backup_path'), '/');
        $base = $root . '/' . now()->format('Ymd-His');
        $target = $base;

        for ($i = 1; is_dir($target); $i++) {
            $target = "{$base}-{$i}";
        }

        if (! mkdir($target, 0750, true) && ! is_dir($target)) {
            $this->error("Could not create {$target}");

            return self::FAILURE;
        }

        try {
            $isMysql ? $this->dumpMysql($settings, $target . '/database.sql') : $this->copySqlite($source, $target . '/database.sqlite');
        } catch (\Throwable $e) {
            File::deleteDirectory($target);
            $this->error('Database backup failed: ' . $e->getMessage());

            return self::FAILURE;
        }

        $disk = Storage::disk('local');
        $files = 0;

        foreach ($disk->allFiles('lab-reports') as $file) {
            $destination = $target . '/' . $file;
            File::ensureDirectoryExists(dirname($destination), 0750);
            file_put_contents($destination, $disk->get($file));
            @chmod($destination, 0640);
            $files++;
        }

        $removed = $this->rotate($root, $target);

        $this->info("Backup written to {$target} (database + {$files} lab report file(s)); {$removed} old backup(s) removed.");

        return self::SUCCESS;
    }

    /** Tutarli anlik goruntu: calisan veritabaninin dosyasini kopyalamaktan guvenlidir. */
    private function copySqlite(string $source, string $file): void
    {
        $pdo = new \PDO('sqlite:' . $source);
        $pdo->setAttribute(\PDO::ATTR_ERRMODE, \PDO::ERRMODE_EXCEPTION);
        $pdo->exec('VACUUM INTO ' . $pdo->quote($file));
        @chmod($file, 0640);
    }

    /** Parola komut satirinda degil ortam degiskeninde verilir; islem listesinde gorunmez. */
    private function dumpMysql(array $settings, string $file): void
    {
        Process::env(['MYSQL_PWD' => (string) ($settings['password'] ?? '')])->timeout(600)->run([
            'mysqldump', '--single-transaction', '--no-tablespaces', '--default-character-set=utf8mb4',
            '--host=' . ($settings['host'] ?? '127.0.0.1'), '--port=' . ($settings['port'] ?? 3306),
            '--user=' . ($settings['username'] ?? ''), '--result-file=' . $file, (string) $settings['database'],
        ])->throw();
        @chmod($file, 0640);
    }

    /** Yalnizca tarih desenli yedek klasorlerini tanir; baska klasorlere dokunmaz. */
    private function rotate(string $root, string $current): int
    {
        $keep = max(1, (int) config('housekeeping.backup_keep'));
        $names = [];

        foreach (glob($root . '/*', GLOB_ONLYDIR) ?: [] as $dir) {
            if (preg_match('/^\d{8}-\d{6}(-\d+)?$/', basename($dir))) {
                $names[] = basename($dir);
            }
        }

        sort($names);
        $remove = array_slice($names, 0, max(0, count($names) - $keep));

        foreach ($remove as $name) {
            if ($root . '/' . $name !== $current) {
                File::deleteDirectory($root . '/' . $name);
            }
        }

        return count($remove);
    }
}
