<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Sistemde olusan hata; ayni yerdeki ayni hata tek kayitta sayilir. */
class ErrorReport extends Model
{
    public $timestamps = false;

    protected $fillable = ['fingerprint', 'type', 'message', 'place', 'route', 'role', 'count', 'first_seen_at', 'last_seen_at', 'resolved_at'];

    protected function casts(): array
    {
        return ['first_seen_at' => 'datetime', 'last_seen_at' => 'datetime', 'resolved_at' => 'datetime'];
    }
}
