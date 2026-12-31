<?php

namespace App\Console\Commands;

use App\Http\Middleware\ApiLocale;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class ExportMobileLang extends Command
{
    protected $signature = 'mobile:export-lang {--to= : Target directory (default: ../healthdesk-mobile/assets/l10n)}';

    protected $description = 'Export the translations the mobile app needs as flat JSON files (one per language)';

    /** Mobil uygulamanin kullandigi ceviri gruplari (yonetici metinleri dahil degil). */
    private const GROUPS = [
        'account', 'auth', 'booking', 'care', 'clinical', 'dashboard', 'doctor', 'doctors', 'errors', 'flash', 'health',
        'legal', 'mobile', 'nav', 'notifications', 'patient', 'payment', 'records', 'specialties', 'status', 'triage', 'visits', 'waitlist',
    ];

    public function handle(): int
    {
        $target = rtrim((string) ($this->option('to') ?: base_path('../healthdesk-mobile/assets/l10n')), '/');
        File::ensureDirectoryExists($target);

        foreach (ApiLocale::SUPPORTED as $locale) {
            $strings = [];

            foreach (self::GROUPS as $group) {
                $path = lang_path("{$locale}/{$group}.php");

                if (! is_file($path)) {
                    continue;
                }

                $data = include $path;

                if (is_array($data)) {
                    $this->flatten($data, $group, $strings);
                }
            }

            ksort($strings);

            file_put_contents(
                "{$target}/{$locale}.json",
                json_encode($strings, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT)
            );

            $this->line("{$locale}: " . count($strings) . ' strings');
        }

        $this->info("Written to {$target}");

        return self::SUCCESS;
    }

    /** @param array<mixed> $data @param array<string, string> $out */
    private function flatten(array $data, string $prefix, array &$out): void
    {
        foreach ($data as $key => $value) {
            $path = $prefix . '.' . $key;

            if (is_array($value)) {
                $this->flatten($value, $path, $out);
            } elseif (is_scalar($value)) {
                $out[$path] = (string) $value;
            }
        }
    }
}
