<?php

namespace App\Support;

use App\Models\AuditLog;
use Illuminate\Support\Facades\Log;

class Audit
{
    /**
     * Denetim kaydi yazar. Yazma basarisiz olursa ana islem bozulmaz, hata gunluge yazilir.
     *
     * @param  array<string, mixed>  $changes
     */
    public static function record(string $action, string $subjectType, int $subjectId, array $changes = []): void
    {
        try {
            $user = auth()->user();

            AuditLog::create([
                'user_id' => $user?->id,
                'actor_role' => $user?->role,
                'action' => $action,
                'subject_type' => $subjectType,
                'subject_id' => $subjectId,
                'changes' => $changes === [] ? null : $changes,
                'ip' => request()->ip(),
            ]);
        } catch (\Throwable $e) {
            Log::error('Denetim kaydi yazilamadi: ' . $e->getMessage());
        }
    }
}
