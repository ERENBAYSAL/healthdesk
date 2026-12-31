<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AuditLog extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['user_id', 'actor_role', 'action', 'subject_type', 'subject_id', 'changes', 'ip'];

    protected function casts(): array
    {
        return ['changes' => 'array'];
    }

    protected static function booted(): void
    {
        // Denetim kayitlari yalnizca eklenir; degistirilemez ve silinemez.
        static::updating(function () {
            throw new \LogicException('Denetim kayitlari degistirilemez.');
        });

        static::deleting(function () {
            throw new \LogicException('Denetim kayitlari silinemez.');
        });
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withTrashed();
    }
}
