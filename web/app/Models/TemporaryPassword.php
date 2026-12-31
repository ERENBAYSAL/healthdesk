<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TemporaryPassword extends Model
{
    protected $fillable = ['user_id', 'password_hash', 'expires_at', 'used_at'];

    protected $hidden = ['password_hash'];

    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'used_at' => 'datetime',
        ];
    }
}
