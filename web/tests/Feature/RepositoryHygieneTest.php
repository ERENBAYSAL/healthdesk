<?php

namespace Tests\Feature;

use Tests\TestCase;

class RepositoryHygieneTest extends TestCase
{
    /** @return list<string> */
    private function filesIn(array $dirs): array
    {
        $found = [];

        foreach ($dirs as $dir) {
            $path = base_path($dir);

            if (! is_dir($path)) {
                continue;
            }

            foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($path, \FilesystemIterator::SKIP_DOTS)) as $file) {
                if ($file->isFile()) {
                    $found[] = $file->getPathname();
                }
            }
        }

        return $found;
    }

    private function relative(string $path): string
    {
        return str_replace(base_path() . '/', '', $path);
    }

    public function test_gitignore_covers_secrets_and_leftovers(): void
    {
        $lines = array_map('trim', file(base_path('.gitignore')));

        foreach (['.env', '*.log', '/vendor', '/node_modules', '*.bak', '.env.*', '!.env.example'] as $rule) {
            $this->assertContains($rule, $lines, ".gitignore su kurali icermeli: {$rule}");
        }
    }

    public function test_the_example_env_holds_no_secrets_and_uses_the_background_queue(): void
    {
        $raw = file_get_contents(base_path('.env.example'));
        $env = [];

        foreach (explode("\n", $raw) as $line) {
            $line = trim($line);

            if ($line === '' || str_starts_with($line, '#') || ! str_contains($line, '=')) {
                continue;
            }

            [$key, $value] = explode('=', $line, 2);
            $env[$key] = trim($value, "\"' ");
        }

        $this->assertSame('', $env['APP_KEY'] ?? null);
        $this->assertSame('database', $env['QUEUE_CONNECTION'] ?? null);

        foreach (['MAIL_PASSWORD', 'AWS_SECRET_ACCESS_KEY', 'AWS_ACCESS_KEY_ID', 'REDIS_PASSWORD'] as $secret) {
            $this->assertContains($env[$secret] ?? '', ['', 'null'], "{$secret} bos olmali");
        }

        $this->assertStringNotContainsString('base64:', $raw);
    }

    public function test_no_backup_or_leftover_files_sit_in_the_source_tree(): void
    {
        $leftovers = [];

        foreach ($this->filesIn(['app', 'bootstrap', 'config', 'database', 'lang', 'resources', 'routes', 'tests', 'public']) as $path) {
            if (preg_match('/(\.(bak|orig|old|rej|swp)|~)$/', basename($path))) {
                $leftovers[] = $this->relative($path);
            }
        }

        $this->assertSame([], $leftovers, 'Yedek ya da artik dosyalar: ' . implode(', ', $leftovers));
    }

    public function test_no_debug_helpers_are_left_in_application_code(): void
    {
        $hits = [];

        foreach ($this->filesIn(['app', 'routes', 'resources/views', 'database/seeders', 'database/migrations']) as $path) {
            if (! str_ends_with($path, '.php')) {
                continue;
            }

            foreach (file($path) as $index => $line) {
                if (preg_match('/(?<![\w>:$])(dd|dump|var_dump|ray)\s*\(/', $line)) {
                    $hits[] = $this->relative($path) . ':' . ($index + 1);
                }
            }
        }

        $this->assertSame([], $hits, 'Hata ayiklama cagrilari: ' . implode(', ', $hits));
    }
}
