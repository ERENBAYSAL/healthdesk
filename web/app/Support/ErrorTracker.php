<?php

namespace App\Support;

use App\Models\ErrorReport;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

/** Beklenmeyen hatalari gruplar ve ilk kez gorulende yoneticiye haber verir. */
class ErrorTracker
{
    private static bool $busy = false;

    public static function record(Throwable $error): void
    {
        // Hata kaydi yazilirken olusan hata sonsuz donguye girmesin.
        if (self::$busy) {
            return;
        }

        self::$busy = true;

        try {
            self::store($error);
        } catch (Throwable $e) {
            Log::warning('Hata kaydi yazilamadi: ' . $e->getMessage());
        } finally {
            self::$busy = false;
        }
    }

    private static function store(Throwable $error): void
    {
        [$file, $line] = self::origin($error);
        $place = $file . ':' . $line;
        $fingerprint = hash('sha256', $error::class . '|' . $place);
        $report = ErrorReport::where('fingerprint', $fingerprint)->first();
        $isNew = $report === null || $report->resolved_at !== null;

        $seen = [
            'type' => class_basename($error),
            'message' => self::safeMessage($error),
            'place' => $place,
            'route' => request()->route()?->uri(),
            'role' => auth()->user()?->role,
            'last_seen_at' => now(),
            'resolved_at' => null,
        ];

        $report === null
            ? ErrorReport::create($seen + ['fingerprint' => $fingerprint, 'count' => 1, 'first_seen_at' => now()])
            : $report->update($seen + ['count' => $report->count + 1]);

        if ($isNew) {
            User::where('role', 'admin')->get()->each(fn (User $admin) => Notify::user($admin, 'system_error', ['place' => $place], route('admin.system', [], false)));
        }
    }

    /** Hatanin bizim kodumuzdaki ilk satiri; kutuphane icindeki satir ise yaramaz. */
    private static function origin(Throwable $error): array
    {
        $frames = [['file' => $error->getFile(), 'line' => $error->getLine()], ...$error->getTrace()];

        foreach ($frames as $frame) {
            $file = (string) ($frame['file'] ?? '');

            if (str_starts_with($file, app_path())) {
                return [Str::after($file, base_path() . DIRECTORY_SEPARATOR), $frame['line'] ?? 0];
            }
        }

        return [Str::after($error->getFile(), base_path() . DIRECTORY_SEPARATOR), $error->getLine()];
    }

    /** Mesajdaki kisisel veri (tirnak icindeki degerler, e-posta, uzun sayilar) kayda girmez. */
    private static function safeMessage(Throwable $error): string
    {
        $text = $error instanceof QueryException ? (string) $error->getPrevious()?->getMessage() : $error->getMessage();

        return Str::limit((string) preg_replace(['/([\'"]).*?\1/su', '/\S+@\S+/u', '/\d{5,}/'], ['…', '…', '…'], $text), 480);
    }
}
