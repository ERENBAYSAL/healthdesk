<?php

namespace App\Support;

use App\Models\Patient;
use App\Models\User;
use App\Notifications\AppNotification;
use Illuminate\Support\Facades\Log;

class Notify
{
    /**
     * Hastaya bildirim gonderir. Cocuk hastada velisine gider ve kimin icin oldugu yazilir.
     *
     * @param  array<string, scalar|null>  $params
     */
    public static function patient(?Patient $patient, string $type, array $params = [], string $route = 'dashboard'): void
    {
        if ($patient === null) {
            return;
        }

        $child = $patient->guardian_id !== null;
        self::user(
            $patient->contactUser(),
            $type,
            $child ? $params + ['child' => $patient->user?->name] : $params,
            route($route, $child ? ['profile' => $patient->id] : [], false),
        );
    }

    /**
     * Kullaniciya uygulama ici bildirim gonderir. Yazma basarisiz olursa ana islem bozulmaz, hata gunluge yazilir.
     *
     * @param  array<string, scalar|null>  $params
     */
    public static function user(?User $user, string $type, array $params = [], ?string $url = null): void
    {
        if ($user === null) {
            return;
        }

        try {
            $user->notify(new AppNotification($type, $params, $url));
        } catch (\Throwable $e) {
            Log::error('Bildirim yazilamadi: ' . $e->getMessage());
        }
    }
}
