<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BackupCommandTest extends TestCase
{
    private string $workDir;

    protected function setUp(): void
    {
        parent::setUp();

        $this->workDir = sys_get_temp_dir() . '/healthdesk-backup-test-' . uniqid();
        mkdir($this->workDir, 0777, true);
        Storage::fake('local');

        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => $this->workDir . '/source.sqlite',
            'housekeeping.backup_path' => $this->workDir . '/backups',
            'housekeeping.backup_keep' => 7,
        ]);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->workDir);

        parent::tearDown();
    }

    private function makeSourceDatabase(): void
    {
        $pdo = new \PDO('sqlite:' . $this->workDir . '/source.sqlite');
        $pdo->exec('CREATE TABLE notes (id INTEGER PRIMARY KEY, body TEXT)');
        $pdo->exec("INSERT INTO notes (body) VALUES ('merhaba-yedek')");
    }

    /** @return list<string> */
    private function backupNames(): array
    {
        $names = array_map('basename', glob($this->workDir . '/backups/*', GLOB_ONLYDIR) ?: []);
        sort($names);

        return $names;
    }

    public function test_it_writes_a_readable_snapshot_and_copies_lab_reports(): void
    {
        $this->makeSourceDatabase();
        Storage::disk('local')->put('lab-reports/a.pdf', 'PDF-A');
        Storage::disk('local')->put('lab-reports/b.pdf', 'PDF-B');
        Storage::disk('local')->put('other/secret.txt', 'x');

        $this->artisan('healthdesk:backup')->assertSuccessful();

        $names = $this->backupNames();
        $this->assertCount(1, $names);
        $dir = $this->workDir . '/backups/' . $names[0];

        $pdo = new \PDO('sqlite:' . $dir . '/database.sqlite');
        $this->assertSame('merhaba-yedek', $pdo->query('SELECT body FROM notes')->fetchColumn());
        $this->assertSame('PDF-A', file_get_contents($dir . '/lab-reports/a.pdf'));
        $this->assertSame('PDF-B', file_get_contents($dir . '/lab-reports/b.pdf'));
        $this->assertFileDoesNotExist($dir . '/other/secret.txt');
    }

    public function test_old_backups_are_rotated_and_unrelated_folders_are_left_alone(): void
    {
        $this->makeSourceDatabase();
        $root = $this->workDir . '/backups';

        foreach (['20200101-000000', '20200102-000000', '20200103-000000', 'not-a-backup'] as $name) {
            mkdir($root . '/' . $name, 0777, true);
        }
        config(['housekeeping.backup_keep' => 2]);

        $this->artisan('healthdesk:backup')->assertSuccessful();

        $names = $this->backupNames();
        $this->assertContains('not-a-backup', $names);
        $this->assertNotContains('20200101-000000', $names);
        $this->assertNotContains('20200102-000000', $names);
        $this->assertContains('20200103-000000', $names);
        $this->assertCount(3, $names, 'Iki yedek ve ilgisiz klasor kalmali: ' . implode(', ', $names));
    }

    public function test_it_refuses_missing_and_in_memory_databases_without_leaving_a_folder(): void
    {
        $this->artisan('healthdesk:backup')->assertFailed();

        config(['database.connections.sqlite.database' => ':memory:']);
        $this->artisan('healthdesk:backup')->assertFailed();

        $this->assertDirectoryDoesNotExist($this->workDir . '/backups');
    }

    public function test_two_backups_in_the_same_second_do_not_collide(): void
    {
        $this->makeSourceDatabase();
        $this->freezeTime();

        $this->artisan('healthdesk:backup')->assertSuccessful();
        $this->artisan('healthdesk:backup')->assertSuccessful();

        $names = $this->backupNames();
        $this->assertCount(2, $names);
        $this->assertSame($names[0] . '-1', $names[1]);
    }

    public function test_the_default_backup_folder_is_not_tracked_by_git(): void
    {
        $lines = array_map('trim', file(storage_path('app/.gitignore')));

        $this->assertContains('*', $lines, 'storage/app altindaki her sey (yedekler dahil) depo disinda kalmali');
    }

    public function test_the_housekeeping_commands_are_scheduled(): void
    {
        $this->artisan('schedule:list')
            ->expectsOutputToContain('healthdesk:prune')
            ->expectsOutputToContain('healthdesk:backup')
            ->assertSuccessful();
    }

    public function test_backup_files_are_not_world_readable(): void
    {
        $this->makeSourceDatabase();
        Storage::disk('local')->put('lab-reports/a.pdf', 'PDF-A');

        $this->artisan('healthdesk:backup')->assertSuccessful();

        $dir = $this->workDir . '/backups/' . $this->backupNames()[0];

        foreach ([$dir . '/database.sqlite', $dir . '/lab-reports/a.pdf'] as $file) {
            $this->assertSame('0640', substr(sprintf('%o', fileperms($file)), -4), $file);
        }
    }
}
